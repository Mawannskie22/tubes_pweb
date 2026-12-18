@extends('lms.layouts.app', [
    'role' => 'asprak',
    'page' => 'materi',
    'title' => 'Kelola materi',
    'subtitle' => 'Unggah dan terbitkan materi untuk kelas yang kamu pegang.',
    'showClassContext' => false,
])

@section('actions')
    <a class="button button--dark" href="{{ route('asprak.materi.create') }}">Tambah materi</a>
@endsection

@section('content')
    @if (session('status'))
        <p class="flash-note" role="status">{{ session('status') }}</p>
    @endif
    <section class="panel" aria-labelledby="material-list-heading">
        <div class="section-heading">
            <h2 id="material-list-heading">Daftar materi</h2><x-local-filter />

        </div>
        <ul class="divide-y divide-slate-200">
            @forelse ($materials as $material)
                <li id="materi-{{ $material->id }}" data-entry class="flex flex-wrap items-center justify-between gap-3 py-3">
                    <div class="min-w-0">
                        <strong class="block text-sm">{{ $material->judul }}</strong>
                        <x-file-info :material="$material" />
                        <p class="text-sm text-slate-600">{{ $material->kelasPraktikum->mataKuliah->nama }} · {{ $material->kelasPraktikum->kode }} · {{ $material->kelasPraktikum->semester }} {{ $material->kelasPraktikum->tahun_ajaran }}</p>
                    </div>
                    <div class="flex items-center gap-3">
                        <span @class(['badge', 'badge--green' => $material->published_at, 'badge--amber' => ! $material->published_at])>{{ $material->published_at ? 'Terbit' : 'Draft' }}</span>
                        <a class="button text-link" href="{{ route('asprak.materi.edit', $material) }}" aria-label="Edit materi {{ $material->judul }}">Edit</a>
                    </div>
                </li>
            @empty
                <li class="text-sm text-slate-600">Belum ada materi. Pilih Tambah materi untuk mengunggah PDF kelas.</li>
            @endforelse
        </ul>
        @if ($materials->hasPages())
            <div class="mt-4">{{ $materials->links() }}</div>
        @endif
    </section>
@endsection
