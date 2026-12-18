@extends('lms.layouts.app', [
    'role' => 'admin',
    'page' => 'enrollment',
    'title' => 'Daftarkan praktikan',
    'subtitle' => 'Pilih praktikan dan kelas untuk mendaftarkan langsung.',
])

@section('content')
    <section class="admin-panel max-w-2xl" aria-labelledby="manual-enrollment-heading">
        <div class="admin-section-heading">
            <h2 id="manual-enrollment-heading">Detail pendaftaran</h2>
        </div>
        <form class="grid gap-5 px-4 pb-5 sm:px-6" method="POST" action="{{ route('admin.enrollment.store') }}">
            @csrf

            <div class="grid gap-1.5">
                <label class="text-sm font-semibold" for="enrollment-student">Praktikan</label>
                <select class="input" id="enrollment-student" name="praktikan_id" required
                    @error('praktikan_id') aria-invalid="true" aria-describedby="enrollment-student-error" @enderror>
                    <option value="">Pilih praktikan</option>
                    @foreach ($students as $student)
                        <option value="{{ $student->id }}" @selected(old('praktikan_id') == $student->id)>
                            {{ $student->name }} · {{ $student->nim ?? $student->email }}
                        </option>
                    @endforeach
                </select>
                @if ($students->isEmpty())
                    <p class="admin-field-hint">Belum ada akun Praktikan aktif. <a class="text-link" href="{{ route('admin.pengguna.index', ['role' => 'praktikan']) }}">Kelola pengguna</a></p>
                @endif
                @error('praktikan_id')
                    <p class="admin-field-error" id="enrollment-student-error" role="alert">{{ $message }}</p>
                @enderror
            </div>

            <div class="grid gap-1.5">
                <label class="text-sm font-semibold" for="enrollment-class">Kelas</label>
                <select class="input" id="enrollment-class" name="kelas_praktikum_id" required
                    @error('kelas_praktikum_id') aria-invalid="true" aria-describedby="enrollment-class-error" @enderror>
                    <option value="">Pilih kelas</option>
                    @foreach ($classes as $kelas)
                        <option value="{{ $kelas->id }}" @selected(old('kelas_praktikum_id') == $kelas->id)>
                            {{ $kelas->mataKuliah->nama }} · {{ $kelas->kode }} · {{ $kelas->semester }} {{ $kelas->tahun_ajaran }}
                        </option>
                    @endforeach
                </select>
                @if ($classes->isEmpty())
                    <p class="admin-field-hint">Belum ada kelas aktif yang bisa dipilih. <a class="text-link" href="{{ route('admin.kelas.index') }}">Kelola kelas</a></p>
                @endif
                @error('kelas_praktikum_id')
                    <p class="admin-field-error" id="enrollment-class-error" role="alert">{{ $message }}</p>
                @enderror
            </div>

            <div class="flex flex-wrap justify-end gap-2">
                <a class="button button--soft" href="{{ route('admin.enrollment.index') }}">Kembali</a>
                <button class="button button--dark" type="submit" @disabled($classes->isEmpty() || $students->isEmpty())>Daftarkan praktikan</button>
            </div>
        </form>
    </section>
@endsection
