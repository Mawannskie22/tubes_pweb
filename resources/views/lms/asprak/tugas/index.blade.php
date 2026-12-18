@extends('lms.layouts.app', [
    'role' => 'asprak',
    'page' => 'tugas',
    'title' => 'Kelola tugas',
    'subtitle' => 'Susun dan terbitkan tugas untuk kelas yang kamu pegang.',
    'showClassContext' => false,
])

@section('actions')
    <a class="button button--dark" href="{{ route('asprak.tugas.create') }}">Buat tugas</a>
@endsection

@section('content')
    @if (session('status'))
        <p class="flash-note" role="status">{{ session('status') }}</p>
    @endif
    <section class="panel" aria-labelledby="task-list-heading">
        <div class="section-heading">
            <h2 id="task-list-heading">Daftar tugas</h2><x-local-filter />

        </div>
        <ul class="divide-y divide-slate-200">
            @forelse ($tasks as $task)
                <li id="task-{{ $task->id }}" data-entry class="flex flex-wrap items-center justify-between gap-3 py-3">
                    <div class="min-w-0">
                        <strong class="block text-sm">{{ $task->jenis }} · {{ $task->judul }}</strong>
                        <p class="text-sm text-slate-600">{{ $task->kelasPraktikum->mataKuliah->nama }} · {{ $task->kelasPraktikum->kode }} · {{ $task->kelasPraktikum->semester }} {{ $task->kelasPraktikum->tahun_ajaran }}</p>
                        <p class="text-xs text-slate-600">Tenggat {{ $task->tenggat_at->timezone(\App\Models\TugasPraktikum::DEADLINE_TIMEZONE)->format('d/m/Y H:i') }} WIB</p>
                    </div>
                    <div class="flex items-center gap-3">
                        <span @class(['badge', 'badge--green' => $task->published_at, 'badge--amber' => ! $task->published_at])>{{ $task->published_at ? 'Terbit' : 'Draft' }}</span>
                        @if ($task->tipe_pengumpulan === 'kode' && $task->published_at)
                            <span class="text-sm text-slate-600">Test case terkunci</span>
                        @else
                            <a class="button text-link" href="{{ route('asprak.tugas.edit', $task) }}" aria-label="Edit tugas {{ $task->judul }}">Edit</a>
                        @endif
                    </div>
                </li>
            @empty
                <li class="text-sm text-slate-600">Belum ada tugas. Pilih Buat tugas untuk menambahkan tugas kelas.</li>
            @endforelse
        </ul>
        @if ($tasks->hasPages())
            <div class="mt-4">{{ $tasks->links() }}</div>
        @endif
    </section>
@endsection
