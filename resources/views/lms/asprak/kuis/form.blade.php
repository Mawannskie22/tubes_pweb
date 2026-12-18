@extends('lms.layouts.app', ['role' => 'asprak', 'page' => 'kuis', 'title' => $quiz ? 'Edit kuis' : 'Buat kuis', 'subtitle' => 'Soal pilihan ganda dinilai otomatis setelah dikirim.', 'showClassContext' => false])

@section('content')
@php
    $questions = old('soal', $quiz?->soal->map(fn ($item) => ['pertanyaan' => $item->pertanyaan, 'opsi' => $item->opsi, 'kunci' => $item->kunci, 'poin' => $item->poin])->all() ?? [['pertanyaan' => '', 'opsi' => ['A' => '', 'B' => '', 'C' => '', 'D' => ''], 'kunci' => 'A', 'poin' => 10]]);
@endphp
<section class="panel max-w-4xl"><div class="section-heading"><h2>Pengaturan kuis</h2></div>
    @if ($errors->any())<div class="form-error" role="alert"><strong>Periksa isian kuis.</strong><ul>@foreach ($errors->all() as $message)<li>{{ $message }}</li>@endforeach</ul></div>@endif
    <form class="grid gap-5" method="POST" action="{{ $quiz ? route('asprak.kuis.update', $quiz) : route('asprak.kuis.store') }}">@csrf @if ($quiz) @method('PATCH') @endif
        @include('lms.asprak.partials.class-fields', ['record' => $quiz, 'classes' => $classes])
        <div><label class="field-label" for="quiz-title">Judul</label><input class="input" id="quiz-title" name="judul" value="{{ old('judul', $quiz?->judul) }}" maxlength="150" required></div>
        <div><label class="field-label" for="quiz-description">Deskripsi (opsional)</label><textarea class="input" id="quiz-description" name="deskripsi" rows="3" maxlength="5000">{{ old('deskripsi', $quiz?->deskripsi) }}</textarea></div>
        <div class="grid gap-4 sm:grid-cols-2">
            <div><label class="field-label" for="quiz-start">Mulai (WIB)</label><input class="input" id="quiz-start" type="datetime-local" name="mulai" value="{{ old('mulai', $quiz?->mulai_at?->timezone('Asia/Jakarta')->format('Y-m-d\TH:i')) }}" required></div>
            <div><label class="field-label" for="quiz-end">Selesai (WIB)</label><input class="input" id="quiz-end" type="datetime-local" name="selesai" value="{{ old('selesai', $quiz?->selesai_at?->timezone('Asia/Jakarta')->format('Y-m-d\TH:i')) }}" required></div>
            <div><label class="field-label" for="quiz-duration">Durasi per percobaan (menit)</label><input class="input" id="quiz-duration" type="number" min="1" max="180" name="durasi_menit" value="{{ old('durasi_menit', $quiz?->durasi_menit ?? 30) }}" required></div>
            <div><label class="field-label" for="quiz-attempts">Maksimal percobaan</label><input class="input" id="quiz-attempts" type="number" min="1" max="3" name="max_attempts" value="{{ old('max_attempts', $quiz?->max_attempts ?? 3) }}" required></div>
        </div>
        <div class="grid gap-4" id="quiz-questions">
            @foreach ($questions as $index => $question)
            @include('lms.asprak.kuis.question', ['index' => $index, 'question' => $question])
            @endforeach
        </div>
        <div class="flex flex-wrap gap-2"><button class="button button--soft" type="button" id="add-question">Tambah soal</button><a class="button button--soft" href="{{ route('asprak.kuis.index') }}">Kembali</a><button class="button button--dark" type="submit">Simpan kuis</button></div>
    </form>
</section>
<template id="question-template"><div class="rounded-xl border border-slate-200 p-4"><h3 class="mb-3 font-semibold">Soal baru</h3><div class="grid gap-3"><label>Pertanyaan<textarea class="input" name="soal[__INDEX__][pertanyaan]" rows="2" required maxlength="2000"></textarea></label><div class="grid gap-2 sm:grid-cols-2">@foreach (['A','B','C','D'] as $letter)<label>Opsi {{ $letter }}<input class="input" name="soal[__INDEX__][opsi][{{ $letter }}]" required maxlength="1000"></label>@endforeach</div><label>Jawaban benar<select class="input" name="soal[__INDEX__][kunci]">@foreach (['A','B','C','D'] as $letter)<option value="{{ $letter }}">{{ $letter }}</option>@endforeach</select></label><label>Poin<input class="input" type="number" name="soal[__INDEX__][poin]" min="1" max="100" value="10" required></label></div></div></template>
@push('scripts')<script>document.getElementById('add-question')?.addEventListener('click', () => { const list = document.getElementById('quiz-questions'); if (list.children.length >= 20) return; const index = Math.max(-1, ...Array.from(list.querySelectorAll('[name^="soal["]')).map(element => Number(element.name.match(/^soal\[(\d+)\]/)?.[1] ?? -1))) + 1; list.insertAdjacentHTML('beforeend', document.getElementById('question-template').innerHTML.replaceAll('__INDEX__', String(index))); });</script>@endpush
@endsection
