@extends('lms.layouts.app', ['role' => 'asprak', 'page' => 'kuis', 'title' => 'Kelola kuis', 'subtitle' => 'Susun soal, atur jadwal, lalu terbitkan untuk kelas yang kamu pegang.', 'showClassContext' => false])

@section('actions')
    <a class="button button--dark" href="{{ route('asprak.kuis.create') }}">Buat kuis</a>
@endsection

@section('content')
@if (session('status'))<p class="flash-note" role="status">{{ session('status') }}</p>@endif
<section class="panel quiz-catalog" aria-labelledby="quiz-manage-title">
    <div class="quiz-catalog-head"><div><h2 id="quiz-manage-title">Kuis kelas</h2><p>Draft bisa diedit sebelum terbit. Kuis yang sudah terbit terkunci agar nilai tetap konsisten.</p></div><x-local-filter /></div>
    <div class="quiz-catalog-list">
        @forelse ($quizzes as $quiz)
            <article class="quiz-catalog-item" id="quiz-{{ $quiz->id }}" data-entry>
                <div class="quiz-catalog-main">
                    <div class="quiz-catalog-state"><span @class(['quiz-status', 'quiz-status--open' => $quiz->published_at, 'quiz-status--draft' => ! $quiz->published_at])>{{ $quiz->published_at ? 'Terbit' : 'Draft' }}</span><span>{{ $quiz->kelasPraktikum->mataKuliah->nama }} &middot; {{ $quiz->kelasPraktikum->kode }}</span></div>
                    <h3>{{ $quiz->judul }}</h3>
                    @if ($quiz->deskripsi)<p class="quiz-catalog-description">{{ $quiz->deskripsi }}</p>@endif
                    <dl class="quiz-facts"><div><dt>Jadwal</dt><dd>{{ $quiz->mulai_at->timezone('Asia/Jakarta')->format('d M Y, H:i') }} &ndash; {{ $quiz->selesai_at->timezone('Asia/Jakarta')->format('d M Y, H:i') }} WIB</dd></div><div><dt>Durasi</dt><dd>{{ $quiz->durasi_menit }} menit</dd></div><div><dt>Soal</dt><dd>{{ $quiz->soal_count }}</dd></div></dl>
                </div>
                <div class="quiz-catalog-action">
                    @if (! $quiz->published_at)<a class="button button--soft" href="{{ route('asprak.kuis.edit', $quiz) }}">Lanjut edit</a>
                    @else<span class="quiz-action-note">Soal terkunci setelah terbit</span>@endif
                </div>
            </article>
        @empty
            <div class="quiz-empty"><h3>Belum ada kuis kelas</h3><p>Mulai dengan membuat kuis dan menambahkan soal pilihan ganda.</p><a class="button button--dark" href="{{ route('asprak.kuis.create') }}">Buat kuis</a></div>
        @endforelse
    </div>
    @if ($quizzes->hasPages())<div class="quiz-pagination">{{ $quizzes->links() }}</div>@endif
</section>
@endsection
