@extends('lms.layouts.app', ['role' => 'asprak', 'page' => 'rekap', 'title' => 'Rekap nilai kelas', 'subtitle' => 'Nilai tertinggi per tugas dan kuis, dihitung dengan bobot kelas.', 'showClassContext' => false])

@section('content')
<section class="panel"><div class="section-heading"><div><h2>Pilih kelas</h2><p>Nilai akhir muncul setelah seluruh komponen berbobot dinilai.</p></div>
    @if ($report)<a class="button button--soft" href="{{ route('asprak.rekap.export', $report['kelas']) }}">Ekspor CSV</a>@endif</div>
    <form method="GET" action="{{ route('asprak.rekap.index') }}" class="flex flex-wrap items-end gap-3">
        <label class="grid gap-1 text-sm font-semibold">Kelas<select class="input" name="kelas" required>
            @foreach ($classes as $class)<option value="{{ $class->id }}" @selected($report && $report['kelas']->id === $class->id)>{{ $class->mataKuliah->nama }} · {{ $class->kode }} · {{ $class->semester }} {{ $class->tahun_ajaran }}</option>@endforeach
        </select></label><button class="button button--dark" type="submit" @disabled($classes->isEmpty())>Tampilkan</button>
    </form>
    @if ($classes->isEmpty())<p class="mt-4 text-sm text-slate-600">Belum ada kelas yang ditugaskan kepadamu.</p>@endif
</section>
@if ($report)
<section class="panel mt-5"><div class="section-heading"><div><h2>{{ $report['kelas']->mataKuliah->nama }} · {{ $report['kelas']->kode }}</h2>
    <p>Bobot TP {{ $report['kelas']->bobot_tp }}%, TR {{ $report['kelas']->bobot_tr }}%, Kuis {{ $report['kelas']->bobot_kuis }}%.</p></div></div>
    <div class="table-wrap"><table><thead><tr><th>Praktikan</th>
        @foreach ($report['items'] as $item)<th class="number">{{ $item['kind'] }} · {{ $item['title'] }}</th>@endforeach
        <th class="number">Rata-rata TP</th><th class="number">Rata-rata TR</th><th class="number">Rata-rata Kuis</th><th class="number">Nilai akhir</th></tr></thead><tbody>
        @forelse ($report['rows'] as $row)<tr><td><strong>{{ $row['praktikan']->name }}</strong><small>{{ $row['praktikan']->nim }}</small></td>
            @foreach ($report['items'] as $item)<td class="number">{{ $row['scores'][$item['key']] ?? '—' }}</td>@endforeach
            <td class="number">{{ $row['categories']['TP'] ?? '—' }}</td><td class="number">{{ $row['categories']['TR'] ?? '—' }}</td><td class="number">{{ $row['categories']['Kuis'] ?? '—' }}</td>
            <td class="number"><strong>{{ $row['final'] ?? 'Belum lengkap' }}</strong></td></tr>
        @empty <tr><td colspan="{{ $report['items']->count() + 5 }}">Belum ada praktikan dengan enrollment disetujui.</td></tr> @endforelse
    </tbody></table></div>
    <p class="panel-note">Setiap item memakai nilai tertinggi dari percobaan yang sudah dinilai atau selesai. Komponen berbobot yang belum punya item atau nilai membuat nilai akhir belum lengkap.</p>
</section>
@endif
@endsection
