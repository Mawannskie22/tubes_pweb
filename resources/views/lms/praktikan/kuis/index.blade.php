@extends('lms.layouts.app', ['role' => 'praktikan', 'page' => 'kuis', 'title' => 'Kuis', 'subtitle' => 'Kerjakan kuis dari kelas yang kamu ikuti dan pantau hasilnya.', 'showClassContext' => false])

@section('content')
<section class="panel quiz-catalog" aria-labelledby="quiz-list-title">
    <div class="quiz-catalog-head">
        <div><h2 id="quiz-list-title">Aktivitas kuis</h2><p>Pilih kuis untuk melihat jadwal, melanjutkan percobaan, atau memeriksa nilaimu.</p></div>
        <x-local-filter />
    </div>
    @if ($errors->any())<p class="form-error" role="alert">{{ $errors->first() }}</p>@endif
    <div class="quiz-catalog-list">
        @forelse ($quizzes as $quiz)
            @php
                $activeAttempt = $quiz->attempts->first(fn ($item) => $item->submitted_at === null && now()->lessThan($item->expires_at));
                $isOpen = now()->greaterThanOrEqualTo($quiz->mulai_at) && now()->lessThan($quiz->selesai_at);
                $canStart = $isOpen && $quiz->attempts->count() < $quiz->max_attempts;
                $bestScore = $quiz->attempts->max('nilai');
            @endphp
            <article class="quiz-catalog-item" id="quiz-{{ $quiz->id }}" data-entry>
                <div class="quiz-catalog-main">
                    <div class="quiz-catalog-state">
                        @if ($activeAttempt)<span class="quiz-status quiz-status--active">Sedang dikerjakan</span>
                        @elseif ($canStart)<span class="quiz-status quiz-status--open">Tersedia</span>
                        @elseif (now()->lessThan($quiz->mulai_at))<span class="quiz-status">Belum dibuka</span>
                        @elseif ($quiz->attempts->isNotEmpty())<span class="quiz-status quiz-status--done">Selesai</span>
                        @else<span class="quiz-status">Ditutup</span>@endif
                        <span>{{ $quiz->kelasPraktikum->mataKuliah->nama }} &middot; {{ $quiz->kelasPraktikum->kode }}</span>
                    </div>
                    <h3>{{ $quiz->judul }}</h3>
                    @if ($quiz->deskripsi)<p class="quiz-catalog-description">{{ $quiz->deskripsi }}</p>@endif
                    <dl class="quiz-facts">
                        <div><dt>Jadwal</dt><dd>{{ $quiz->mulai_at->timezone('Asia/Jakarta')->format('d M Y, H:i') }} &ndash; {{ $quiz->selesai_at->timezone('Asia/Jakarta')->format('d M Y, H:i') }} WIB</dd></div>
                        <div><dt>Durasi</dt><dd>{{ $quiz->durasi_menit }} menit</dd></div>
                        <div><dt>Percobaan</dt><dd>{{ $quiz->attempts->count() }} / {{ $quiz->max_attempts }}</dd></div>
                    </dl>
                </div>
                <div class="quiz-catalog-action">
                    @if ($bestScore !== null)<span class="quiz-best-score"><small>Nilai terbaik</small><strong>{{ $bestScore }} <span>/ 100</span></strong></span>@endif
                    @if ($activeAttempt)
                        <a class="button button--dark" href="{{ route('praktikan.kuis.attempt.show', [$quiz, $activeAttempt]) }}">Lanjutkan kuis</a>
                    @elseif ($canStart)
                        <form method="POST" action="{{ route('praktikan.kuis.start', $quiz) }}">@csrf<button class="button button--dark" type="submit">Mulai kuis</button></form>
                    @elseif ($quiz->attempts->isNotEmpty())
                        <a class="button button--soft" href="{{ route('praktikan.kuis.results', $quiz) }}">Lihat hasil</a>
                    @else
                        <span class="quiz-action-note">{{ now()->lessThan($quiz->mulai_at) ? 'Tunggu jadwal dibuka' : 'Tidak ada percobaan' }}</span>
                    @endif
                    @if ($quiz->attempts->isNotEmpty() && ($activeAttempt || $canStart))<a class="quiz-secondary-link" href="{{ route('praktikan.kuis.results', $quiz) }}">Riwayat nilai</a>@endif
                </div>
            </article>
        @empty
            <div class="quiz-empty"><h3>Belum ada kuis</h3><p>Kuis terbit dari kelas yang kamu ikuti akan tampil di sini.</p></div>
        @endforelse
    </div>
    @if ($quizzes->hasPages())<div class="quiz-pagination">{{ $quizzes->links() }}</div>@endif
</section>
@endsection
