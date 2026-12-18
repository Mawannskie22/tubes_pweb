@extends('lms.layouts.app', ['role' => 'asprak', 'page' => 'antrean', 'title' => 'Antrean penilaian', 'subtitle' => 'Periksa submission dari kelas yang kamu pegang.', 'showClassContext' => false])

@section('content')
<section class="panel"><div class="section-heading"><h2>Submission tugas</h2></div>
    <div class="table-wrap"><table><thead><tr><th>Praktikan</th><th>Tugas</th><th>Percobaan</th><th>Dikirim</th><th>Status</th><th></th></tr></thead><tbody>
    @forelse ($submissions as $submission)
        <tr><td><strong>{{ $submission->praktikan->name }}</strong><small>{{ $submission->praktikan->nim }}</small></td>
            <td>{{ $submission->tugas->jenis }} · {{ $submission->tugas->judul }}<small>{{ $submission->tugas->kelasPraktikum->mataKuliah->nama }} · {{ $submission->tugas->kelasPraktikum->kode }}</small></td>
            <td>{{ $submission->attempt_number }}/3</td><td>{{ $submission->created_at->timezone('Asia/Jakarta')->format('d/m/Y H:i') }} WIB</td>
            <td>
                @if ($submission->nilai !== null) Nilai {{ $submission->nilai }}
                @elseif ($submission->judge_status === 'queued') Menunggu antrean
                @elseif ($submission->judge_status === 'running') Sedang dinilai
                @elseif ($submission->judge_status === 'error') Penilaian gagal
                @else Belum dinilai
                @endif
            </td>
            <td><a class="text-link" href="{{ route('asprak.antrean.show', $submission) }}">Periksa</a></td></tr>
    @empty <tr><td colspan="6">Belum ada submission untuk kelas yang kamu pegang.</td></tr> @endforelse
    </tbody></table></div>@if ($submissions->hasPages())<div class="mt-4">{{ $submissions->links() }}</div>@endif
</section>
@endsection
