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
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SuperadminDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_shows_empty_states_before_classes_and_scores_exist(): void
    {
        $dosen = User::factory()->withRole(UserRole::SuperAdmin)->create();

        $this->actingAs($dosen)->get(route('superadmin.dashboard.index'))
            ->assertOk()
            ->assertViewHas('activeClassCount', 0)
            ->assertViewHas('unassignedClassCount', 0)
            ->assertViewHas('activePractitionerCount', 0)
            ->assertViewHas('gradedTaskCount', 0)
            ->assertViewHas('averageTaskScore', null)
            ->assertViewHas('gradedQuizCount', 0)
            ->assertViewHas('averageQuizScore', null)
            ->assertSeeText('Semua kelas aktif sudah memiliki Asprak pengajar.')
            ->assertSeeText('Belum ada kelas aktif dengan Asprak pengajar.');
    }

    public function test_dashboard_identifies_classes_needing_teachers_and_summarizes_active_data(): void
    {
        $dosen = User::factory()->withRole(UserRole::SuperAdmin)->create();
        $admin = User::factory()->withRole(UserRole::Admin)->create();
        $teacher = User::factory()->withRole(UserRole::Asprak)->create(['name' => 'Nadia Pengajar']);
        $inactiveTeacher = User::factory()->withRole(UserRole::Asprak)->create(['is_active' => false]);
        $studentOne = User::factory()->withRole(UserRole::Praktikan)->create();
        $studentTwo = User::factory()->withRole(UserRole::Praktikan)->create();
        User::factory()->withRole(UserRole::Praktikan)->create(['is_active' => false]);
        $assignedClass = KelasPraktikum::factory()->create(['kode' => 'AP-A']);
        $unassignedClass = KelasPraktikum::factory()->create(['kode' => 'AP-B', 'semester' => 'Ganjil']);
        $staleClass = KelasPraktikum::factory()->create(['kode' => 'AP-C', 'semester' => 'Ganjil']);
        $inactiveClass = KelasPraktikum::factory()->create(['kode' => 'AP-D', 'is_active' => false]);
        $assignedClass->asisten()->attach($teacher);
        $assignedClass->asisten()->attach($inactiveTeacher);
        $staleClass->asisten()->attach($inactiveTeacher);

        foreach ([$studentOne, $studentTwo] as $student) {
            Enrollment::factory()->for($assignedClass, 'kelasPraktikum')->for($student, 'praktikan')->create([
                'status' => EnrollmentStatus::Approved,
                'reviewed_by' => $admin->id,
                'reviewed_at' => now(),
            ]);
        }
        Enrollment::factory()->for($unassignedClass, 'kelasPraktikum')->for($studentOne, 'praktikan')->create();
        Enrollment::factory()->for($inactiveClass, 'kelasPraktikum')->for($studentOne, 'praktikan')->create([
            'status' => EnrollmentStatus::Approved,
            'reviewed_by' => $admin->id,
            'reviewed_at' => now(),
        ]);

        $publishedTask = TugasPraktikum::factory()->published()->for($assignedClass, 'kelasPraktikum')->create();
        $draftTask = TugasPraktikum::factory()->for($assignedClass, 'kelasPraktikum')->create();
        $inactiveClassTask = TugasPraktikum::factory()->published()->for($inactiveClass, 'kelasPraktikum')->create();
        SubmissionTugas::factory()->for($publishedTask, 'tugas')->for($studentOne, 'praktikan')->create(['nilai' => 80]);
        SubmissionTugas::factory()->for($publishedTask, 'tugas')->for($studentTwo, 'praktikan')->create(['nilai' => 100]);
        SubmissionTugas::factory()->for($draftTask, 'tugas')->for($studentOne, 'praktikan')->create(['nilai' => 10]);
        SubmissionTugas::factory()->for($inactiveClassTask, 'tugas')->for($studentOne, 'praktikan')->create(['nilai' => 20]);

        $publishedQuiz = Kuis::factory()->published()->for($assignedClass, 'kelasPraktikum')->create();
        $draftQuiz = Kuis::factory()->for($assignedClass, 'kelasPraktikum')->create();
        $inactiveClassQuiz = Kuis::factory()->published()->for($inactiveClass, 'kelasPraktikum')->create();
        AttemptKuis::factory()->for($publishedQuiz, 'kuis')->for($studentOne, 'praktikan')->create(['nilai' => 60, 'submitted_at' => now()]);
        AttemptKuis::factory()->for($publishedQuiz, 'kuis')->for($studentTwo, 'praktikan')->create(['nilai' => 80, 'submitted_at' => now()]);
        AttemptKuis::factory()->for($publishedQuiz, 'kuis')->for($studentOne, 'praktikan')->create(['attempt_number' => 2, 'nilai' => 100]);
        AttemptKuis::factory()->for($draftQuiz, 'kuis')->for($studentOne, 'praktikan')->create(['nilai' => 10, 'submitted_at' => now()]);
        AttemptKuis::factory()->for($inactiveClassQuiz, 'kuis')->for($studentOne, 'praktikan')->create(['nilai' => 20, 'submitted_at' => now()]);

        $this->actingAs($dosen)->get(route('superadmin.dashboard.index'))
            ->assertOk()
            ->assertViewHas('activeClassCount', 3)
            ->assertViewHas('unassignedClassCount', 2)
            ->assertViewHas('activeAssistantCount', 1)
            ->assertViewHas('activePractitionerCount', 2)
            ->assertViewHas('approvedEnrollmentCount', 2)
            ->assertViewHas('gradedTaskCount', 2)
            ->assertViewHas('averageTaskScore', 90.0)
            ->assertViewHas('gradedQuizCount', 2)
            ->assertViewHas('averageQuizScore', 70.0)
            ->assertViewHas('unassignedClasses', fn (Collection $classes): bool => $classes->modelKeys() === [$unassignedClass->id, $staleClass->id])
            ->assertViewHas('assignedClasses', fn (Collection $classes): bool => $classes->modelKeys() === [$assignedClass->id]
                && $classes->first()->praktikan_terdaftar === 2
                && $classes->first()->asisten->modelKeys() === [$teacher->id])
            ->assertSeeText('Nadia Pengajar')
            ->assertDontSeeText('AP-D');
    }

    public function test_dashboard_updates_when_a_class_receives_an_active_teacher(): void
    {
        $dosen = User::factory()->withRole(UserRole::SuperAdmin)->create();
        $teacher = User::factory()->withRole(UserRole::Asprak)->create();
        $kelas = KelasPraktikum::factory()->create(['kode' => 'AP-A']);

        $this->actingAs($dosen)->get(route('superadmin.dashboard.index'))
            ->assertViewHas('unassignedClassCount', 1);
        $this->patch(route('superadmin.penugasan.update', $kelas), ['asisten_ids' => [$teacher->id]])
            ->assertRedirectToRoute('superadmin.penugasan.index');

        $this->get(route('superadmin.dashboard.index'))
            ->assertOk()
            ->assertViewHas('unassignedClassCount', 0)
            ->assertViewHas('assignedClasses', fn (Collection $classes): bool => $classes->first()?->is($kelas) ?? false);
    }
}
