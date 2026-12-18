<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class SuperadminAslabManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_guest_is_redirected_from_aslab_management(): void
    {
        $this->get(route('superadmin.aslab.index'))->assertRedirectToRoute('login');
        $this->post(route('superadmin.aslab.store'))->assertRedirectToRoute('login');
    }

    #[TestWith([UserRole::Admin])]
    #[TestWith([UserRole::Asprak])]
    #[TestWith([UserRole::Praktikan])]
    public function test_only_superadmin_can_manage_aslab_accounts(UserRole $role): void
    {
        $actor = User::factory()->withRole($role)->create();
        $aslab = User::factory()->withRole(UserRole::Admin)->create();

        $this->actingAs($actor)->get(route('superadmin.aslab.index'))->assertForbidden();
        $this->get(route('superadmin.aslab.create'))->assertForbidden();
        $this->get(route('superadmin.aslab.edit', $aslab))->assertForbidden();
        $this->post(route('superadmin.aslab.store'))->assertForbidden();
        $this->patch(route('superadmin.aslab.update', $aslab))->assertForbidden();
        $this->patch(route('superadmin.aslab.deactivate', $aslab))->assertForbidden();
        $this->patch(route('superadmin.aslab.activate', $aslab))->assertForbidden();

        $this->assertDatabaseHas('users', ['id' => $aslab->id, 'role' => 'admin', 'is_active' => true]);
    }

    public function test_superadmin_sees_only_aslab_accounts_and_can_search_them(): void
    {
        $dosen = User::factory()->withRole(UserRole::SuperAdmin)->create();
        $matchingAslab = User::factory()->withRole(UserRole::Admin)->create(['name' => 'Nadia Aslab']);
        $otherAslab = User::factory()->withRole(UserRole::Admin)->create(['name' => 'Raka Aslab']);
        $asprak = User::factory()->withRole(UserRole::Asprak)->create(['name' => 'Nadia Asprak']);

        $this->actingAs($dosen)->get(route('superadmin.aslab.index', ['search' => 'Nadia']))
            ->assertOk()
            ->assertSeeText($matchingAslab->name)
            ->assertDontSeeText($otherAslab->name)
            ->assertDontSeeText($asprak->name);
    }

    public function test_superadmin_can_create_an_active_aslab_with_a_hashed_password(): void
    {
        $dosen = User::factory()->withRole(UserRole::SuperAdmin)->create();

        $this->actingAs($dosen)->get(route('superadmin.aslab.create'))->assertOk()->assertSeeText('Tambah akun Aslab');
        $this->post(route('superadmin.aslab.store'), [
            'name' => 'Aslab Baru',
            'email' => 'ASLAB.BARU@example.test',
            'nim' => 'nim-101',
            'password' => 'password-baru',
            'password_confirmation' => 'password-baru',
            'is_active' => false,
        ])->assertRedirectToRoute('superadmin.aslab.index');

        $aslab = User::query()->where('email', 'aslab.baru@example.test')->firstOrFail();
        $this->assertSame(UserRole::Admin, $aslab->role);
        $this->assertSame('NIM-101', $aslab->nim);
        $this->assertTrue($aslab->is_active);
        $this->assertTrue(Hash::check('password-baru', $aslab->password));
    }

    public function test_superadmin_can_edit_an_aslab_without_changing_its_role(): void
    {
        $dosen = User::factory()->withRole(UserRole::SuperAdmin)->create();
        $aslab = User::factory()->withRole(UserRole::Admin)->create();

        $this->actingAs($dosen)->get(route('superadmin.aslab.edit', $aslab))->assertOk();
        $this->patch(route('superadmin.aslab.update', $aslab), [
            'name' => 'Aslab Diperbarui',
            'email' => $aslab->email,
            'nim' => 'nim-202',
        ])->assertRedirectToRoute('superadmin.aslab.index');

        $this->assertDatabaseHas('users', ['id' => $aslab->id, 'name' => 'Aslab Diperbarui', 'nim' => 'NIM-202', 'role' => 'admin']);
    }

    #[TestWith(['admin'])]
    #[TestWith(['superadmin'])]
    #[TestWith(['asprak'])]
    public function test_superadmin_cannot_submit_a_role_in_the_aslab_form(string $role): void
    {
        $dosen = User::factory()->withRole(UserRole::SuperAdmin)->create();

        $this->actingAs($dosen)->post(route('superadmin.aslab.store'), [
            'name' => 'Akun Baru',
            'email' => 'akun.baru@example.test',
            'role' => $role,
            'password' => 'password-baru',
            'password_confirmation' => 'password-baru',
        ])->assertSessionHasErrors(['role' => 'Peran akun Aslab ditetapkan oleh sistem.']);

        $this->assertDatabaseCount('users', 1);
    }

    public function test_superadmin_can_deactivate_and_reactivate_an_aslab(): void
    {
        $dosen = User::factory()->withRole(UserRole::SuperAdmin)->create();
        User::factory()->withRole(UserRole::Admin)->create();
        $aslab = User::factory()->withRole(UserRole::Admin)->create();

        $this->actingAs($dosen)->patch(route('superadmin.aslab.deactivate', $aslab))
            ->assertRedirectToRoute('superadmin.aslab.index');
        $this->assertDatabaseHas('users', ['id' => $aslab->id, 'is_active' => false, 'remember_token' => null]);

        $this->patch(route('superadmin.aslab.activate', $aslab))
            ->assertRedirectToRoute('superadmin.aslab.index');
        $this->assertDatabaseHas('users', ['id' => $aslab->id, 'is_active' => true]);
    }

    public function test_superadmin_cannot_deactivate_the_last_active_aslab(): void
    {
        $dosen = User::factory()->withRole(UserRole::SuperAdmin)->create();
        $aslab = User::factory()->withRole(UserRole::Admin)->create();

        $this->actingAs($dosen)->patch(route('superadmin.aslab.deactivate', $aslab))
            ->assertSessionHasErrors(['account' => 'Setidaknya satu akun Aslab harus tetap aktif.']);

        $this->assertDatabaseHas('users', ['id' => $aslab->id, 'is_active' => true]);
    }

    #[TestWith([UserRole::SuperAdmin])]
    #[TestWith([UserRole::Asprak])]
    #[TestWith([UserRole::Praktikan])]
    public function test_superadmin_cannot_manage_non_aslab_accounts(UserRole $role): void
    {
        $dosen = User::factory()->withRole(UserRole::SuperAdmin)->create();
        $target = User::factory()->withRole($role)->create();

        $this->actingAs($dosen)->get(route('superadmin.aslab.edit', $target))->assertForbidden();
        $this->patch(route('superadmin.aslab.update', $target), [
            'name' => 'Nama Diubah',
            'email' => $target->email,
        ])->assertForbidden();
        $this->patch(route('superadmin.aslab.deactivate', $target))->assertForbidden();
        $this->patch(route('superadmin.aslab.activate', $target))->assertForbidden();

        $this->assertDatabaseHas('users', ['id' => $target->id, 'role' => $role->value, 'is_active' => true, 'name' => $target->name]);
    }
}
