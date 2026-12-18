@extends('lms.layouts.app', [
    'role' => 'superadmin',
    'page' => 'aslab',
    'title' => $user ? 'Edit akun Aslab' : 'Tambah akun Aslab',
    'subtitle' => $user ? 'Perbarui identitas akun administrator.' : 'Buat akun administrator operasional baru.',
    'showClassContext' => false,
])

@section('content')
    <section class="admin-panel max-w-2xl" aria-labelledby="aslab-details-heading">
        <div class="admin-section-heading"><h2 id="aslab-details-heading">Detail akun</h2></div>
        <form class="grid gap-5 px-4 pb-5 sm:px-6" method="POST" action="{{ $user ? route('superadmin.aslab.update', $user) : route('superadmin.aslab.store') }}">
            @csrf
            @if ($user)
                @method('PATCH')
            @endif

            @if ($errors->any())
                <p class="form-error" role="alert">{{ $errors->first('account') ?: 'Periksa kolom yang ditandai sebelum menyimpan.' }}</p>
            @endif

            <div class="grid gap-1.5">
                <label class="text-sm font-semibold" for="aslab-name">Nama lengkap</label>
                <input class="input" id="aslab-name" name="name" value="{{ is_string(old('name', $user?->name)) ? old('name', $user?->name) : '' }}" maxlength="255" required
                    @error('name') aria-invalid="true" aria-describedby="aslab-name-error" @enderror>
                @error('name') <p class="admin-field-error" id="aslab-name-error">{{ $message }}</p> @enderror
            </div>

            <div class="grid gap-1.5">
                <label class="text-sm font-semibold" for="aslab-email">Email</label>
                <input class="input" id="aslab-email" name="email" type="email" value="{{ is_string(old('email', $user?->email)) ? old('email', $user?->email) : '' }}" maxlength="254" required
                    @error('email') aria-invalid="true" aria-describedby="aslab-email-error" @enderror>
                @error('email') <p class="admin-field-error" id="aslab-email-error">{{ $message }}</p> @enderror
            </div>

            <div class="grid gap-1.5">
                <label class="text-sm font-semibold" for="aslab-nim">NIM (opsional)</label>
                <input class="input" id="aslab-nim" name="nim" value="{{ is_string(old('nim', $user?->nim)) ? old('nim', $user?->nim) : '' }}" maxlength="30"
                    @error('nim') aria-invalid="true" aria-describedby="aslab-nim-error" @enderror>
                @error('nim') <p class="admin-field-error" id="aslab-nim-error">{{ $message }}</p> @enderror
            </div>

            <div class="grid gap-1.5">
                <span class="text-sm font-semibold">Peran</span>
                <p class="input">Aslab (Administrator)</p>
            </div>

            @unless ($user)
                <div class="grid gap-4 sm:grid-cols-2">
                    <div class="grid gap-1.5">
                        <label class="text-sm font-semibold" for="aslab-password">Kata sandi</label>
                        <input class="input" id="aslab-password" name="password" type="password" autocomplete="new-password" minlength="8" required
                            @error('password') aria-invalid="true" aria-describedby="aslab-password-error" @enderror>
                        @error('password') <p class="admin-field-error" id="aslab-password-error">{{ $message }}</p> @enderror
                    </div>
                    <div class="grid gap-1.5">
                        <label class="text-sm font-semibold" for="aslab-password-confirmation">Konfirmasi kata sandi</label>
                        <input class="input" id="aslab-password-confirmation" name="password_confirmation" type="password" autocomplete="new-password" required>
                    </div>
                </div>
            @endunless

            <div class="flex flex-wrap justify-end gap-2">
                <a class="button button--soft" href="{{ route('superadmin.aslab.index') }}">Batal</a>
                <button class="button button--dark" type="submit">{{ $user ? 'Simpan perubahan' : 'Tambah Aslab' }}</button>
            </div>
        </form>
    </section>

    @if ($user)
        <section class="admin-panel max-w-2xl" aria-labelledby="aslab-status-heading">
            <div class="admin-section-heading">
                <div>
                    <h2 id="aslab-status-heading">Status akun</h2>
                    <p>{{ $user->is_active ? 'Akun ini aktif.' : 'Akun ini dinonaktifkan.' }}</p>
                </div>
                @if ($user->is_active)
                    <button class="button button--soft" type="button" data-modal-open="deactivate-aslab" aria-haspopup="dialog">Nonaktifkan akun</button>
                @else
                    <form method="POST" action="{{ route('superadmin.aslab.activate', $user) }}">
                        @csrf
                        @method('PATCH')
                        <button class="button button--dark" type="submit">Aktifkan akun</button>
                    </form>
                @endif
            </div>
        </section>

        @if ($user->is_active)
            <dialog class="modal admin-modal" id="deactivate-aslab" aria-labelledby="deactivate-aslab-heading" aria-describedby="deactivate-aslab-description">
                <form class="modal-form" method="POST" action="{{ route('superadmin.aslab.deactivate', $user) }}">
                    @csrf
                    @method('PATCH')
                    <div class="modal-head">
                        <div>
                            <h2 id="deactivate-aslab-heading">Nonaktifkan akun Aslab?</h2>
                            <p id="deactivate-aslab-description">{{ $user->name }} akan kehilangan akses administrasi praktikum.</p>
                        </div>
                    </div>
                    <div class="modal-actions">
                        <button class="button button--soft" type="button" data-modal-close autofocus>Batal</button>
                        <button class="button bg-red-700 text-white hover:bg-red-800" type="submit">Nonaktifkan akun</button>
                    </div>
                </form>
            </dialog>
        @endif
    @endif
@endsection
