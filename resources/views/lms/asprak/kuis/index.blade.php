@extends('lms.layouts.app', ['role' => 'asprak', 'page' => 'kuis', 'title' => 'Kelola kuis', 'subtitle' => 'Susun soal, jadwal, durasi, dan batas percobaan.', 'showClassContext' => false])

@section('actions')
    <a class="button button--dark" href="{{ route('asprak.kuis.create') }}">Buat kuis</a>
@endsection

@section('content')
<section class="panel"><div class="section-heading"><div><h2>Daftar kuis</h2><p>Kuis terbit terkunci agar jawaban dan nilai tetap konsisten.</p></div><x-local-filter /></div>
    <div class="table-wrap"><table><thead><tr><th>Kuis / kelas</th><th>Jadwal WIB</th><th>Soal</th><th>Status</th><th></th></tr></thead><tbody>
    @forelse ($quizzes as $quiz)
    <tr id="quiz-{{ $quiz->id }}" data-entry><td><strong>{{ $quiz->judul }}</strong><small>{{ $quiz->kelasPraktikum->mataKuliah->nama }} · {{ $quiz->kelasPraktikum->kode }}</small></td>
        <td>{{ $quiz->mulai_at->timezone('Asia/Jakarta')->format('d/m/Y H:i') }} – {{ $quiz->selesai_at->timezone('Asia/Jakarta')->format('d/m/Y H:i') }}</td>
        <td>{{ $quiz->soal_count }}</td><td>{{ $quiz->published_at ? 'Terbit' : 'Draft' }}</td>
        <td>@if (!$quiz->published_at)<a class="text-link" href="{{ route('asprak.kuis.edit', $quiz) }}">Edit</a>@endif</td></tr>
    @empty <tr><td colspan="5">Belum ada kuis untuk kelas yang kamu pegang.</td></tr> @endforelse
    </tbody></table></div>@if ($quizzes->hasPages())<div class="mt-4">{{ $quizzes->links() }}</div>@endif
</section>
@endsection
