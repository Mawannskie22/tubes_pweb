@extends('lms.layouts.app', [
    'role' => 'admin',
    'page' => 'pengguna',
    'title' => $user ? 'Edit pengguna' : 'Tambah pengguna',
    'subtitle' => $user ? 'Perbarui identitas dan peran akun.' : 'Isi identitas dan peran untuk membuat akun.',
])

@section('content')
    @php
        $editingOwnAccount = $user?->is(auth()->user()) ?? false;
        $name = old('name', $user?->name);
        $email = old('email', $user?->email);
        $nim = old('nim', $user?->nim);
    @endphp

    <section class="admin-panel max-w-2xl" aria-labelledby="user-details-heading">
        <div class="admin-section-heading">
            <h2 id="user-details-heading">Detail akun</h2>
        </div>
        <form class="grid gap-5 px-4 pb-5 sm:px-6" method="POST" action="{{ $user ? route('admin.pengguna.update', $user) : route('admin.pengguna.store') }}">
            @csrf
            @if ($user)
                @method('PATCH')
            @endif

            @if ($errors->any())
                <p class="form-error" role="alert">{{ $errors->first('account') ?: 'Periksa kolom yang ditandai sebelum menyimpan.' }}</p>
            @endif

            <div class="grid gap-1.5">
                <label class="text-sm font-semibold" for="user-name">Nama lengkap</label>
                <input class="input" id="user-name" name="name" value="{{ is_string($name) ? $name : '' }}" maxlength="255" required
                    @error('name') aria-invalid="true" aria-describedby="user-name-error" @enderror>
                @error('name')
                    <p class="admin-field-error" id="user-name-error">{{ $message }}</p>
                @enderror
            </div>

            <div class="grid gap-1.5">
                <label class="text-sm font-semibold" for="user-email">Email</label>
                <input class="input" id="user-email" name="email" type="email" value="{{ is_string($email) ? $email : '' }}" maxlength="254" required
                    @error('email') aria-invalid="true" aria-describedby="user-email-error" @enderror>
                @error('email')
                    <p class="admin-field-error" id="user-email-error">{{ $message }}</p>
                @enderror
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <div class="grid gap-1.5">
                    <label class="text-sm font-semibold" for="user-nim">NIM (opsional)</label>
                    <input class="input" id="user-nim" name="nim" value="{{ is_string($nim) ? $nim : '' }}" maxlength="30"
                        @error('nim') aria-invalid="true" aria-describedby="user-nim-error" @enderror>
                    @error('nim')
                        <p class="admin-field-error" id="user-nim-error">{{ $message }}</p>
                    @enderror
                </div>

                <div class="grid gap-1.5">
                    <label class="text-sm font-semibold" for="user-role">Peran</label>
                    @if ($editingOwnAccount)
                        <input type="hidden" name="role" value="{{ $user->role->value }}">
                        <input class="input" id="user-role" value="{{ $user->role->label() }}" readonly>
                    @else
                        <select class="input" id="user-role" name="role" required
                            @error('role') aria-invalid="true" aria-describedby="user-role-error" @enderror>
                            @foreach ([\App\Enums\UserRole::Asprak, \App\Enums\UserRole::Praktikan] as $option)
                                <option value="{{ $option->value }}" @selected(old('role', $user?->role->value ?? 'praktikan') === $option->value)>{{ $option->label() }}</option>
                            @endforeach
                        </select>
                    @endif
                    @error('role')
                        <p class="admin-field-error" id="user-role-error">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            @unless ($user)
                <div class="grid gap-4 sm:grid-cols-2">
                    <div class="grid gap-1.5">
                        <label class="text-sm font-semibold" for="user-password">Kata sandi</label>
                        <input class="input" id="user-password" name="password" type="password" autocomplete="new-password" minlength="8" required
                            aria-describedby="user-password-hint{{ $errors->has('password') ? ' user-password-error' : '' }}"
                            @error('password') aria-invalid="true" @enderror>
                        <p class="admin-field-hint" id="user-password-hint">Minimal 8 karakter.</p>
                        @error('password')
                            <p class="admin-field-error" id="user-password-error">{{ $message }}</p>
                        @enderror
                    </div>
                    <div class="grid content-start gap-1.5">
                        <label class="text-sm font-semibold" for="user-password-confirmation">Konfirmasi kata sandi</label>
                        <input class="input" id="user-password-confirmation" name="password_confirmation" type="password" autocomplete="new-password" required>
                    </div>
                </div>
            @endunless

            <div class="flex flex-wrap justify-end gap-2">
                <a class="button button--soft" href="{{ route('admin.pengguna.index') }}">Batal</a>
                <button class="button button--dark" type="submit">{{ $user ? 'Simpan perubahan' : 'Tambah pengguna' }}</button>
            </div>
        </form>
    </section>

    @if ($user)
        <section class="admin-panel max-w-2xl" aria-labelledby="user-status-heading">
            <div class="admin-section-heading">
                <div>
                    <h2 id="user-status-heading">Status akun</h2>
                    <p>{{ $user->is_active ? 'Akun ini aktif.' : 'Akun ini dinonaktifkan.' }}</p>
                </div>
                @if ($user->is_active && ! $editingOwnAccount)
                    <button class="button button--soft" type="button" data-modal-open="deactivate-user" aria-haspopup="dialog">Nonaktifkan akun</button>
                @endif
            </div>
        </section>

        @if ($user->is_active && ! $editingOwnAccount)
            <dialog class="modal admin-modal" id="deactivate-user" aria-labelledby="deactivate-heading" aria-describedby="deactivate-description">
                <form class="modal-form" method="POST" action="{{ route('admin.pengguna.deactivate', $user) }}">
                    @csrf
                    @method('PATCH')
                    <div class="modal-head">
                        <div>
                            <h2 id="deactivate-heading">Nonaktifkan akun?</h2>
                            <p id="deactivate-description">{{ $user->name }} akan kehilangan akses ke portal praktikum.</p>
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
