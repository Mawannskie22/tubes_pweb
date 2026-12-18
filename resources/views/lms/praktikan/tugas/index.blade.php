@extends('lms.layouts.app', [
    'role' => 'praktikan',
    'page' => 'tugas',
    'title' => 'Tugas',
    'subtitle' => 'Lihat instruksi dan tenggat tugas dari kelas yang kamu ikuti.',
    'showClassContext' => false,
])

@section('content')
    <section class="panel" aria-labelledby="task-list-heading">
        <div class="section-heading"><h2 id="task-list-heading">Daftar tugas</h2><x-local-filter /></div>
        <ul class="divide-y divide-slate-200">
            @forelse ($tasks as $task)
                <li id="task-{{ $task->id }}" data-entry class="flex flex-wrap items-center justify-between gap-3 py-3">
                    <div class="min-w-0">
                        <strong class="block text-sm">{{ $task->jenis }} · {{ $task->judul }}</strong>
                        <p class="text-sm text-slate-600">{{ $task->kelasPraktikum->mataKuliah->nama }} · {{ $task->kelasPraktikum->kode }} · {{ $task->kelasPraktikum->semester }} {{ $task->kelasPraktikum->tahun_ajaran }}</p>
                        <p class="text-xs text-slate-600">Tenggat {{ $task->tenggat_at->timezone(\App\Models\TugasPraktikum::DEADLINE_TIMEZONE)->format('d/m/Y H:i') }} WIB</p>
                    </div>
                    <a class="button button--soft" href="{{ route('praktikan.tugas.show', $task) }}" aria-label="Lihat tugas {{ $task->judul }}">Lihat tugas</a>
                </li>
            @empty
                <li class="text-sm text-slate-600">Belum ada tugas terbit dari kelas yang kamu ikuti.</li>
            @endforelse
        </ul>
        @if ($tasks->hasPages())
            <div class="mt-4">{{ $tasks->links() }}</div>
        @endif
    </section>
@endsection
