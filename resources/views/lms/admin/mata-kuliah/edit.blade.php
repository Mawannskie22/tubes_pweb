@extends('lms.layouts.app', [
    'role' => 'admin',
    'page' => 'mata-kuliah',
    'title' => 'Edit mata kuliah',
    'subtitle' => $course->kode.' · '.$course->nama,
])

@section('content')
    @if (session('status'))
        <p class="flash-note" role="status">{{ session('status') }}</p>
    @endif

    <section class="admin-panel max-w-2xl" aria-labelledby="edit-course-heading">
        <div class="admin-section-heading">
            <h2 id="edit-course-heading">Detail mata kuliah</h2>
        </div>

        <form class="grid gap-5 px-4 pb-5 sm:px-6" method="POST" action="{{ route('admin.mata-kuliah.update', $course) }}">
            @csrf
            @method('PATCH')

            @if ($errors->hasAny(['kode', 'nama', 'sks', 'semester']))
                <p class="form-error" role="alert">Periksa kolom yang ditandai sebelum menyimpan.</p>
            @endif

            @include('lms.admin.mata-kuliah.fields', ['course' => $course])

            <div class="flex flex-wrap justify-end gap-2">
                <a class="button button--soft" href="{{ route('admin.mata-kuliah.index') }}">Kembali ke daftar</a>
                <button class="button button--dark" type="submit">Simpan perubahan</button>
            </div>
        </form>
    </section>

    <section class="admin-panel max-w-2xl" aria-labelledby="course-status-heading">
        <div class="admin-section-heading">
            <div>
                <h2 id="course-status-heading">Status mata kuliah</h2>
                <p><span @class(['badge', 'badge--green' => $course->is_active, 'badge--amber' => ! $course->is_active])>
                    {{ $course->is_active ? 'Aktif' : 'Nonaktif' }}
                </span></p>
                @error('is_active')
                    <p class="form-error" role="alert">{{ $message }}</p>
                @enderror
            </div>
            <form method="POST" action="{{ route('admin.mata-kuliah.status.update', $course) }}">
                @csrf
                @method('PATCH')
                <input type="hidden" name="is_active" value="{{ $course->is_active ? '0' : '1' }}">
                <button class="button button--soft" type="submit">{{ $course->is_active ? 'Nonaktifkan' : 'Aktifkan' }}</button>
            </form>
        </div>
    </section>
@endsection
