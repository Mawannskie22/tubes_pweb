@extends('lms.layouts.app', ['role' => 'praktikan', 'page' => 'nilai', 'title' => 'Nilai dan umpan balik', 'subtitle' => 'Lihat nilai dari kelas dengan enrollment yang disetujui.', 'showClassContext' => false])

@section('content')
<section class="panel"><div class="section-heading"><h2>Pilih kelas</h2></div>
    <form method="GET" action="{{ route('praktikan.nilai.index') }}" class="flex flex-wrap items-end gap-3">
        <label class="grid gap-1 text-sm font-semibold">Kelas<select class="input" name="kelas" required>
            @foreach ($classes as $class)<option value="{{ $class->id }}" @selected($report && $report['kelas']->id === $class->id)>{{ $class->mataKuliah->nama }} · {{ $class->kode }} · {{ $class->semester }} {{ $class->tahun_ajaran }}</option>@endforeach
        </select></label><button class="button button--dark" type="submit" @disabled($classes->isEmpty())>Tampilkan</button>
    </form>
    @if ($classes->isEmpty())<p class="mt-4 text-sm text-slate-600">Belum ada enrollment yang disetujui.</p>@endif
</section>
@if ($report)
    @php($row = $report['rows']->first())
    <section class="panel mt-5"><div class="section-heading"><div><h2>{{ $report['kelas']->mataKuliah->nama }} · {{ $report['kelas']->kode }}</h2>
        <p>Bobot TP {{ $report['kelas']->bobot_tp }}%, TR {{ $report['kelas']->bobot_tr }}%, Kuis {{ $report['kelas']->bobot_kuis }}%.</p></div><strong>{{ $row['final'] ?? 'Belum lengkap' }}</strong></div>
        <div class="table-wrap"><table><thead><tr><th>Komponen</th><th class="number">Nilai tertinggi</th><th>Umpan balik</th></tr></thead><tbody>
            @forelse ($report['items'] as $item)<tr><td><strong>{{ $item['kind'] }} · {{ $item['title'] }}</strong></td>
                <td class="number">{{ $row['scores'][$item['key']] ?? '—' }}</td><td>{{ $row['feedback'][$item['key']] ?? '—' }}</td></tr>
            @empty <tr><td colspan="3">Belum ada tugas atau kuis terbit.</td></tr> @endforelse
        </tbody></table></div>
        <p class="panel-note">Nilai akhir muncul setelah semua komponen berbobot memiliki item dan nilai.</p>
    </section>
@endif
@endsection
