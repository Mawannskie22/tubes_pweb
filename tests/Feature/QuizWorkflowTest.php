<?php

namespace Tests\Feature;

use App\Enums\EnrollmentStatus;
use App\Enums\UserRole;
use App\Models\AttemptKuis;
use App\Models\Enrollment;
use App\Models\KelasPraktikum;
use App\Models\Kuis;
use App\Models\SoalKuis;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class QuizWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_asprak_publishes_quiz_and_praktikan_earns_score_from_server_key(): void
    {
        $class = KelasPraktikum::factory()->create();
        $asprak = User::factory()->withRole(UserRole::Asprak)->create();
        $class->asisten()->attach($asprak);
        $student = Enrollment::factory()->for($class, 'kelasPraktikum')->reviewedAs(EnrollmentStatus::Approved)->create()->praktikan;
        $this->travelTo(now()->startOfMinute());

        $this->actingAs($asprak)->get(route('asprak.kuis.create'))->assertOk()->assertSeeText($class->kode);
        $this->post(route('asprak.kuis.store'), [
            'kelas_praktikum_id' => $class->id, 'judul' => 'Kuis Routing',
            'mulai' => now()->subMinutes(5)->timezone('Asia/Jakarta')->format('Y-m-d\TH:i'),
            'selesai' => now()->addHour()->timezone('Asia/Jakarta')->format('Y-m-d\TH:i'),
            'durasi_menit' => 30, 'max_attempts' => 2, 'published' => '1',
            'soal' => [
                ['pertanyaan' => 'Method untuk membuat?', 'opsi' => ['A' => 'GET', 'B' => 'POST', 'C' => 'PUT', 'D' => 'HEAD'], 'kunci' => 'B', 'poin' => 20],
                ['pertanyaan' => 'Method untuk membaca?', 'opsi' => ['A' => 'GET', 'B' => 'POST', 'C' => 'PUT', 'D' => 'HEAD'], 'kunci' => 'A', 'poin' => 80],
            ],
        ])->assertRedirectToRoute('asprak.kuis.index');
        $quiz = Kuis::query()->sole();
        $this->assertNotNull($quiz->published_at);
        $this->get(route('asprak.kuis.edit', $quiz))->assertNotFound();

        $this->actingAs($student)->get(route('praktikan.kuis.index'))->assertOk()->assertSeeText('Kuis Routing');
        $this->post(route('praktikan.kuis.start', $quiz))->assertRedirect();
        $attempt = AttemptKuis::query()->sole();
        $this->post(route('praktikan.kuis.start', $quiz))->assertRedirectToRoute('praktikan.kuis.attempt.show', [$quiz, $attempt]);
        $questions = SoalKuis::query()->orderBy('urutan')->get();
        $this->get(route('praktikan.kuis.attempt.show', [$quiz, $attempt]))->assertOk()->assertSeeText('Method untuk membuat?')->assertDontSeeText('Jawaban benar');
        $this->post(route('praktikan.kuis.attempt.submit', [$quiz, $attempt]), ['answers' => [$questions[0]->id => 'B', $questions[1]->id => 'C']])
            ->assertRedirectToRoute('praktikan.kuis.results', $quiz);
        $this->assertDatabaseHas('attempt_kuis', ['id' => $attempt->id, 'nilai' => 20]);
        $this->post(route('praktikan.kuis.attempt.submit', [$quiz, $attempt]), ['answers' => []])->assertSessionHasErrors('kuis');
        $this->get(route('praktikan.kuis.results', $quiz))->assertOk()->assertSeeText('20 / 100');
    }

    public function test_quiz_window_duration_and_membership_are_enforced(): void
    {
        $this->travelTo(now()->startOfMinute());
        $quiz = Kuis::factory()->published()->create(['durasi_menit' => 5]);
        SoalKuis::factory()->for($quiz, 'kuis')->create();
        $student = Enrollment::factory()->for($quiz->kelasPraktikum, 'kelasPraktikum')->reviewedAs(EnrollmentStatus::Approved)->create()->praktikan;
        $outsider = User::factory()->withRole(UserRole::Praktikan)->create();

        $this->actingAs($outsider)->post(route('praktikan.kuis.start', $quiz))->assertNotFound();
        $this->actingAs($student)->post(route('praktikan.kuis.start', $quiz))->assertRedirect();
        $attempt = AttemptKuis::query()->sole();
        $this->travel(6)->minutes();
        $this->post(route('praktikan.kuis.attempt.submit', [$quiz, $attempt]), ['answers' => [(string) $quiz->soal()->first()->id => 'B']])
            ->assertRedirectToRoute('praktikan.kuis.results', $quiz);
        $this->assertDatabaseHas('attempt_kuis', ['id' => $attempt->id, 'nilai' => 0]);
        $this->get(route('praktikan.kuis.attempt.show', [$quiz, $attempt]))->assertRedirectToRoute('praktikan.kuis.results', $quiz);
    }

    public function test_expired_attempt_is_recorded_as_zero_and_consumes_the_last_slot(): void
    {
        $this->travelTo(now()->startOfMinute());
        $quiz = Kuis::factory()->published()->create(['durasi_menit' => 2, 'max_attempts' => 1]);
        SoalKuis::factory()->for($quiz, 'kuis')->create();
        $student = Enrollment::factory()->for($quiz->kelasPraktikum, 'kelasPraktikum')->reviewedAs(EnrollmentStatus::Approved)->create()->praktikan;

        $this->actingAs($student)->post(route('praktikan.kuis.start', $quiz))->assertRedirect();
        $attempt = AttemptKuis::query()->sole();
        $this->travel(3)->minutes();
        $this->get(route('praktikan.kuis.results', $quiz))->assertOk()->assertSeeText('Nilai 0');
        $this->assertDatabaseHas('attempt_kuis', ['id' => $attempt->id, 'nilai' => 0]);
        $this->post(route('praktikan.kuis.start', $quiz))->assertSessionHasErrors('kuis');
        $this->assertDatabaseCount('attempt_kuis', 1);
    }

    public function test_unassigned_asprak_cannot_edit_quiz_and_draft_is_hidden_from_student(): void
    {
        $quiz = Kuis::factory()->create();
        $asprak = User::factory()->withRole(UserRole::Asprak)->create();
        $student = Enrollment::factory()->for($quiz->kelasPraktikum, 'kelasPraktikum')->reviewedAs(EnrollmentStatus::Approved)->create()->praktikan;

        $this->actingAs($asprak)->get(route('asprak.kuis.edit', $quiz))->assertNotFound();
        $this->actingAs($student)->get(route('praktikan.kuis.index'))->assertOk()->assertDontSeeText($quiz->judul);
        $this->post(route('praktikan.kuis.start', $quiz))->assertNotFound();
    }
}
