<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Illuminate\View\View;

class PasswordResetController extends Controller
{
    public function create(): View
    {
        return view('lms.auth.forgot-password');
    }

    /**
     * [FITUR: RESET PASSWORD] Kirim tautan pemulihan melalui layanan password Laravel.
     */
    public function sendLink(Request $request): RedirectResponse
    {
        $data = $request->validate(['email' => ['required', 'email', 'max:255']]);
        $isActive = User::query()->where('email', $data['email'])->where('is_active', true)->exists();

        if ($isActive) {
            Password::sendResetLink($data);
        }

        return back()->with('status', 'Jika email terdaftar dan aktif, tautan reset akan dikirim.');
    }

    public function edit(string $token, Request $request): View
    {
        return view('lms.auth.reset-password', ['token' => $token, 'email' => $request->query('email', '')]);
    }

    /**
     * [FITUR: RESET PASSWORD] Password::reset memeriksa token sebelum menyimpan kata sandi baru.
     */
    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'email', 'max:255'],
            'password' => ['required', 'confirmed', PasswordRule::min(10)->letters()->numbers()],
        ], ['password.confirmed' => 'Konfirmasi kata sandi tidak cocok.']);

        if (! User::query()->where('email', $data['email'])->where('is_active', true)->exists()) {
            return back()->withErrors(['email' => 'Tautan reset tidak valid atau sudah kedaluwarsa.']);
        }

        $status = Password::reset($data, function (User $user, string $password): void {
            $user->forceFill(['password' => $password, 'remember_token' => Str::random(60)])->save();

            if (config('session.driver') === 'database') {
                DB::table((string) config('session.table', 'sessions'))->where('user_id', $user->id)->delete();
            }

            event(new PasswordReset($user));
        });

        return $status === Password::PasswordReset
            ? redirect()->route('login')->with('status', 'Kata sandi berhasil diperbarui. Silakan masuk.')
            : back()->withErrors(['email' => 'Tautan reset tidak valid atau sudah kedaluwarsa.']);
    }
}
