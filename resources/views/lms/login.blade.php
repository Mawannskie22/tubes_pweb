@extends('lms.layouts.access', ['title' => 'Masuk'])

{{-- [FITUR: LOGIN] Form ini mengirim email dan kata sandi ke login.store. --}}
@section('content')
<h2>Selamat datang kembali</h2>
<p class="login-subtitle">Masuk dengan akun kampus kamu.</p>
@if (session('status'))<p class="login-subtitle" role="status">{{ session('status') }}</p>@endif

<form class="login-form" method="POST" action="{{ route('login.store') }}">
    @csrf

    @if ($errors->any())
        <p class="login-error" role="alert">{{ $errors->first() }}</p>
    @endif

    <label class="login-label" for="login-email">Email institusi</label>
    <input @class(['login-input', 'is-invalid' => $errors->has('email')]) id="login-email" name="email" type="email" autocomplete="email" placeholder="nama@kampus.ac.id" value="{{ old('email') }}" required>

    <label class="login-label" for="login-password">Kata sandi</label>
    <div class="login-field">
        <input @class(['login-input', 'is-invalid' => $errors->has('password')]) id="login-password" name="password" type="password" autocomplete="current-password" placeholder="Masukkan kata sandi" required>
        <button class="login-eye" type="button" data-password-toggle="login-password" aria-label="Tampilkan kata sandi">
            <svg viewBox="0 0 24 24" fill="none" aria-hidden="true">
                <path d="M2 12s3.6-6 10-6 10 6 10 6-3.6 6-10 6-10-6-10-6Z" stroke="currentColor" stroke-width="1.8"/>
                <circle cx="12" cy="12" r="2.6" stroke="currentColor" stroke-width="1.8"/>
            </svg>
        </button>
    </div>

    <div class="login-row">
        <label class="login-check"><input type="checkbox" name="remember" value="1" @checked(old('remember'))><span>Ingat saya</span></label>
        <a class="login-link" href="{{ route('password.request') }}">Lupa kata sandi?</a>
    </div>

    <button class="login-submit" type="submit">Masuk ke dashboard</button>
</form>

<div class="login-footer">
    <span>Butuh bantuan akses?</span>
    <a class="login-link" href="{{ route('help.create') }}">Hubungi administrator</a>
</div>
@endsection
