@extends('lms.layouts.app', [
    'role' => 'praktikan',
    'page' => 'materi',
    'title' => 'Materi pembelajaran',
    'subtitle' => 'Unduh materi dari kelas yang kamu ikuti.',
    'showClassContext' => false,
])

{{-- [FITUR: MATERI] Tautan unduh mengarah ke pemeriksaan akses di MateriController::download. --}}
@section('content')
    <section class="panel" aria-labelledby="material-list-heading">
        <div class="section-heading"><h2 id="material-list-heading">Daftar materi</h2><x-local-filter /></div>
        <ul class="divide-y divide-slate-200">
            @forelse ($materials as $material)
                <li id="materi-{{ $material->id }}" data-entry class="flex flex-wrap items-center justify-between gap-3 py-3">
                    <div class="min-w-0">
                        <strong class="block text-sm">{{ $material->judul }}</strong>
                        <x-file-info :material="$material" />
                        <p class="text-sm text-slate-600">{{ $material->kelasPraktikum->mataKuliah->nama }} · {{ $material->kelasPraktikum->kode }} · {{ $material->kelasPraktikum->semester }} {{ $material->kelasPraktikum->tahun_ajaran }}</p>
                        @if ($material->deskripsi)
                            <p class="mt-1 text-sm whitespace-pre-wrap wrap-anywhere">{{ $material->deskripsi }}</p>
                        @endif
                    </div>
                    <a class="button button--soft" href="{{ route('praktikan.materi.download', $material) }}" aria-label="Unduh PDF {{ $material->judul }}">Unduh PDF</a>
                </li>
            @empty
                <li class="text-sm text-slate-600">Belum ada materi terbit dari kelas yang kamu ikuti.</li>
            @endforelse
        </ul>
        @if ($materials->hasPages())
            <div class="mt-4">{{ $materials->links() }}</div>
        @endif
    </section>
@endsection
