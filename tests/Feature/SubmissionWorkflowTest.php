<?php

namespace Tests\Feature;

use App\Actions\DemoTaskGrading;
use App\Enums\EnrollmentStatus;
use App\Enums\UserRole;
use App\Models\Enrollment;
use App\Models\KelasPraktikum;
use App\Models\MataKuliah;
use App\Models\SubmissionTugas;
use App\Models\TugasPraktikum;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SubmissionWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_praktikan_submits_three_times_and_asprak_reviews_each_attempt(): void
    {
        $class = KelasPraktikum::factory()->create();
        $asprak = User::factory()->withRole(UserRole::Asprak)->create();
        $class->asisten()->attach($asprak);
        $enrollment = Enrollment::factory()->for($class, 'kelasPraktikum')->reviewedAs(EnrollmentStatus::Approved)->create();
        $task = TugasPraktikum::factory()->published()->for($class, 'kelasPraktikum')->create();

        $this->actingAs($enrollment->praktikan);
        foreach (range(1, 3) as $number) {
            $this->post(route('praktikan.submission.store', $task), ['repository_url' => 'https://github.com/example/project-'.$number])
                ->assertRedirectToRoute('praktikan.tugas.show', $task);
        }

        $this->post(route('praktikan.submission.store', $task), ['repository_url' => 'https://github.com/example/extra'])
            ->assertSessionHasErrors('submission');
        $this->assertSame([1, 2, 3], SubmissionTugas::query()->orderBy('attempt_number')->pluck('attempt_number')->all());

        $submission = SubmissionTugas::query()->firstOrFail();
        $this->actingAs($asprak)->get(route('asprak.antrean.index'))->assertOk()->assertSeeText($task->judul);
        $this->patch(route('asprak.antrean.update', $submission), ['nilai' => 87, 'feedback' => 'Bagus, tambah tes validasi.'])
            ->assertRedirectToRoute('asprak.antrean.show', $submission);
        $this->assertDatabaseHas('submission_tugas', ['id' => $submission->id, 'nilai' => 87, 'reviewed_by' => $asprak->id]);
        $this->actingAs($enrollment->praktikan)->get(route('praktikan.tugas.show', $task))->assertOk()->assertSeeText('Bagus, tambah tes validasi.');
    }

    public function test_deadline_and_membership_block_submission(): void
    {
        $task = TugasPraktikum::factory()->published()->create(['tenggat_at' => now()->subMinute()]);
        $enrollment = Enrollment::factory()->for($task->kelasPraktikum, 'kelasPraktikum')->reviewedAs(EnrollmentStatus::Approved)->create();
        $outsider = User::factory()->withRole(UserRole::Praktikan)->create();

        $this->actingAs($enrollment->praktikan)->post(route('praktikan.submission.store', $task), ['repository_url' => 'https://github.com/example/project'])
            ->assertSessionHasErrors('submission');
        $this->actingAs($outsider)->post(route('praktikan.submission.store', $task), ['repository_url' => 'https://github.com/example/project'])
            ->assertNotFound();
        $this->assertDatabaseCount('submission_tugas', 0);
    }

    public function test_uploaded_submission_is_private_and_review_is_limited_to_assigned_asprak(): void
    {
        Storage::fake('local');
        $task = TugasPraktikum::factory()->published()->create(['tipe_pengumpulan' => 'berkas']);
        $student = Enrollment::factory()->for($task->kelasPraktikum, 'kelasPraktikum')->reviewedAs(EnrollmentStatus::Approved)->create()->praktikan;
        $assigned = User::factory()->withRole(UserRole::Asprak)->create();
        $other = User::factory()->withRole(UserRole::Asprak)->create();
        $task->kelasPraktikum->asisten()->attach($assigned);

        $this->actingAs($student)->post(route('praktikan.submission.store', $task), ['berkas' => UploadedFile::fake()->create('jawaban.pdf', 30, 'application/pdf')])
            ->assertRedirectToRoute('praktikan.tugas.show', $task);
        $submission = SubmissionTugas::query()->sole();
        Storage::disk('local')->assertExists($submission->file_path);
        $this->get(route('praktikan.submission.download', $submission))->assertOk();
        $this->actingAs($other)->get(route('asprak.antrean.show', $submission))->assertNotFound();
        $this->get(route('asprak.antrean.download', $submission))->assertNotFound();
        $this->actingAs($assigned)->get(route('asprak.antrean.download', $submission))->assertOk();
    }

    public function test_local_report_grade_requires_the_matching_reviewed_example(): void
    {
        config(['demo.local_grading' => true]);
        Storage::fake('local');
        $course = MataKuliah::factory()->create(['kode' => 'AP-203']);
        $class = KelasPraktikum::factory()->for($course, 'mataKuliah')->create([
            'kode' => 'AP-A', 'semester' => 'Ganjil', 'tahun_ajaran' => '2026/2027',
        ]);
        $task = TugasPraktikum::factory()->published()->for($class, 'kelasPraktikum')->create([
            'judul' => DemoTaskGrading::COMPLEXITY, 'tipe_pengumpulan' => 'berkas',
        ]);
        $student = Enrollment::factory()->for($class, 'kelasPraktikum')->reviewedAs(EnrollmentStatus::Approved)->create()->praktikan;

        $this->actingAs($student)->post(route('praktikan.submission.store', $task), [
            'berkas' => UploadedFile::fake()->createWithContent('laporan.pdf', file_get_contents(resource_path('demo-answers/laporan-implementasi-stack.pdf'))),
        ])->assertRedirectToRoute('praktikan.tugas.show', $task);
        $this->assertNull(SubmissionTugas::query()->sole()->nilai);

        $this->post(route('praktikan.submission.store', $task), [
            'berkas' => UploadedFile::fake()->createWithContent('laporan.pdf', file_get_contents(resource_path('demo-answers/analisis-kompleksitas.pdf'))),
        ])->assertRedirectToRoute('praktikan.tugas.show', $task);

        $gradedSubmission = SubmissionTugas::query()->where('attempt_number', 2)->sole();
        $this->assertSame(100, $gradedSubmission->nilai);
        $this->assertNotNull($gradedSubmission->reviewed_at);
        Storage::disk('local')->assertExists($gradedSubmission->file_path);
    }
}
