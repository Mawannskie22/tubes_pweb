<?php

namespace Tests\Feature;

use App\Enums\EnrollmentStatus;
use App\Enums\UserRole;
use App\Models\Enrollment;
use App\Models\KelasPraktikum;
use App\Models\MataKuliah;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_counts_real_data_and_excludes_inactive_accounts_and_classes(): void
    {
        $admin = User::factory()->withRole(UserRole::Admin)->create();
        User::factory()->withRole(UserRole::SuperAdmin)->create();
        $assistant = User::factory()->withRole(UserRole::Asprak)->create(['name' => 'Asisten Web']);
        $activeCourse = MataKuliah::factory()->create(['nama' => 'Pemrograman Web']);
        $inactiveCourse = MataKuliah::factory()->inactive()->create(['nama' => 'Mata Kuliah Arsip']);
        $activeClass = KelasPraktikum::factory()->for($activeCourse, 'mataKuliah')->create(['kode' => 'WEB-A']);
        KelasPraktikum::factory()->for($inactiveCourse, 'mataKuliah')->create(['kode' => 'ARSIP-A', 'is_active' => false]);
        $activeClass->asisten()->attach($assistant);
        User::factory()->withRole(UserRole::Praktikan)->create(['is_active' => false]);

        Enrollment::factory()->for($activeClass, 'kelasPraktikum')->create();
        Enrollment::factory()->for($activeClass, 'kelasPraktikum')->reviewedAs(EnrollmentStatus::Approved)->create(['reviewed_by' => $admin->id]);
        Enrollment::factory()->for($activeClass, 'kelasPraktikum')->reviewedAs(EnrollmentStatus::Rejected)->create(['reviewed_by' => $admin->id]);

        $this->actingAs($admin)->get(route('admin.dashboard.index'))
            ->assertOk()
            ->assertViewHas('activeAccountCount', 4)
            ->assertViewHas('courseCount', 2)
            ->assertViewHas('activeClassCount', 1)
            ->assertViewHas('recentClasses', fn (Collection $classes): bool => $classes->first()->praktikan_terdaftar === 1)
            ->assertSeeText('1 pendaftaran disetujui')
            ->assertSeeText('1 permintaan menunggu')
            ->assertSeeText('WEB-A')
            ->assertSeeText('Asisten Web')
            ->assertDontSeeText('ARSIP-A');
    }

    public function test_dashboard_shows_empty_state_before_any_classes_or_enrollments_exist(): void
    {
        $admin = User::factory()->withRole(UserRole::Admin)->create();

        $this->actingAs($admin)->get(route('admin.dashboard.index'))
            ->assertOk()
            ->assertSeeText('Belum ada kelas aktif.')
            ->assertSeeText('0 pendaftaran disetujui')
            ->assertSeeText('0 permintaan menunggu');
    }
}
