@extends('lms.layouts.app', [
    'role' => 'praktikan',
    'page' => 'enrollment',
    'title' => 'Pendaftaran kelas',
    'subtitle' => 'Ajukan permintaan masuk dan lihat status pendaftaranmu.',
])

{{-- [FITUR: ENROLLMENT] Ajukan pendaftaran kelas dan lihat status permintaan. --}}
@section('content')
    @if (session('status'))
        <p class="flash-note" role="status">{{ session('status') }}</p>
    @endif
    @if ($errors->any())
        <p class="form-error" role="alert">{{ $errors->first() }}</p>
    @endif

    <section class="panel" aria-labelledby="available-classes-heading">
        <div class="section-heading">
            <div><h2 id="available-classes-heading">Kelas yang bisa diajukan</h2></div>
        </div>
        <ul class="divide-y divide-slate-200">
            @forelse ($classes as $kelas)
                <li class="flex flex-wrap items-center justify-between gap-3 py-3">
                    <div>
                        <strong class="block text-sm">{{ $kelas->mataKuliah->nama }} · {{ $kelas->kode }}</strong>
                        <span class="text-sm text-slate-600">{{ $kelas->semester }} {{ $kelas->tahun_ajaran }}</span>
                    </div>
                    <form method="POST" action="{{ route('praktikan.enrollment.store') }}">
                        @csrf
                        <input type="hidden" name="kelas_praktikum_id" value="{{ $kelas->id }}">
                        <button class="button button--dark" type="submit" aria-label="Ajukan masuk kelas {{ $kelas->mataKuliah->nama }} {{ $kelas->kode }}">Ajukan masuk</button>
                    </form>
                </li>
            @empty
                <li class="text-sm text-slate-600">Belum ada kelas yang bisa diajukan di halaman ini.</li>
            @endforelse
        </ul>
        @if ($classes->hasPages())
            <div class="mt-4">{{ $classes->links() }}</div>
        @endif
    </section>

    <section class="panel" aria-labelledby="my-enrollments-heading">
        <div class="section-heading">
            <div><h2 id="my-enrollments-heading">Status pendaftaran</h2></div>
        </div>
        <ul class="divide-y divide-slate-200">
            @forelse ($enrollments as $enrollment)
                <li class="flex flex-wrap items-center justify-between gap-3 py-3">
                    <div>
                        <strong class="block text-sm">{{ $enrollment->kelasPraktikum->mataKuliah->nama }} · {{ $enrollment->kelasPraktikum->kode }}</strong>
                        <span class="text-sm text-slate-600">{{ $enrollment->kelasPraktikum->semester }} {{ $enrollment->kelasPraktikum->tahun_ajaran }}</span>
                    </div>
                    @include('lms.partials.enrollment-status', ['status' => $enrollment->status])
                </li>
            @empty
                <li class="text-sm text-slate-600">Belum ada pendaftaran di halaman ini.</li>
            @endforelse
        </ul>
        @if ($enrollments->hasPages())
            <div class="mt-4">{{ $enrollments->links() }}</div>
        @endif
    </section>
@endsection
