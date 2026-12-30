<?php

namespace Tests\Feature;

use App\Actions\DemoTaskGrading;
use App\Actions\Judge0Client;
use App\Actions\JudgeAlgorithmSubmission;
use App\Enums\EnrollmentStatus;
use App\Enums\UserRole;
use App\Models\AlgorithmTestCase;
use App\Models\Enrollment;
use App\Models\KelasPraktikum;
use App\Models\MataKuliah;
use App\Models\SubmissionTugas;
use App\Models\TugasPraktikum;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class AlgorithmGradingTest extends TestCase
{
    use RefreshDatabase;

    public function test_student_sees_only_public_cases_and_submission_enters_grading_queue(): void
    {
        [$task, $student] = $this->algorithmTask();
        Queue::fake();

        $this->actingAs($student)->get(route('praktikan.tugas.show', $task))
            ->assertOk()->assertSee('PUBLIC_INPUT')->assertSee('PUBLIC_OUTPUT')
            ->assertDontSee('SECRET_INPUT')->assertDontSee('SECRET_OUTPUT')
            ->assertSee('Go 1.23.5')->assertDontSee('C++ (GCC 14.1)');

        $this->post(route('praktikan.submission.store', $task), [
            'source_code' => 'package main', 'language' => 'go',
        ])->assertRedirectToRoute('praktikan.tugas.show', $task);

        $submission = SubmissionTugas::query()->sole();
        $this->assertSame('queued', $submission->judge_status);
        $this->assertSame('package main', $submission->source_code);
        Queue::assertPushedOn('grading', JudgeAlgorithmSubmission::class);
        $this->get(route('praktikan.submission.status', $submission))->assertOk()->assertJsonPath('status', 'queued');

        $outsider = User::factory()->withRole(UserRole::Praktikan)->create();
        $this->actingAs($outsider)->get(route('praktikan.submission.status', $submission))->assertNotFound();
    }

    public function test_grader_scores_weighted_cases_without_exposing_hidden_output(): void
    {
        [$task, $student] = $this->algorithmTask();
        Queue::fake();
        $this->actingAs($student)->post(route('praktikan.submission.store', $task), [
            'source_code' => 'package main', 'language' => 'go',
        ])->assertRedirect();
        $submission = SubmissionTugas::query()->sole();

        Http::fakeSequence()
            ->push(['status' => ['id' => 3], 'stdout' => "PUBLIC_OUTPUT\n"], 200)
            ->push(['status' => ['id' => 3], 'stdout' => "wrong\n"], 200);
        (new JudgeAlgorithmSubmission($submission->id))->handle(app(Judge0Client::class));
        Http::assertSent(fn (Request $request): bool => $request['language_id'] === 107);

        $submission->refresh();
        $this->assertSame('completed', $submission->judge_status);
        $this->assertSame(25, $submission->nilai);
        $this->assertSame('passed', $submission->judge_results[0]['status']);
        $this->assertSame('wrong_answer', $submission->judge_results[1]['status']);
        $this->assertNull($submission->judge_results[1]['stdout']);
        $this->assertStringNotContainsString('SECRET_OUTPUT', json_encode($submission->judge_results));
        $this->actingAs($student)->get(route('praktikan.tugas.show', $task))
            ->assertOk()->assertSee('Nilai 25')->assertDontSee('SECRET_OUTPUT');
    }

    public function test_local_maximum_array_solution_is_graded_on_submit_using_saved_cases(): void
    {
        config(['demo.local_grading' => true]);
        Http::preventStrayRequests();
        [$task, $student] = $this->algorithmTask('SD-204');
        $task->update(['judul' => DemoTaskGrading::MAXIMUM]);
        $task->kelasPraktikum->update(['kode' => 'SD-A', 'semester' => 'Genap', 'tahun_ajaran' => '2026/2027']);
        [$sample, $hidden] = $task->testCases;
        $sample->update(['stdin' => "5\n2 9 1 7 4\n", 'expected_output' => '9']);
        $hidden->update(['stdin' => "4\n-7 -2 -9 -3\n", 'expected_output' => '-2']);

        $this->actingAs($student)->get(route('praktikan.tugas.show', $task))
            ->assertOk()->assertDontSee('std::cout')->assertDontSee('-7 -2 -9 -3');

        $source = DemoTaskGrading::source(DemoTaskGrading::MAXIMUM_SOURCE);
        $this->post(route('praktikan.submission.store', $task), [
            'source_code' => str_replace("\n", "\r\n", $source), 'language' => 'cpp',
        ])->assertRedirectToRoute('praktikan.tugas.show', $task);

        $submission = SubmissionTugas::query()->sole();
        $this->assertSame('completed', $submission->judge_status);
        $this->assertSame(100, $submission->nilai);
        $this->assertSame("9\n", $submission->judge_results[0]['stdout']);
        $this->assertNull($submission->judge_results[1]['stdout']);

        $sample->update(['expected_output' => '8']);
        $this->post(route('praktikan.submission.store', $task), [
            'source_code' => $source, 'language' => 'cpp',
        ])->assertRedirectToRoute('praktikan.tugas.show', $task);

        $nextSubmission = SubmissionTugas::query()->where('attempt_number', 2)->sole();
        $this->assertSame(75, $nextSubmission->nilai);
        $this->assertSame('wrong_answer', $nextSubmission->judge_results[0]['status']);
        Http::assertNothingSent();
    }

    public function test_runner_failure_can_be_retried_only_by_assigned_asprak(): void
    {
        [$task, $student, $asprak] = $this->algorithmTask();
        Queue::fake();
        $this->actingAs($student)->post(route('praktikan.submission.store', $task), [
            'source_code' => 'package main', 'language' => 'go',
        ])->assertRedirect();
        $submission = SubmissionTugas::query()->sole();

        Http::fake(['*' => Http::response(['error' => 'unavailable'], 503)]);
        (new JudgeAlgorithmSubmission($submission->id))->handle(app(Judge0Client::class));
        $this->assertSame('error', $submission->fresh()->judge_status);
        $this->assertNull($submission->fresh()->nilai);

        $otherAsprak = User::factory()->withRole(UserRole::Asprak)->create();
        $this->actingAs($otherAsprak)->post(route('asprak.antrean.retry', $submission))->assertNotFound();
        $this->actingAs($asprak)->post(route('asprak.antrean.retry', $submission))->assertRedirect();
        Queue::assertPushed(JudgeAlgorithmSubmission::class, 2);
    }

    public function test_invalid_language_and_missing_hidden_case_are_rejected(): void
    {
        [$task, $student, $asprak] = $this->algorithmTask();
        Queue::fake();
        $this->actingAs($student)->post(route('praktikan.submission.store', $task), [
            'source_code' => 'console.log(5)', 'language' => 'javascript',
        ])->assertSessionHasErrors('language');
        $this->assertDatabaseCount('submission_tugas', 0);

        $this->actingAs($asprak)->post(route('asprak.tugas.store'), [
            'kelas_praktikum_id' => $task->kelas_praktikum_id,
            'judul' => 'Algoritma baru', 'deskripsi' => 'Cetak hasil',
            'jenis' => 'TP', 'tipe_pengumpulan' => 'kode',
            'tenggat' => now()->addDays(2)->timezone(TugasPraktikum::DEADLINE_TIMEZONE)->format('Y-m-d\TH:i'),
            'published' => 1,
            'test_cases' => [['stdin' => '1', 'expected_output' => '1', 'poin' => 10, 'is_sample' => 1]],
        ])->assertSessionHasErrors('test_cases');
    }

    public function test_asprak_can_publish_code_task_with_hidden_case_and_cannot_change_it_after_publication(): void
    {
        [$existingTask, $student, $asprak] = $this->algorithmTask();

        $this->actingAs($asprak)->post(route('asprak.tugas.store'), [
            'kelas_praktikum_id' => $existingTask->kelas_praktikum_id,
            'judul' => 'Jumlah dua bilangan', 'deskripsi' => 'Baca dua bilangan lalu cetak jumlahnya.',
            'jenis' => 'TP', 'tipe_pengumpulan' => 'kode',
            'tenggat' => now()->addDays(2)->timezone(TugasPraktikum::DEADLINE_TIMEZONE)->format('Y-m-d\TH:i'),
            'published' => 1,
            'test_cases' => [
                ['stdin' => '2 3', 'expected_output' => '5', 'poin' => 25, 'is_sample' => 1],
                ['stdin' => '91 7', 'expected_output' => '98', 'poin' => 75, 'is_sample' => 0],
            ],
        ])->assertRedirectToRoute('asprak.tugas.index');

        $task = TugasPraktikum::query()->where('judul', 'Jumlah dua bilangan')->sole();
        $this->assertSame(2, $task->testCases()->count());
        $this->actingAs($student)->get(route('praktikan.tugas.show', $task))
            ->assertOk()->assertSee('2 3')->assertDontSee('91 7');
        $this->actingAs($asprak)->get(route('asprak.tugas.edit', $task))->assertNotFound();
    }

    public function test_struktur_data_requires_cpp_and_rejects_go(): void
    {
        [$task, $student] = $this->algorithmTask('SD-204');
        Queue::fake();

        $this->actingAs($student)->get(route('praktikan.tugas.show', $task))
            ->assertOk()->assertSee('C++ (GCC 14.1)')->assertDontSee('Go 1.23.5');
        $this->post(route('praktikan.submission.store', $task), [
            'source_code' => '#include <iostream>', 'language' => 'go',
        ])->assertSessionHasErrors('language');
        $this->post(route('praktikan.submission.store', $task), [
            'source_code' => '#include <iostream>', 'language' => 'cpp',
        ])->assertRedirect();
        $submission = SubmissionTugas::query()->sole();
        $this->assertSame('cpp', $submission->language);

        Http::fakeSequence()
            ->push(['status' => ['id' => 3], 'stdout' => 'PUBLIC_OUTPUT'], 200)
            ->push(['status' => ['id' => 3], 'stdout' => 'SECRET_OUTPUT'], 200);
        (new JudgeAlgorithmSubmission($submission->id))->handle(app(Judge0Client::class));
        Http::assertSent(fn (Request $request): bool => $request['language_id'] === 105);
        $this->assertSame(100, $submission->fresh()->nilai);
    }

    public function test_code_task_is_rejected_for_course_without_a_programming_language(): void
    {
        $course = MataKuliah::factory()->create(['kode' => 'PW-201']);
        $class = KelasPraktikum::factory()->for($course, 'mataKuliah')->create();
        $asprak = User::factory()->withRole(UserRole::Asprak)->create();
        $class->asisten()->attach($asprak);

        $this->actingAs($asprak)->post(route('asprak.tugas.store'), [
            'kelas_praktikum_id' => $class->id,
            'judul' => 'Tidak didukung', 'deskripsi' => 'Cetak hasil',
            'jenis' => 'TP', 'tipe_pengumpulan' => 'kode',
            'tenggat' => now()->addDay()->timezone(TugasPraktikum::DEADLINE_TIMEZONE)->format('Y-m-d\TH:i'),
            'published' => 1,
            'test_cases' => [['stdin' => '1', 'expected_output' => '1', 'poin' => 10, 'is_sample' => 0]],
        ])->assertSessionHasErrors('tipe_pengumpulan');

        $this->assertDatabaseCount('tugas_praktikum', 0);
    }

    /** @return array{TugasPraktikum, User, User} */
    private function algorithmTask(string $courseCode = 'AP-203'): array
    {
        $course = MataKuliah::factory()->create(['kode' => $courseCode]);
        $class = KelasPraktikum::factory()->for($course, 'mataKuliah')->create();
        $task = TugasPraktikum::factory()->published()->for($class, 'kelasPraktikum')->create(['tipe_pengumpulan' => 'kode']);
        $asprak = User::factory()->withRole(UserRole::Asprak)->create();
        $task->kelasPraktikum->asisten()->attach($asprak);
        $student = Enrollment::factory()->for($task->kelasPraktikum, 'kelasPraktikum')
            ->reviewedAs(EnrollmentStatus::Approved)->create()->praktikan;

        AlgorithmTestCase::factory()->for($task, 'tugas')->create([
            'urutan' => 1, 'stdin' => 'PUBLIC_INPUT', 'expected_output' => 'PUBLIC_OUTPUT',
            'poin' => 25, 'is_sample' => true,
        ]);
        AlgorithmTestCase::factory()->for($task, 'tugas')->create([
            'urutan' => 2, 'stdin' => 'SECRET_INPUT', 'expected_output' => 'SECRET_OUTPUT',
            'poin' => 75, 'is_sample' => false,
        ]);

        return [$task, $student, $asprak];
    }
}
