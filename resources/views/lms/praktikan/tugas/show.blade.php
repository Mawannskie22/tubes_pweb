@extends('lms.layouts.app', [
    'role' => 'praktikan', 'page' => 'tugas', 'title' => $task->jenis.' · '.$task->judul,
    'subtitle' => $task->kelasPraktikum->mataKuliah->nama.' · '.$task->kelasPraktikum->kode,
    'showClassContext' => false,
])

@section('content')
    <section class="panel max-w-3xl">
        <div class="section-heading"><h2>Instruksi tugas</h2></div>
        <p class="text-sm">Tenggat: {{ $task->tenggat_at->timezone(\App\Models\TugasPraktikum::DEADLINE_TIMEZONE)->format('d/m/Y H:i') }} WIB</p>
        <p class="mt-4 whitespace-pre-wrap text-sm">{{ $task->deskripsi }}</p>
        @if ($task->tipe_pengumpulan === 'kode')
            <div class="mt-5 rounded-xl border border-slate-200 p-4">
                <h3 class="font-semibold">Contoh test case</h3>
                <p class="text-sm text-slate-600">Baca standard input, cetak ke standard output. Penilaian juga memakai test case tersembunyi.</p>
                @forelse ($task->testCases as $case)
                    <div class="mt-3 grid gap-3 text-sm sm:grid-cols-2">
                        <div><strong>Input</strong><pre class="mt-1 overflow-auto rounded-lg bg-slate-100 p-3">{{ $case->stdin === '' ? '(kosong)' : $case->stdin }}</pre></div>
                        <div><strong>Output</strong><pre class="mt-1 overflow-auto rounded-lg bg-slate-100 p-3">{{ $case->expected_output }}</pre></div>
                    </div>
                @empty
                    <p class="mt-2 text-sm">Tidak ada contoh yang dipublikasikan.</p>
                @endforelse
            </div>
        @endif
        <a class="button button--soft mt-4" href="{{ route('praktikan.tugas.index') }}">Kembali ke tugas</a>
    </section>

    <section class="panel mt-5 max-w-3xl">
        <div class="section-heading"><div><h2>Pengumpulan</h2><p>Maksimal 3 percobaan. {{ $task->tipe_pengumpulan === 'kode' ? 'Kode diperiksa otomatis.' : 'Nilai muncul setelah diperiksa.' }}</p></div></div>
        @if ($errors->any())<p class="form-error" role="alert">{{ $errors->first() }}</p>@endif
        @if ($task->submissions->isNotEmpty())
            <ul class="divide-y divide-slate-200 text-sm">
                @foreach ($task->submissions as $submission)
                    <li class="py-3">
                        <strong>Percobaan {{ $submission->attempt_number }}</strong> · {{ $submission->created_at->timezone('Asia/Jakarta')->format('d/m/Y H:i') }} WIB
                        · @if ($submission->nilai !== null) Nilai {{ $submission->nilai }} @elseif ($submission->judge_status === 'error') Penilaian gagal @elseif ($submission->judge_status === 'running') Sedang dinilai @elseif ($submission->judge_status === 'queued') Menunggu antrean @else Menunggu penilaian @endif
                        @if (in_array($submission->judge_status, ['queued', 'running'], true))<span data-judge-status-url="{{ route('praktikan.submission.status', $submission) }}"></span>@endif
                        @if ($submission->repository_url)<a class="text-link" href="{{ $submission->repository_url }}" target="_blank" rel="noopener noreferrer">Lihat repository</a>@endif
                        @if ($submission->file_path)<a class="text-link" href="{{ route('praktikan.submission.download', $submission) }}">Unduh berkas</a>@endif
                        @if ($submission->source_code)<details class="mt-2"><summary class="cursor-pointer font-semibold">Lihat kode ({{ strtoupper($submission->language) }})</summary><pre class="mt-2 max-h-80 overflow-auto rounded-lg bg-slate-100 p-3"><code>{{ $submission->source_code }}</code></pre></details>@endif
                        @if ($submission->judge_error)<p class="mt-1 text-red-800">{{ $submission->judge_error }}</p>@endif
                        @if ($submission->feedback)<p class="mt-1">{{ $submission->feedback }}</p>@endif
                        @if ($submission->judge_results)
                            <ul class="mt-2 grid gap-1">
                                @foreach ($submission->judge_results as $result)
                                    <li>Test case {{ $result['urutan'] }} {{ $result['is_sample'] ? '(contoh)' : '(tersembunyi)' }}: {{ ['passed' => 'Lulus', 'wrong_answer' => 'Jawaban salah', 'execution_error' => 'Kesalahan eksekusi'][$result['status']] ?? $result['status'] }}
                                        @if ($result['is_sample'] && $result['error'])<pre class="mt-1 overflow-auto rounded-lg bg-slate-100 p-2">{{ $result['error'] }}</pre>@endif
                                    </li>
                                @endforeach
                            </ul>
                        @endif
                    </li>
                @endforeach
            </ul>
        @endif
        @if ($task->tipe_pengumpulan === 'kode' && $task->programmingLanguage() === null)
            <p class="mt-4 text-sm text-red-800">Bahasa pemrograman belum tersedia untuk mata kuliah ini.</p>
        @elseif (now()->lessThanOrEqualTo($task->tenggat_at) && $task->submissions->count() < 3)
            <form class="mt-4 grid gap-3" method="POST" action="{{ route('praktikan.submission.store', $task) }}" enctype="multipart/form-data">
                @csrf
                @if ($task->tipe_pengumpulan === 'repository')
                    <label class="text-sm font-semibold" for="repository-url">Tautan repository</label>
                    <input class="input" id="repository-url" type="url" name="repository_url" value="{{ old('repository_url') }}" required maxlength="2048" placeholder="https://github.com/...">
                @elseif ($task->tipe_pengumpulan === 'berkas')
                    <label class="text-sm font-semibold" for="submission-file">Berkas PDF atau ZIP, maksimal 2 MB</label>
                    <input class="input" id="submission-file" type="file" name="berkas" accept=".pdf,.zip" required>
                @else
                    <p class="text-sm font-semibold">Bahasa pemrograman: {{ config('judge0.language_labels.'.$task->programmingLanguage()) }}</p>
                    <input type="hidden" name="language" value="{{ $task->programmingLanguage() }}">
                    <label class="text-sm font-semibold" for="source-code">Kode program</label>
                    <textarea class="input font-mono text-sm" id="source-code" name="source_code" rows="16" maxlength="32000" spellcheck="false" placeholder="{{ $task->programmingLanguage() === 'go' ? 'package main' : '#include <iostream>' }}" required>{{ old('source_code') }}</textarea>
                @endif
                <button class="button button--dark justify-self-start" type="submit">Kirim percobaan {{ $task->submissions->count() + 1 }}</button>
            </form>
        @else
            <p class="mt-4 text-sm text-slate-600">Pengumpulan ditutup karena tenggat lewat atau batas percobaan tercapai.</p>
        @endif
    </section>
    @if ($task->tipe_pengumpulan === 'kode')
        @push('scripts')
            <script>
                const pendingSubmissions = document.querySelectorAll('[data-judge-status-url]');
                if (pendingSubmissions.length) {
                    setInterval(async () => {
                        try {
                            const states = await Promise.all(Array.from(pendingSubmissions, element => fetch(element.dataset.judgeStatusUrl, { headers: { Accept: 'application/json' }, cache: 'no-store' }).then(response => response.json())));
                            if (states.some(state => !['queued', 'running'].includes(state.status))) window.location.reload();
                        } catch (_) {}
                    }, 3000);
                }
            </script>
        @endpush
    @endif
@endsection
