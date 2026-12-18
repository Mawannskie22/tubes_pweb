@extends('lms.layouts.app', ['role' => 'praktikan', 'page' => 'kuis', 'title' => $quiz->judul, 'subtitle' => 'Percobaan '.$attempt->attempt_number.' dari '.$quiz->max_attempts, 'showClassContext' => false])

@section('content')
<section class="panel quiz-attempt">
    <div class="quiz-progress"><output aria-live="polite"></output><progress max="{{ $quiz->soal->count() }}" value="0" aria-label="Soal terjawab"></progress></div>
    <nav class="question-map" aria-label="Lompat ke soal">
        @foreach ($quiz->soal as $question)
            <a href="#question-{{ $question->id }}">{{ $loop->iteration }}</a>
        @endforeach
    </nav>
    <div class="section-heading"><div><h2>Soal kuis</h2><p>Jawaban dikirim sekali. Kosongkan soal yang belum bisa dijawab.</p></div><span class="badge badge--amber">Batas {{ $attempt->expires_at->timezone('Asia/Jakarta')->format('d/m/Y H:i:s') }} WIB</span></div>
    @if ($errors->any())<p class="form-error" role="alert">{{ $errors->first() }}</p>@endif
    <form method="POST" action="{{ route('praktikan.kuis.attempt.submit', [$quiz, $attempt]) }}" class="grid gap-5">@csrf
        @foreach ($quiz->soal as $question)
            <fieldset id="question-{{ $question->id }}" tabindex="-1" class="rounded-xl border border-slate-200 p-4"><legend class="px-1 font-semibold">Soal {{ $loop->iteration }} · {{ $question->poin }} poin</legend>
                <p class="mb-3 whitespace-pre-wrap text-sm">{{ $question->pertanyaan }}</p>
                <div class="grid gap-2">@foreach ($question->opsi as $letter => $option)<label class="flex items-start gap-2 text-sm"><input type="radio" name="answers[{{ $question->id }}]" value="{{ $letter }}" @checked(old('answers.'.$question->id) === $letter)><span><strong>{{ $letter }}.</strong> {{ $option }}</span></label>@endforeach</div>
            </fieldset>
        @endforeach
        <button class="button button--dark justify-self-start" type="submit">Kirim jawaban</button>
    </form>
    <dialog class="confirm" aria-labelledby="confirm-title">
        <h2 id="confirm-title">Kirim jawaban kuis?</h2>
        <p class="my-4"><span data-summary></span> Jawaban yang sudah dikirim tidak dapat diubah.</p>
        <div class="flex flex-wrap gap-2">
            <button type="button" class="button button--soft" data-modal-close autofocus>Periksa lagi</button>
            <button type="button" class="button button--dark" data-confirm>Kirim jawaban</button>
        </div>
    </dialog>
</section>
@endsection
