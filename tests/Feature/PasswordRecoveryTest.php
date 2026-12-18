<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class PasswordRecoveryTest extends TestCase
{
    use RefreshDatabase;

    public function test_active_user_can_reset_password_with_single_use_token(): void
    {
        Notification::fake();
        $user = User::factory()->withRole(UserRole::Praktikan)->create();
        $this->get(route('login'))->assertOk()->assertSee('Lupa kata sandi?');
        $this->get(route('password.request'))->assertOk();
        $this->post(route('password.email'), ['email' => $user->email])->assertRedirect()->assertSessionHas('status');

        $token = null;
        Notification::assertSentTo($user, ResetPassword::class, function (ResetPassword $notification) use (&$token): bool {
            $token = $notification->token;

            return true;
        });

        $this->get(route('password.reset', ['token' => $token, 'email' => $user->email]))->assertOk()->assertSee($user->email);
        DB::table('sessions')->insert(['id' => 'old-session', 'user_id' => $user->id, 'payload' => '', 'last_activity' => time()]);
        config()->set('session.driver', 'database');
        $data = ['token' => $token, 'email' => $user->email, 'password' => 'PasswordBaru123', 'password_confirmation' => 'PasswordBaru123'];
        $this->post(route('password.update'), $data)->assertRedirectToRoute('login')->assertSessionHas('status');
        $this->assertTrue(Hash::check('PasswordBaru123', $user->fresh()->password));
        $this->assertDatabaseMissing('sessions', ['id' => 'old-session']);
        $this->post(route('password.update'), $data)->assertSessionHasErrors('email');
    }

    public function test_unknown_and_inactive_accounts_receive_generic_response_without_notification(): void
    {
        Notification::fake();
        $inactive = User::factory()->withRole(UserRole::Asprak)->create(['is_active' => false]);
        $this->post(route('password.email'), ['email' => 'unknown@kampus.ac.id'])->assertSessionHas('status');
        $this->post(route('password.email'), ['email' => $inactive->email])->assertSessionHas('status');
        Notification::assertNothingSent();
    }

    public function test_reset_requires_confirmed_strong_password_and_valid_token(): void
    {
        $user = User::factory()->withRole(UserRole::Asprak)->create();
        $this->post(route('password.update'), [
            'token' => 'invalid', 'email' => $user->email, 'password' => 'short', 'password_confirmation' => 'different',
        ])->assertSessionHasErrors('password');
        $this->post(route('password.update'), [
            'token' => 'invalid', 'email' => $user->email, 'password' => 'StrongPassword123', 'password_confirmation' => 'StrongPassword123',
        ])->assertSessionHasErrors('email');
        $this->assertTrue(Hash::check('password', $user->fresh()->password));
    }
}
