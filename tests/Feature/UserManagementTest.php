<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class UserManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_guest_cannot_open_the_users_list(): void
    {
        $this->get(route('admin.pengguna.index'))->assertRedirectToRoute('login');
    }

    #[TestWith([UserRole::Asprak])]
    #[TestWith([UserRole::Praktikan])]
    public function test_non_admins_cannot_manage_users(UserRole $role): void
    {
        $user = User::factory()->withRole($role)->create();
        $admin = User::factory()->withRole(UserRole::Admin)->create();

        $this->actingAs($user)->get(route('admin.pengguna.index'))->assertForbidden();
        $this->post(route('admin.pengguna.store'))->assertForbidden();
        $this->patch(route('admin.pengguna.update', $admin))->assertForbidden();
        $this->patch(route('admin.pengguna.deactivate', $admin))->assertForbidden();
        $this->assertDatabaseHas('users', ['id' => $admin->id, 'is_active' => true, 'role' => 'admin']);
    }

    #[TestWith(['Nadia', 'name'])]
    #[TestWith(['1302240042', 'nim'])]
    #[TestWith(['nadia.kelas', 'email'])]
    public function test_user_search_and_role_filters_are_combined(string $search, string $field): void
    {
        $admin = User::factory()->withRole(UserRole::Admin)->create();
        $practitioner = User::factory()->withRole(UserRole::Praktikan)->create([
            'name' => 'Nadia Praktikan',
            'nim' => '1302240042',
            'email' => 'nadia.kelas@example.test',
        ]);
        $assistant = User::factory()->withRole(UserRole::Asprak)->create([
            'name' => $field === 'name' ? 'Nadia Asisten' : 'Asisten Sistem',
            'nim' => $field === 'nim' ? 'A1302240042' : null,
            'email' => $field === 'email' ? 'nadia.kelas.asisten@example.test' : 'asisten@example.test',
        ]);
        $unmatched = User::factory()->withRole(UserRole::Praktikan)->create(['name' => 'Pengguna Lain']);

        $this->actingAs($admin)
            ->get(route('admin.pengguna.index', ['search' => $search, 'role' => 'praktikan']))
            ->assertOk()
            ->assertSeeText($practitioner->name)
            ->assertDontSeeText($assistant->name)
            ->assertDontSeeText($unmatched->name);
    }

    public function test_an_admin_can_create_a_user_with_a_hashed_password(): void
    {
        $admin = User::factory()->withRole(UserRole::Admin)->create();
        $details = [
            'name' => 'Asisten Baru',
            'email' => 'ASISTEN.BARU@example.test',
            'nim' => 'nim-042',
            'role' => 'asprak',
            'password' => 'password-baru',
            'password_confirmation' => 'password-baru',
            'is_active' => false,
        ];

        $this->actingAs($admin)->get(route('admin.pengguna.create'))->assertOk();
        $this->post(route('admin.pengguna.store'), $details)->assertRedirectToRoute('admin.pengguna.index');

        $user = User::where('email', 'asisten.baru@example.test')->firstOrFail();
        $this->assertSame(UserRole::Asprak, $user->role);
        $this->assertSame('NIM-042', $user->nim);
        $this->assertTrue($user->is_active);
        $this->assertTrue(Hash::check($details['password'], $user->password));
    }

    public function test_admin_can_edit_a_user_without_colliding_with_its_own_email_or_nim(): void
    {
        $admin = User::factory()->withRole(UserRole::Admin)->create();
        $user = User::factory()->withRole(UserRole::Praktikan)->create(['nim' => '1302210012']);

        $this->actingAs($admin)->get(route('admin.pengguna.edit', $user))->assertOk();
        $this->patch(route('admin.pengguna.update', $user), [
            'name' => 'Nama Diperbarui',
            'email' => $user->email,
            'nim' => $user->nim,
            'role' => 'asprak',
            'password' => 'tidak-diubah',
            'is_active' => false,
        ])->assertRedirectToRoute('admin.pengguna.index');

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'name' => 'Nama Diperbarui',
            'role' => 'asprak',
            'nim' => $user->nim,
            'is_active' => true,
            'password' => $user->password,
        ]);
    }

    public function test_duplicate_email_and_nim_are_rejected(): void
    {
        $admin = User::factory()->withRole(UserRole::Admin)->create();
        $other = User::factory()->create(['nim' => 'NIM-042']);
        $details = [
            'name' => 'Pengguna Baru',
            'email' => strtoupper($other->email),
            'nim' => 'nim-042',
            'role' => 'praktikan',
            'password' => 'password-baru',
            'password_confirmation' => 'password-baru',
        ];

        $this->actingAs($admin)->post(route('admin.pengguna.store'), $details)
            ->assertSessionHasErrors(['email' => 'Email sudah dipakai.', 'nim' => 'NIM sudah dipakai.']);

        $this->assertDatabaseCount('users', 2);
    }

    public function test_a_new_account_requires_a_valid_role_and_password_confirmation(): void
    {
        $admin = User::factory()->withRole(UserRole::Admin)->create();

        $this->actingAs($admin)->post(route('admin.pengguna.store'), [
            'name' => 'Pengguna Baru',
            'email' => 'user@example.test',
            'role' => 'unknown',
            'password' => 'password-baru',
            'password_confirmation' => 'berbeda',
        ])->assertSessionHasErrors(['role' => 'Pilih peran dari daftar.', 'password' => 'Konfirmasi kata sandi tidak cocok.']);

        $this->assertDatabaseCount('users', 1);
    }

    public function test_the_create_form_renders_after_receiving_an_invalid_name(): void
    {
        $admin = User::factory()->withRole(UserRole::Admin)->create();

        $this->actingAs($admin)->from(route('admin.pengguna.create'))
            ->post(route('admin.pengguna.store'), ['name' => ['Pengguna']])
            ->assertRedirectToRoute('admin.pengguna.create');

        $this->get(route('admin.pengguna.create'))->assertOk()->assertSeeText('Masukkan nama yang valid.');
    }

    public function test_an_admin_can_deactivate_another_account_and_clear_its_remember_token(): void
    {
        $admin = User::factory()->withRole(UserRole::Admin)->create();
        $user = User::factory()->withRole(UserRole::Praktikan)->create();

        $this->actingAs($admin)->patch(route('admin.pengguna.deactivate', $user))
            ->assertRedirectToRoute('admin.pengguna.index');

        $this->assertDatabaseHas('users', ['id' => $user->id, 'is_active' => false, 'remember_token' => null]);
    }

    public function test_an_admin_cannot_deactivate_their_own_account_even_with_another_admin(): void
    {
        $admin = User::factory()->withRole(UserRole::Admin)->create();
        User::factory()->withRole(UserRole::Admin)->create();

        $this->actingAs($admin)->patch(route('admin.pengguna.deactivate', $admin))
            ->assertSessionHasErrors(['account' => 'Kamu tidak bisa mencabut akses administrator dari akun sendiri.']);

        $this->assertDatabaseHas('users', ['id' => $admin->id, 'is_active' => true, 'role' => 'admin']);
    }

    public function test_the_last_active_admin_cannot_be_demoted(): void
    {
        $admin = User::factory()->withRole(UserRole::Admin)->create();
        User::factory()->withRole(UserRole::Admin)->create(['is_active' => false]);

        $this->actingAs($admin)->patch(route('admin.pengguna.update', $admin), [
            'name' => $admin->name,
            'email' => $admin->email,
            'role' => 'praktikan',
        ])->assertSessionHasErrors(['account' => 'Setidaknya satu administrator harus tetap aktif.']);

        $this->assertDatabaseHas('users', ['id' => $admin->id, 'role' => 'admin']);
    }

    public function test_an_inactive_user_cannot_sign_in(): void
    {
        $user = User::factory()->withRole(UserRole::Praktikan)->create(['is_active' => false]);

        $this->from(route('login'))->post(route('login.store'), ['email' => $user->email, 'password' => 'password'])
            ->assertRedirectToRoute('login')
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_deactivation_ends_access_from_an_existing_session(): void
    {
        $user = User::factory()->withRole(UserRole::Praktikan)->create(['is_active' => false]);

        $this->actingAs($user)->withSession(['class_filter' => '24-04'])
            ->get('/praktikan/dashboard')
            ->assertRedirectToRoute('login')
            ->assertSessionMissing('class_filter');

        $this->assertGuest();
    }
}
