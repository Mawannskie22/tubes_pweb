@extends('lms.layouts.app', ['role' => 'praktikan', 'page' => 'kuis', 'title' => 'Hasil kuis', 'subtitle' => $quiz->judul.' · '.$quiz->kelasPraktikum->mataKuliah->nama, 'showClassContext' => false])

@section('content')
<section class="panel max-w-3xl"><div class="section-heading"><div><h2>Riwayat percobaan</h2><p>Nilai tertinggi dipakai untuk rekap kelas.</p></div><strong>{{ $quiz->attempts->max('nilai') ?? '—' }} / 100</strong></div>
    <ul class="divide-y divide-slate-200">@forelse ($quiz->attempts as $attempt)<li class="py-3 text-sm">Percobaan {{ $attempt->attempt_number }} · {{ $attempt->submitted_at ? 'Nilai '.$attempt->nilai : 'Sedang dikerjakan' }}
        @if ($attempt->submitted_at === null && now()->lessThan($attempt->expires_at))<a class="text-link" href="{{ route('praktikan.kuis.attempt.show', [$quiz, $attempt]) }}">Lanjutkan</a>@endif
    </li>@empty<li class="py-3 text-sm">Belum ada percobaan.</li>@endforelse</ul>
    <a class="button button--soft mt-4" href="{{ route('praktikan.kuis.index') }}">Kembali ke kuis</a>
</section>
@endsection
