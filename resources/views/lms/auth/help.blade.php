@extends('lms.layouts.access', ['title' => 'Bantuan akses'])

{{-- [FITUR: BANTUAN] Form bantuan dapat diakses sebelum masuk ke akun. --}}
@section('content')
<h2>Form bantuan</h2>
<p class="login-subtitle">Pesanmu masuk ke antrean administrator untuk ditindaklanjuti.</p>
    @if (session('status'))<p class="login-subtitle" role="status">{{ session('status') }}</p>@endif
    @if ($errors->any())<p class="login-error" role="alert">{{ $errors->first() }}</p>@endif
    <form class="login-form" method="POST" action="{{ route('help.store') }}">@csrf
        <label class="login-label" for="help-name">Nama</label><input class="login-input" id="help-name" name="name" value="{{ old('name', auth()->user()?->name) }}" maxlength="150" @if (auth()->check()) readonly @endif required>
        <label class="login-label" for="help-email">Email untuk dihubungi</label><input class="login-input" id="help-email" type="email" name="email" value="{{ old('email', auth()->user()?->email) }}" maxlength="255" @if (auth()->check()) readonly @endif required>
        <label class="login-label" for="help-subject">Topik</label><input class="login-input" id="help-subject" name="subject" value="{{ old('subject') }}" maxlength="150" required>
        <label class="login-label" for="help-message">Pesan</label><textarea class="login-input" id="help-message" name="message" rows="5" minlength="10" maxlength="5000" required>{{ old('message') }}</textarea>
        <button class="login-submit" type="submit">Kirim pesan</button>
    </form><div class="login-footer"><a class="login-link" href="{{ route('login') }}">Kembali ke login</a></div>
@endsection
