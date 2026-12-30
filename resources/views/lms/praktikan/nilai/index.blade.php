@extends('lms.layouts.app', ['role' => 'praktikan', 'page' => 'nilai', 'title' => 'Nilai dan umpan balik', 'subtitle' => 'Lihat nilai dari kelas dengan enrollment yang disetujui.', 'showClassContext' => false])

{{-- [FITUR: REKAP NILAI] Tampilkan nilai terbaik, umpan balik dan nilai akhir untuk kelas terpilih. --}}
@section('content')
<section class="panel"><div class="section-heading"><h2>Pilih kelas</h2></div>
    <x-grade-filter :classes="$classes" :report="$report" route-name="praktikan.nilai.index" />
    @if ($classes->isEmpty())<p class="mt-4 text-sm text-slate-600">Belum ada enrollment yang disetujui.</p>@endif
</section>
@if ($report)
    @php($row = $report['rows']->first())
    <section class="panel"><div class="section-heading"><div><h2>{{ $report['kelas']->mataKuliah->nama }} · {{ $report['kelas']->kode }}</h2>
        <x-weight-summary :course="$report['kelas']" /></div><div class="final-score">Nilai akhir <strong>{{ $row['final'] ?? 'Belum lengkap' }}</strong></div></div>
        <div class="table-wrap scores"><table><thead><tr><th>Komponen</th><th class="number">Nilai tertinggi</th><th>Umpan balik</th></tr></thead><tbody>
            @forelse ($report['items'] as $item)<tr><td><strong>{{ $item['kind'] }} · {{ $item['title'] }}</strong></td>
                <td class="number">{{ $row['scores'][$item['key']] ?? '—' }}</td><td>{{ $row['feedback'][$item['key']] ?? '—' }}</td></tr>
            @empty <tr><td colspan="3">Belum ada tugas atau kuis terbit.</td></tr> @endforelse
        </tbody></table></div>
        <p class="panel-note">Nilai akhir muncul setelah semua komponen berbobot memiliki item dan nilai.</p>
    </section>
@endif
@endsection
