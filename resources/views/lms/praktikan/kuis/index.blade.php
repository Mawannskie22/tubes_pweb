@extends('lms.layouts.app', ['role' => 'praktikan', 'page' => 'kuis', 'title' => 'Kuis', 'subtitle' => 'Jadwal dan hasil kuis dari kelas yang kamu ikuti.', 'showClassContext' => false])

@section('content')
<section class="panel"><div class="section-heading"><h2>Daftar kuis</h2><x-local-filter /></div>
    @if ($errors->any())<p class="form-error" role="alert">{{ $errors->first() }}</p>@endif
    <div class="table-wrap"><table><thead><tr><th>Kuis / kelas</th><th>Jadwal WIB</th><th>Durasi</th><th>Percobaan</th><th>Nilai tertinggi</th><th></th></tr></thead><tbody>
    @forelse ($quizzes as $quiz)
        @php($active = $quiz->attempts->first(fn ($item) => $item->submitted_at === null && now()->lessThan($item->expires_at)))
        <tr id="quiz-{{ $quiz->id }}" data-entry><td><strong>{{ $quiz->judul }}</strong><small>{{ $quiz->kelasPraktikum->mataKuliah->nama }} · {{ $quiz->kelasPraktikum->kode }}</small></td>
            <td>{{ $quiz->mulai_at->timezone('Asia/Jakarta')->format('d/m/Y H:i') }} – {{ $quiz->selesai_at->timezone('Asia/Jakarta')->format('d/m/Y H:i') }}</td>
            <td>{{ $quiz->durasi_menit }} menit</td><td>{{ $quiz->attempts->count() }}/{{ $quiz->max_attempts }}</td>
            <td>{{ $quiz->attempts->max('nilai') ?? '—' }}</td><td>
                @if ($active)<a class="text-link" href="{{ route('praktikan.kuis.attempt.show', [$quiz, $active]) }}">Lanjut</a>
                @elseif (now()->greaterThanOrEqualTo($quiz->mulai_at) && now()->lessThan($quiz->selesai_at) && $quiz->attempts->count() < $quiz->max_attempts)
                    <form method="POST" action="{{ route('praktikan.kuis.start', $quiz) }}">@csrf<button class="button button--soft" type="submit">Mulai</button></form>
                @else <a class="text-link" href="{{ route('praktikan.kuis.results', $quiz) }}">Hasil</a> @endif
            </td></tr>
    @empty <tr><td colspan="6">Belum ada kuis terbit dari kelas yang kamu ikuti.</td></tr> @endforelse
    </tbody></table></div>@if ($quizzes->hasPages())<div class="mt-4">{{ $quizzes->links() }}</div>@endif
</section>
@endsection
