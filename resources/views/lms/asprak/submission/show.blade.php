@extends('lms.layouts.app', ['role' => 'asprak', 'page' => 'antrean', 'title' => 'Tinjau pengumpulan', 'subtitle' => $submission->tugas->judul, 'showClassContext' => false])

{{-- [FITUR: NILAI MANUAL] Panel pemeriksaan menyandingkan jawaban dengan formulir nilai dan umpan balik. --}}
@section('content')
@php($pending = in_array($submission->judge_status, ['queued', 'running'], true))
<div class="split review-work" id="review" aria-live="polite" @if ($pending) data-waiting @endif>
<section class="panel"><div class="section-heading"><h2>Jawaban praktikan</h2></div>
    <details class="brief">
        <summary>Instruksi tugas</summary>
        <p class="mt-2 whitespace-pre-wrap text-sm">{{ $submission->tugas->deskripsi }}</p>
    </details>
    @if ($submission->repository_url)<a class="text-link" href="{{ $submission->repository_url }}" target="_blank" rel="noopener noreferrer">Buka repository</a>@endif
    @if ($submission->file_path)<a class="text-link" href="{{ route('asprak.antrean.download', $submission) }}">Unduh berkas</a>@endif
    @if ($submission->source_code)
        <x-code :submission="$submission" />
        <p class="mt-3 text-sm">Status otomatis: {{ ['queued' => 'Menunggu antrean', 'running' => 'Sedang dinilai', 'completed' => 'Selesai', 'error' => 'Gagal diproses'][$submission->judge_status] ?? 'Belum diproses' }}</p>
        @if ($submission->judge_error)<p class="mt-1 text-sm text-red-800">{{ $submission->judge_error }}</p>@endif
        @if ($submission->judge_results)
            <x-test-results :results="$submission->judge_results" />
        @endif
        @if ($submission->judge_status === 'error')
            <form class="mt-4" method="POST" action="{{ route('asprak.antrean.retry', $submission) }}">@csrf<button class="button button--soft" type="submit">Ulangi penilaian otomatis</button></form>
        @endif
    @endif
</section>
<section class="panel">
    <div class="section-heading"><h2>Penilaian</h2><x-grade :submission="$submission" /></div>
    <div class="identity">
        <strong>{{ $submission->praktikan->name }}</strong>
        <p>{{ $submission->praktikan->nim }} · {{ $submission->tugas->kelasPraktikum->kode }}</p>
        <p>Percobaan {{ $submission->attempt_number }} · {{ $submission->created_at->timezone('Asia/Jakarta')->format('d/m/Y H:i') }} WIB</p>
    </div>
    @if ($pending)
        <p role="status">Nilai dan hasil test case akan muncul di sini setelah pemeriksaan selesai.</p>
    @else
    @if ($errors->any())<p class="form-error" role="alert">{{ $errors->first() }}</p>@endif
    <form class="mt-5 grid gap-4" method="POST" action="{{ route('asprak.antrean.update', $submission) }}">@csrf @method('PATCH')
        <div><label class="field-label" for="grade">Nilai 0–100</label><input class="input" id="grade" type="number" min="0" max="100" name="nilai" value="{{ old('nilai', $submission->nilai) }}" required></div>
        <div><label class="field-label" for="feedback">Umpan balik</label><textarea class="input" id="feedback" name="feedback" rows="5" maxlength="5000" required>{{ old('feedback', $submission->feedback) }}</textarea></div>
        <div class="flex gap-2"><a class="button button--soft" href="{{ route('asprak.antrean.index') }}">Kembali</a><button class="button button--dark" type="submit">Simpan penilaian</button></div>
    </form>
    @endif
</section>
</div>
@endsection
