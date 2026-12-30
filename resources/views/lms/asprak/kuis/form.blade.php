@extends('lms.layouts.app', ['role' => 'asprak', 'page' => 'kuis', 'title' => $quiz ? 'Edit kuis' : 'Buat kuis', 'subtitle' => 'Siapkan informasi kuis dan soal pilihan ganda untuk kelas.', 'showClassContext' => false])

{{-- [FITUR: KUIS] Asprak mengatur jadwal, durasi, jumlah percobaan dan daftar soal. --}}
@section('content')
@php
    $questions = old('soal', $quiz?->soal->map(fn ($item) => ['pertanyaan' => $item->pertanyaan, 'opsi' => $item->opsi, 'kunci' => $item->kunci, 'poin' => $item->poin])->all() ?? [['pertanyaan' => '', 'opsi' => ['A' => '', 'B' => '', 'C' => '', 'D' => ''], 'kunci' => 'A', 'poin' => 10]]);
@endphp
<div class="quiz-editor">
    @if ($errors->any())<div class="form-error" role="alert"><strong>Periksa isian kuis.</strong><ul>@foreach ($errors->all() as $message)<li>{{ $message }}</li>@endforeach</ul></div>@endif
    <form method="POST" action="{{ $quiz ? route('asprak.kuis.update', $quiz) : route('asprak.kuis.store') }}" class="quiz-editor-form">
        @csrf @if ($quiz) @method('PATCH') @endif
        <section class="quiz-editor-section" aria-labelledby="quiz-settings-title">
            <div class="quiz-editor-heading"><div><h2 id="quiz-settings-title">Informasi kuis</h2><p>Atur kelas, jadwal, dan kesempatan sebelum kuis diterbitkan.</p></div></div>
            <div class="quiz-editor-fields">
                @include('lms.asprak.partials.class-fields', ['record' => $quiz, 'classes' => $classes])
                <div><label class="field-label" for="quiz-title">Judul kuis</label><input class="input" id="quiz-title" name="judul" value="{{ old('judul', $quiz?->judul) }}" maxlength="150" required></div>
                <div><label class="field-label" for="quiz-description">Deskripsi (opsional)</label><textarea class="input" id="quiz-description" name="deskripsi" rows="3" maxlength="5000" placeholder="Tulis materi atau instruksi singkat untuk praktikan.">{{ old('deskripsi', $quiz?->deskripsi) }}</textarea></div>
                <div class="quiz-editor-field-grid">
                    <div><label class="field-label" for="quiz-start">Mulai (WIB)</label><input class="input" id="quiz-start" type="datetime-local" name="mulai" value="{{ old('mulai', $quiz?->mulai_at?->timezone('Asia/Jakarta')->format('Y-m-d\TH:i')) }}" required></div>
                    <div><label class="field-label" for="quiz-end">Selesai (WIB)</label><input class="input" id="quiz-end" type="datetime-local" name="selesai" value="{{ old('selesai', $quiz?->selesai_at?->timezone('Asia/Jakarta')->format('Y-m-d\TH:i')) }}" required></div>
                    <div><label class="field-label" for="quiz-duration">Durasi per percobaan (menit)</label><input class="input" id="quiz-duration" type="number" min="1" max="180" name="durasi_menit" value="{{ old('durasi_menit', $quiz?->durasi_menit ?? 30) }}" required></div>
                    <div><label class="field-label" for="quiz-attempts">Maksimal percobaan</label><input class="input" id="quiz-attempts" type="number" min="1" max="3" name="max_attempts" value="{{ old('max_attempts', $quiz?->max_attempts ?? 3) }}" required></div>
                </div>
            </div>
        </section>
        <section class="quiz-editor-section" aria-labelledby="quiz-questions-title">
            <div class="quiz-editor-heading"><div><h2 id="quiz-questions-title">Bank soal</h2><p>Tulis pertanyaan, empat pilihan jawaban, kunci, dan poinnya.</p></div><div class="quiz-editor-count"><output id="quiz-count" aria-live="polite"></output><output id="quiz-points" aria-live="polite"></output></div></div>
            <div id="quiz-questions" class="quiz-editor-questions">
                @foreach ($questions as $index => $question)
                    @include('lms.asprak.kuis.question', ['index' => $index, 'question' => $question])
                @endforeach
            </div>
            <button class="button button--soft quiz-add-question" type="button" id="add-question">Tambah soal</button>
        </section>
        <div class="quiz-editor-actions"><a class="button button--soft" href="{{ route('asprak.kuis.index') }}">Batal</a><button class="button button--dark" type="submit">Simpan kuis</button></div>
    </form>
</div>
<template id="question-template">@include('lms.asprak.kuis.question', ['index' => '__INDEX__', 'question' => ['pertanyaan' => '']])</template>
@endsection
