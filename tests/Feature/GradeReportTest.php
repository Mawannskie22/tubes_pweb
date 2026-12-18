<?php

namespace Tests\Feature;

use App\Enums\EnrollmentStatus;
use App\Enums\UserRole;
use App\Models\AttemptKuis;
use App\Models\Enrollment;
use App\Models\KelasPraktikum;
use App\Models\Kuis;
use App\Models\SubmissionTugas;
use App\Models\TugasPraktikum;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GradeReportTest extends TestCase
{
    use RefreshDatabase;

    public function test_report_uses_best_graded_attempts_weights_and_exports_the_same_scores(): void
    {
        $class = KelasPraktikum::factory()->create(['bobot_tp' => 40, 'bobot_tr' => 20, 'bobot_kuis' => 40]);
        $asprak = User::factory()->withRole(UserRole::Asprak)->create();
        $class->asisten()->attach($asprak);
        $student = Enrollment::factory()->for($class, 'kelasPraktikum')->reviewedAs(EnrollmentStatus::Approved)->create()->praktikan;
        $other = Enrollment::factory()->for($class, 'kelasPraktikum')->reviewedAs(EnrollmentStatus::Approved)->create()->praktikan;
        $other->update(['name' => '=1+1']);
        $tp = TugasPraktikum::factory()->published()->for($class, 'kelasPraktikum')->create(['judul' => 'TP A', 'jenis' => 'TP']);
        $tr = TugasPraktikum::factory()->published()->for($class, 'kelasPraktikum')->create(['judul' => 'TR A', 'jenis' => 'TR']);
        $quiz = Kuis::factory()->published()->for($class, 'kelasPraktikum')->create(['judul' => 'Kuis A']);
        TugasPraktikum::factory()->for($class, 'kelasPraktikum')->create(['judul' => 'Draft tersembunyi']);

        SubmissionTugas::factory()->for($tp, 'tugas')->for($student, 'praktikan')->create(['nilai' => 60, 'feedback' => 'Versi lama']);
        SubmissionTugas::factory()->for($tp, 'tugas')->for($student, 'praktikan')->create(['attempt_number' => 2, 'nilai' => 80, 'feedback' => 'Sudah baik']);
        SubmissionTugas::factory()->for($tr, 'tugas')->for($student, 'praktikan')->create(['nilai' => 70, 'feedback' => 'Lengkapi referensi']);
        SubmissionTugas::factory()->for($tp, 'tugas')->for($other, 'praktikan')->create(['nilai' => 90]);
        AttemptKuis::factory()->for($quiz, 'kuis')->for($student, 'praktikan')->create(['nilai' => 40, 'submitted_at' => now()]);
        AttemptKuis::factory()->for($quiz, 'kuis')->for($student, 'praktikan')->create(['attempt_number' => 2, 'nilai' => 90, 'submitted_at' => now()]);

        $this->actingAs($asprak)->get(route('asprak.rekap.index', ['kelas' => $class->id]))
            ->assertOk()->assertSeeText('TP A')->assertSeeText('82')->assertSeeText('Belum lengkap')->assertDontSeeText('Draft tersembunyi');
        $csv = $this->get(route('asprak.rekap.export', $class))->assertOk()->assertDownload();
        $content = $csv->streamedContent();
        $this->assertStringContainsString('82,Lengkap', $content);
        $this->assertStringContainsString('Belum lengkap', $content);
        $this->assertStringContainsString("'=1+1", $content);

        $this->actingAs($student)->get(route('praktikan.nilai.index', ['kelas' => $class->id]))
            ->assertOk()->assertSeeText('82')->assertSeeText('Sudah baik')->assertDontSeeText($other->name);
    }

    public function test_report_is_hidden_from_unassigned_asprak_and_unenrolled_praktikan(): void
    {
        $class = KelasPraktikum::factory()->create();
        $asprak = User::factory()->withRole(UserRole::Asprak)->create();
        $student = User::factory()->withRole(UserRole::Praktikan)->create();

        $this->actingAs($asprak)->get(route('asprak.rekap.index', ['kelas' => $class->id]))->assertNotFound();
        $this->get(route('asprak.rekap.export', $class))->assertNotFound();
        $this->actingAs($student)->get(route('praktikan.nilai.index', ['kelas' => $class->id]))->assertNotFound();
    }
}
