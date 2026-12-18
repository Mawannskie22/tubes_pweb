<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Enrollment;
use App\Models\KelasPraktikum;
use App\Models\MataKuliah;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class EnrollmentTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_register_a_praktikan_directly_without_duplicates(): void
    {
        $admin = User::factory()->withRole(UserRole::Admin)->create();
        $student = User::factory()->withRole(UserRole::Praktikan)->create();
        $kelas = KelasPraktikum::factory()->create();
        $payload = ['kelas_praktikum_id' => $kelas->id, 'praktikan_id' => $student->id];

        $this->actingAs($admin)->get(route('admin.enrollment.create'))->assertOk()->assertSeeText($student->name);
        $this->post(route('admin.enrollment.store'), $payload)->assertRedirectToRoute('admin.enrollment.index');

        $this->assertDatabaseHas('enrollments', [
            ...$payload, 'status' => 'approved', 'reviewed_by' => $admin->id, 'requested_at' => null,
        ]);
        $this->get(route('admin.enrollment.index'))->assertOk()->assertSeeText($student->name)->assertSeeText('Terdaftar');

        $this->post(route('admin.enrollment.store'), $payload)
            ->assertSessionHasErrors(['kelas_praktikum_id' => 'Praktikan sudah terdaftar di kelas ini.']);
        $this->assertDatabaseCount('enrollments', 1);
    }

    public function test_a_praktikan_can_request_a_class_for_their_own_account_only(): void
    {
        $student = User::factory()->withRole(UserRole::Praktikan)->create();
        $anotherStudent = User::factory()->withRole(UserRole::Praktikan)->create();
        $kelas = KelasPraktikum::factory()->create(['kode' => 'IF-44']);

        $this->actingAs($student)->get(route('praktikan.enrollment.index'))->assertOk()->assertSeeText('IF-44');
        $this->post(route('praktikan.enrollment.store'), [
            'kelas_praktikum_id' => $kelas->id, 'praktikan_id' => $anotherStudent->id, 'status' => 'approved',
        ])->assertRedirectToRoute('praktikan.enrollment.index');

        $this->assertDatabaseHas('enrollments', ['kelas_praktikum_id' => $kelas->id, 'praktikan_id' => $student->id, 'status' => 'pending']);
        $this->assertDatabaseCount('enrollments', 1);
        $this->get(route('praktikan.enrollment.index'))->assertOk()->assertSeeText('Menunggu')->assertDontSeeText('Ajukan masuk');
        $this->post(route('praktikan.enrollment.store'), ['kelas_praktikum_id' => $kelas->id])
            ->assertSessionHasErrors(['kelas_praktikum_id' => 'Permintaan untuk kelas ini masih menunggu keputusan admin.']);
        $this->assertDatabaseCount('enrollments', 1);
    }

    public function test_praktikan_can_only_see_their_own_enrollment_history(): void
    {
        $student = User::factory()->withRole(UserRole::Praktikan)->create();
        $hiddenClass = KelasPraktikum::factory()->create(['kode' => 'IF-99', 'is_active' => false]);
        Enrollment::factory()->for($hiddenClass, 'kelasPraktikum')->create();

        $this->actingAs($student)->get(route('praktikan.enrollment.index'))
            ->assertOk()
            ->assertDontSeeText('IF-99')
            ->assertDontSeeText('Menunggu');
    }

    public function test_admin_can_approve_a_request_and_cannot_review_it_twice(): void
    {
        $request = Enrollment::factory()->create();
        $admin = User::factory()->withRole(UserRole::Admin)->create();

        $this->actingAs($admin)->get(route('admin.enrollment.review', $request))
            ->assertOk()->assertSeeText($request->praktikan->name)->assertSeeText('Setujui');
        $this->patch(route('admin.enrollment.update', $request), ['status' => 'approved', 'request_version' => $request->request_version])
            ->assertRedirectToRoute('admin.enrollment.index');

        $this->assertDatabaseHas('enrollments', ['id' => $request->id, 'status' => 'approved', 'reviewed_by' => $admin->id]);
        $this->assertNotNull($request->fresh()->reviewed_at);
        $this->patch(route('admin.enrollment.update', $request), ['status' => 'rejected', 'request_version' => $request->request_version])
            ->assertSessionHasErrors(['status' => 'Permintaan ini sudah ditinjau.']);
        $this->assertDatabaseHas('enrollments', ['id' => $request->id, 'status' => 'approved']);
    }

    public function test_admin_can_reject_a_request_and_praktikan_can_submit_it_again(): void
    {
        $request = Enrollment::factory()->create();
        $admin = User::factory()->withRole(UserRole::Admin)->create();

        $this->actingAs($admin)->patch(route('admin.enrollment.update', $request), ['status' => 'rejected', 'request_version' => $request->request_version])
            ->assertRedirectToRoute('admin.enrollment.index');
        $this->assertDatabaseHas('enrollments', ['id' => $request->id, 'status' => 'rejected', 'reviewed_by' => $admin->id]);

        $this->actingAs($request->praktikan)->get(route('praktikan.enrollment.index'))
            ->assertOk()->assertSeeText('Ditolak')->assertSeeText('Ajukan masuk');
        $this->post(route('praktikan.enrollment.store'), ['kelas_praktikum_id' => $request->kelas_praktikum_id])
            ->assertRedirectToRoute('praktikan.enrollment.index');
        $this->assertDatabaseHas('enrollments', [
            'id' => $request->id, 'status' => 'pending', 'reviewed_by' => null, 'request_version' => $request->request_version + 1,
        ]);
        $this->assertDatabaseCount('enrollments', 1);

        $this->actingAs($admin)->patch(route('admin.enrollment.update', $request), [
            'status' => 'approved', 'request_version' => $request->request_version,
        ])->assertSessionHasErrors(['status' => 'Praktikan mengajukan permintaan baru. Tinjau kembali sebelum memutuskan.']);
        $this->assertDatabaseHas('enrollments', ['id' => $request->id, 'status' => 'pending']);
    }

    public function test_request_for_a_class_that_closed_can_be_rejected_but_not_approved(): void
    {
        $kelas = KelasPraktikum::factory()->create(['is_active' => false]);
        $request = Enrollment::factory()->for($kelas, 'kelasPraktikum')->create();
        $admin = User::factory()->withRole(UserRole::Admin)->create();

        $this->actingAs($admin)->patch(route('admin.enrollment.update', $request), ['status' => 'approved', 'request_version' => $request->request_version])
            ->assertSessionHasErrors(['kelas_praktikum_id' => 'Pilih kelas praktikum yang masih aktif.']);
        $this->assertDatabaseHas('enrollments', ['id' => $request->id, 'status' => 'pending']);

        $this->patch(route('admin.enrollment.update', $request), ['status' => 'rejected', 'request_version' => $request->request_version])
            ->assertRedirectToRoute('admin.enrollment.index');
        $this->assertDatabaseHas('enrollments', ['id' => $request->id, 'status' => 'rejected']);
    }

    public function test_praktikan_cannot_request_an_inactive_course(): void
    {
        $course = MataKuliah::factory()->inactive()->create();
        $kelas = KelasPraktikum::factory()->for($course, 'mataKuliah')->create();
        $student = User::factory()->withRole(UserRole::Praktikan)->create();

        $this->actingAs($student)->post(route('praktikan.enrollment.store'), ['kelas_praktikum_id' => $kelas->id])
            ->assertSessionHasErrors(['kelas_praktikum_id' => 'Mata kuliah untuk kelas ini sudah tidak aktif.']);
        $this->assertDatabaseCount('enrollments', 0);
    }

    #[TestWith([UserRole::Asprak, true])]
    #[TestWith([UserRole::Praktikan, false])]
    public function test_admin_cannot_register_an_ineligible_praktikan(UserRole $role, bool $active): void
    {
        $student = User::factory()->withRole($role)->create(['is_active' => $active]);
        $admin = User::factory()->withRole(UserRole::Admin)->create();
        $kelas = KelasPraktikum::factory()->create();

        $this->actingAs($admin)->post(route('admin.enrollment.store'), [
            'kelas_praktikum_id' => $kelas->id, 'praktikan_id' => $student->id,
        ])->assertSessionHasErrors(['praktikan_id' => 'Pilih praktikan yang akunnya aktif.']);
        $this->assertDatabaseCount('enrollments', 0);
    }

    public function test_guest_cannot_submit_an_enrollment_request(): void
    {
        $this->post(route('praktikan.enrollment.store'))->assertRedirectToRoute('login');
    }

    #[TestWith([UserRole::Asprak])]
    #[TestWith([UserRole::Praktikan])]
    public function test_non_admin_cannot_review_or_manually_register(UserRole $role): void
    {
        $user = User::factory()->withRole($role)->create();
        $request = Enrollment::factory()->create();

        $this->actingAs($user)->get(route('admin.enrollment.review', $request))->assertForbidden();
        $this->patch(route('admin.enrollment.update', $request), ['status' => 'approved', 'request_version' => $request->request_version])->assertForbidden();
        $this->post(route('admin.enrollment.store'))->assertForbidden();

        $this->assertDatabaseHas('enrollments', ['id' => $request->id, 'status' => 'pending']);
    }
}
