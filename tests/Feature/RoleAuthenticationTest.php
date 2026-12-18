<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use Database\Seeders\LocalAdminSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class RoleAuthenticationTest extends TestCase
{
    use RefreshDatabase;

    #[TestWith([UserRole::SuperAdmin, '/superadmin/dashboard'])]
    #[TestWith([UserRole::Admin, '/admin/dashboard'])]
    #[TestWith([UserRole::Asprak, '/asprak/dashboard'])]
    #[TestWith([UserRole::Praktikan, '/praktikan/dashboard'])]
    public function test_login_redirects_each_role_to_its_dashboard(UserRole $role, string $dashboard): void
    {
        $user = User::factory()->withRole($role)->create();

        $this->withSession(['url.intended' => route('admin.pengguna.index')])
            ->post(route('login.store'), ['email' => $user->email, 'password' => 'password'])
            ->assertRedirect($dashboard);

        $this->assertAuthenticatedAs($user);
        $this->get($dashboard)->assertOk()->assertSee($user->name)->assertSee('Keluar');
        $this->get(route('login'))->assertRedirect($dashboard);
    }

    #[TestWith(['/superadmin/dashboard'])]
    #[TestWith(['/admin/dashboard'])]
    #[TestWith(['/asprak/dashboard'])]
    #[TestWith(['/praktikan/dashboard'])]
    public function test_a_guest_is_redirected_from_a_protected_dashboard(string $dashboard): void
    {
        $this->get($dashboard)->assertRedirectToRoute('login');
    }

    public function test_a_guest_cannot_store_a_mata_kuliah(): void
    {
        $this->post(route('admin.mata-kuliah.store'))->assertRedirectToRoute('login');

        $this->assertDatabaseCount('mata_kuliah', 0);
    }

    #[TestWith([UserRole::Asprak])]
    #[TestWith([UserRole::Praktikan])]
    #[TestWith([UserRole::SuperAdmin])]
    public function test_non_admin_cannot_access_mata_kuliah(UserRole $role): void
    {
        $user = User::factory()->withRole($role)->create();

        $this->actingAs($user)->get(route('admin.mata-kuliah.index'))->assertForbidden();
        $this->post(route('admin.mata-kuliah.store'), [
            'kode' => 'JK-205',
            'nama' => 'Jaringan Komputer',
            'sks' => 3,
            'semester' => 'Ganjil',
        ])->assertForbidden();

        $this->assertDatabaseCount('mata_kuliah', 0);
    }

    #[TestWith([UserRole::Admin, '/superadmin/dashboard'])]
    #[TestWith([UserRole::Asprak, '/superadmin/dashboard'])]
    #[TestWith([UserRole::Praktikan, '/superadmin/dashboard'])]
    #[TestWith([UserRole::SuperAdmin, '/admin/dashboard'])]
    #[TestWith([UserRole::SuperAdmin, '/asprak/dashboard'])]
    #[TestWith([UserRole::SuperAdmin, '/praktikan/dashboard'])]
    #[TestWith([UserRole::Admin, '/asprak/dashboard'])]
    #[TestWith([UserRole::Praktikan, '/asprak/dashboard'])]
    #[TestWith([UserRole::Admin, '/praktikan/dashboard'])]
    #[TestWith([UserRole::Asprak, '/praktikan/dashboard'])]
    public function test_only_the_matching_role_can_access_a_role_dashboard(UserRole $role, string $dashboard): void
    {
        $user = User::factory()->withRole($role)->create();

        $this->actingAs($user)->get($dashboard)->assertForbidden();
    }

    public function test_wrong_credentials_leave_the_user_signed_out(): void
    {
        $user = User::factory()->create();

        $this->from(route('login'))->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'invalid-password',
        ])->assertRedirectToRoute('login')
            ->assertSessionHasErrors(['email' => 'Email atau kata sandi tidak cocok.']);

        $this->assertGuest();
    }

    public function test_login_is_rate_limited_after_repeated_attempts(): void
    {
        $user = User::factory()->create();
        $credentials = ['email' => $user->email, 'password' => 'invalid-password'];

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->post(route('login.store'), $credentials)->assertSessionHasErrors('email');
        }

        $this->post(route('login.store'), $credentials)->assertTooManyRequests();
        $this->assertGuest();
    }

    public function test_logout_clears_the_session_and_protected_access(): void
    {
        $user = User::factory()->withRole(UserRole::Admin)->create();

        $this->actingAs($user)->withSession(['dashboard_filter' => 'semester'])
            ->post(route('logout'))
            ->assertRedirectToRoute('login')
            ->assertSessionMissing('dashboard_filter');

        $this->assertGuest();
        $this->get(route('admin.dashboard.index'))->assertRedirectToRoute('login');
    }

    public function test_local_seed_preserves_the_existing_admin_account_and_password(): void
    {
        $this->app->instance('env', 'local');
        $admin = User::factory()->create(['email' => 'admin@kampus.ac.id']);
        $otherUser = User::factory()->create();

        $this->seed(LocalAdminSeeder::class);

        $this->assertDatabaseHas('users', ['id' => $admin->id, 'role' => 'admin', 'password' => $admin->password]);
        $this->assertDatabaseHas('users', ['id' => $otherUser->id, 'role' => 'praktikan']);
        $this->assertDatabaseCount('users', 2);
    }

    public function test_demo_admin_is_not_seeded_outside_local(): void
    {
        $this->seed(LocalAdminSeeder::class);

        $this->assertDatabaseMissing('users', ['email' => 'admin@kampus.ac.id']);
    }
}
