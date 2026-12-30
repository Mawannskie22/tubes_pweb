@extends('lms.layouts.app', ['role' => 'praktikan', 'page' => 'kuis', 'title' => 'Hasil kuis', 'subtitle' => $quiz->judul.' · '.$quiz->kelasPraktikum->mataKuliah->nama, 'showClassContext' => false])

{{-- [FITUR: NILAI KUIS] Hasil per percobaan berasal dari CompleteQuizAttempt. --}}
@section('content')
@php
    $bestScore = $quiz->attempts->max('nilai');
    $activeAttempt = $quiz->attempts->first(fn ($item) => $item->submitted_at === null && now()->lessThan($item->expires_at));
    $canStart = now()->greaterThanOrEqualTo($quiz->mulai_at) && now()->lessThan($quiz->selesai_at) && $quiz->attempts->count() < $quiz->max_attempts;
@endphp
<div class="quiz-result-layout">
    @if (session('status'))<p class="flash-note" role="status">{{ session('status') }}</p>@endif
    <section class="quiz-result-summary" aria-labelledby="quiz-result-title">
        <div><span class="quiz-result-label">Hasil pembelajaran</span><h2 id="quiz-result-title">{{ $quiz->judul }}</h2><p>{{ $quiz->kelasPraktikum->mataKuliah->nama }} &middot; {{ $quiz->kelasPraktikum->kode }}</p></div>
        <div class="quiz-result-score"><span>Nilai tertinggi</span><strong>{{ $bestScore ?? '—' }} / 100</strong><small>Nilai tertinggi dipakai untuk rekap kelas.</small></div>
    </section>
    <section class="panel quiz-history" aria-labelledby="quiz-history-title">
        <div class="quiz-history-head"><div><h2 id="quiz-history-title">Riwayat percobaan</h2><p>{{ $quiz->attempts->count() }} dari {{ $quiz->max_attempts }} kesempatan terpakai</p></div><a class="quiz-secondary-link" href="{{ route('praktikan.kuis.index') }}">Kembali ke daftar kuis</a></div>
        <ol>
            @forelse ($quiz->attempts as $attempt)
                <li><div class="quiz-history-number">{{ $attempt->attempt_number }}</div><div class="quiz-history-detail"><strong>Percobaan {{ $attempt->attempt_number }}</strong><span>{{ $attempt->submitted_at ? 'Dikumpulkan '.$attempt->submitted_at->timezone('Asia/Jakarta')->format('d M Y, H:i').' WIB' : 'Sedang dikerjakan' }}</span></div><div class="quiz-history-result">@if ($attempt->submitted_at)<strong>Nilai {{ $attempt->nilai }}</strong>@else<span class="quiz-status quiz-status--active">Berlangsung</span>@endif</div></li>
            @empty
                <li class="quiz-history-empty">Belum ada percobaan untuk kuis ini.</li>
            @endforelse
        </ol>
        @if ($activeAttempt || $canStart)
            <div class="quiz-history-next"><div><strong>{{ $activeAttempt ? 'Lanjutkan pengerjaan' : 'Masih ada kesempatan' }}</strong><p>{{ $activeAttempt ? 'Percobaan yang sedang berjalan dapat dilanjutkan.' : 'Kamu bisa mencoba lagi selama jadwal kuis masih terbuka.' }}</p></div>
                @if ($activeAttempt)<a class="button button--dark" href="{{ route('praktikan.kuis.attempt.show', [$quiz, $activeAttempt]) }}">Lanjutkan kuis</a>
                @else<form method="POST" action="{{ route('praktikan.kuis.start', $quiz) }}">@csrf<button class="button button--dark" type="submit">Coba lagi</button></form>@endif
            </div>
        @endif
    </section>
</div>
@endsection
