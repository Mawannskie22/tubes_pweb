@extends('lms.layouts.app', ['role' => 'praktikan', 'page' => 'kuis', 'title' => $quiz->judul, 'subtitle' => 'Percobaan '.$attempt->attempt_number.' dari '.$quiz->max_attempts, 'showClassContext' => false])

@section('content')
<section class="panel max-w-3xl"><div class="section-heading"><div><h2>Soal kuis</h2><p>Jawaban dikirim sekali. Kosongkan soal yang belum bisa dijawab.</p></div><span class="badge badge--amber">Batas {{ $attempt->expires_at->timezone('Asia/Jakarta')->format('d/m/Y H:i:s') }} WIB</span></div>
    @if ($errors->any())<p class="form-error" role="alert">{{ $errors->first() }}</p>@endif
    <form method="POST" action="{{ route('praktikan.kuis.attempt.submit', [$quiz, $attempt]) }}" class="grid gap-5">@csrf
        @foreach ($quiz->soal as $question)
            <fieldset class="rounded-xl border border-slate-200 p-4"><legend class="px-1 font-semibold">Soal {{ $loop->iteration }} · {{ $question->poin }} poin</legend>
                <p class="mb-3 whitespace-pre-wrap text-sm">{{ $question->pertanyaan }}</p>
                <div class="grid gap-2">@foreach ($question->opsi as $letter => $option)<label class="flex items-start gap-2 text-sm"><input type="radio" name="answers[{{ $question->id }}]" value="{{ $letter }}" @checked(old('answers.'.$question->id) === $letter)><span><strong>{{ $letter }}.</strong> {{ $option }}</span></label>@endforeach</div>
            </fieldset>
        @endforeach
        <button class="button button--dark justify-self-start" type="submit">Kirim jawaban</button>
    </form>
</section>
@endsection
