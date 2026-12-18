@extends('lms.layouts.app', ['role' => 'asprak', 'page' => 'antrean', 'title' => 'Review submission', 'subtitle' => $submission->tugas->judul.' · '.$submission->praktikan->name, 'showClassContext' => false])

@section('content')
<section class="panel max-w-3xl"><div class="section-heading"><h2>Jawaban praktikan</h2></div>
    <p class="text-sm">{{ $submission->tugas->jenis }} · {{ $submission->tugas->judul }} · Percobaan {{ $submission->attempt_number }}</p>
    <p class="mt-2 whitespace-pre-wrap text-sm">{{ $submission->tugas->deskripsi }}</p>
    @if ($submission->repository_url)<a class="text-link" href="{{ $submission->repository_url }}" target="_blank" rel="noopener noreferrer">Buka repository</a>@endif
    @if ($submission->file_path)<a class="text-link" href="{{ route('asprak.antrean.download', $submission) }}">Unduh berkas</a>@endif
    @if ($submission->source_code)
        <div class="mt-4"><strong class="text-sm">Kode {{ strtoupper($submission->language) }}</strong><pre class="mt-2 max-h-96 overflow-auto rounded-lg bg-slate-100 p-4 text-sm"><code>{{ $submission->source_code }}</code></pre></div>
        <p class="mt-3 text-sm">Status otomatis: {{ ['queued' => 'Menunggu antrean', 'running' => 'Sedang dinilai', 'completed' => 'Selesai', 'error' => 'Gagal diproses'][$submission->judge_status] ?? 'Belum diproses' }}</p>
        @if ($submission->judge_error)<p class="mt-1 text-sm text-red-800">{{ $submission->judge_error }}</p>@endif
        @if ($submission->judge_results)
            <ul class="mt-3 grid gap-1 text-sm">
                @foreach ($submission->judge_results as $result)
                    <li>Test case {{ $result['urutan'] }}: {{ ['passed' => 'Lulus', 'wrong_answer' => 'Jawaban salah', 'execution_error' => 'Kesalahan eksekusi'][$result['status']] ?? $result['status'] }}</li>
                @endforeach
            </ul>
        @endif
        @if ($submission->judge_status === 'error')
            <form class="mt-4" method="POST" action="{{ route('asprak.antrean.retry', $submission) }}">@csrf<button class="button button--soft" type="submit">Ulangi penilaian otomatis</button></form>
        @endif
    @endif
    @if ($errors->any())<p class="form-error" role="alert">{{ $errors->first() }}</p>@endif
    <form class="mt-5 grid gap-4" method="POST" action="{{ route('asprak.antrean.update', $submission) }}">@csrf @method('PATCH')
        <div><label class="field-label" for="grade">Nilai 0–100</label><input class="input" id="grade" type="number" min="0" max="100" name="nilai" value="{{ old('nilai', $submission->nilai) }}" required></div>
        <div><label class="field-label" for="feedback">Umpan balik</label><textarea class="input" id="feedback" name="feedback" rows="5" maxlength="5000" required>{{ old('feedback', $submission->feedback) }}</textarea></div>
        <div class="flex gap-2"><a class="button button--soft" href="{{ route('asprak.antrean.index') }}">Kembali</a><button class="button button--dark" type="submit">Simpan penilaian</button></div>
    </form>
</section>
@endsection
