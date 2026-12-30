@extends('lms.layouts.app', ['role' => 'praktikan', 'page' => 'kuis', 'title' => $quiz->judul, 'subtitle' => $quiz->kelasPraktikum->mataKuliah->nama.' · '.$quiz->kelasPraktikum->kode, 'showClassContext' => false])

{{-- [FITUR: KUIS] Peta soal dan hitung mundur dibantu app.js. Semua jawaban dikirim bersama saat konfirmasi. --}}
@section('content')
<section class="quiz-attempt" aria-label="Pengerjaan kuis">
    @if ($errors->any())<p class="form-error" role="alert">{{ $errors->first() }}</p>@endif
    <form method="POST" action="{{ route('praktikan.kuis.attempt.submit', [$quiz, $attempt]) }}" class="quiz-workspace">
        @csrf
        <aside class="quiz-rail" aria-label="Informasi dan navigasi soal">
            <div class="quiz-rail-block"><span class="quiz-rail-label">Percobaan {{ $attempt->attempt_number }} dari {{ $quiz->max_attempts }}</span><h2>Kerjakan kuis</h2><p>Pilih satu jawaban untuk setiap soal. Jawaban dikirim sekaligus saat selesai.</p></div>
            <div class="quiz-rail-block quiz-deadline">
                <span class="quiz-rail-label">Batas pengumpulan</span>
                <strong><time datetime="{{ $attempt->expires_at->toIso8601String() }}" data-quiz-deadline>{{ $attempt->expires_at->timezone('Asia/Jakarta')->format('d M Y, H:i:s') }} WIB</time></strong>
                <output class="quiz-time-left" aria-live="off" data-quiz-countdown></output>
            </div>
            <div class="quiz-rail-block">
                <div class="quiz-progress"><output aria-live="polite"></output><progress max="{{ $quiz->soal->count() }}" value="0" aria-label="Soal terjawab"></progress></div>
                <nav class="question-map" aria-label="Lompat ke soal">
                    @foreach ($quiz->soal as $question)<a href="#question-{{ $question->id }}" aria-label="Soal {{ $loop->iteration }}, belum terjawab">{{ $loop->iteration }}</a>@endforeach
                </nav>
                <p class="quiz-map-help">Pilih nomor untuk menuju soal. Nomor yang terisi berubah warna.</p>
            </div>
            <button class="button button--dark quiz-submit" type="submit">Kirim jawaban</button>
            <p class="quiz-submit-note">Periksa lagi sebelum mengirim. Jawaban yang sudah dikirim tidak bisa diubah.</p>
        </aside>
        <div class="quiz-question-list">
            <div class="quiz-question-intro"><h2>Soal pilihan ganda</h2><p>{{ $quiz->soal->count() }} soal &middot; {{ $quiz->durasi_menit }} menit</p></div>
            @foreach ($quiz->soal as $question)
                <fieldset id="question-{{ $question->id }}" tabindex="-1" class="quiz-question">
                    <legend class="sr-only">Soal {{ $loop->iteration }}</legend>
                    <div class="quiz-question-meta">
                        <span class="quiz-question-index">Soal {{ $loop->iteration }}</span>
                        <span class="quiz-question-points">{{ $question->poin }} poin</span>
                    </div>
                    <p class="quiz-question-text">{{ $question->pertanyaan }}</p>
                    <div class="quiz-options">
                        @foreach ($question->opsi as $letter => $option)
                            <label class="quiz-option"><input type="radio" name="answers[{{ $question->id }}]" value="{{ $letter }}" @checked(old('answers.'.$question->id) === $letter)><span class="quiz-option-letter" aria-hidden="true">{{ $letter }}</span><span class="quiz-option-text">{{ $option }}</span></label>
                        @endforeach
                    </div>
                </fieldset>
            @endforeach
            <div class="quiz-bottom-action"><button class="button button--dark" type="submit">Kirim jawaban</button><span>Pastikan semua jawaban sudah diperiksa.</span></div>
        </div>
    </form>
    <dialog class="confirm quiz-confirm" aria-labelledby="confirm-title">
        <h2 id="confirm-title">Kirim jawaban kuis?</h2>
        <p><span data-summary></span> Jawaban yang sudah dikirim tidak dapat diubah.</p>
        <div class="quiz-confirm-actions"><button type="button" class="button button--soft" data-modal-close autofocus>Periksa lagi</button><button type="button" class="button button--dark" data-confirm>Kirim jawaban</button></div>
    </dialog>
</section>
@endsection
