@extends('lms.layouts.app', [
    'role' => 'superadmin',
    'page' => 'penugasan',
    'title' => 'Penugasan Asprak',
    'subtitle' => 'Tentukan pengajar tiap kelas dan pantau beban kelas Asprak.',
    'showClassContext' => false,
])

@section('content')
    @if (session('status'))
        <p class="flash-note" role="status">{{ session('status') }}</p>
    @endif

    <section class="admin-panel" aria-labelledby="assignments-heading">
        <div class="admin-section-heading">
            <div>
                <h2 id="assignments-heading">Kelas praktikum</h2>
                <p>{{ $classes->total() }} kelas terdaftar</p>
            </div>
        </div>

        @if ($classes->count() > 0)
            <p class="admin-scroll-hint">Geser tabel untuk melihat kolom lainnya.</p>
            <div class="table-wrap admin-table-scroll" role="region" aria-labelledby="assignments-heading" tabindex="0">
                <table class="admin-table" aria-labelledby="assignments-heading">
                    <thead>
                        <tr><th scope="col">Kelas / Mata kuliah</th><th scope="col">Periode</th><th scope="col">Asprak pengajar</th><th scope="col">Status kelas</th><th scope="col">Tindakan</th></tr>
                    </thead>
                    <tbody>
                        @foreach ($classes as $kelas)
                            <tr>
                                <td><strong>{{ $kelas->mataKuliah->nama }}</strong><small>{{ $kelas->kode }} · {{ $kelas->mataKuliah->kode }}</small></td>
                                <td>{{ $kelas->semester }}<small>{{ $kelas->tahun_ajaran }}</small></td>
                                <td>
                                    @forelse ($kelas->asisten as $assistant)
                                        <span class="block">{{ $assistant->name }}{{ ! $assistant->is_active || $assistant->role !== \App\Enums\UserRole::Asprak ? ' (penugasan lama)' : '' }}</span>
                                    @empty
                                        <span class="badge badge--amber">Belum ditugaskan</span>
                                    @endforelse
                                </td>
                                <td><span @class(['badge', 'badge--green' => $kelas->is_active, 'badge--amber' => ! $kelas->is_active])>{{ $kelas->is_active ? 'Aktif' : 'Nonaktif' }}</span></td>
                                <td><a class="button text-link" href="{{ route('superadmin.penugasan.edit', $kelas) }}" aria-label="Atur Asprak kelas {{ $kelas->kode }} {{ $kelas->mataKuliah->nama }}">Atur Asprak</a></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <p class="admin-empty">Belum ada kelas praktikum. Aslab dapat membuat kelas terlebih dahulu.</p>
        @endif

        @if ($classes->hasPages())
            <div class="px-4 py-4 sm:px-6">{{ $classes->links() }}</div>
        @endif
    </section>

    <section class="admin-panel" aria-labelledby="workload-heading">
        <div class="admin-section-heading">
            <div>
                <h2 id="workload-heading">Beban Asprak aktif</h2>
                <p>Jumlah kelas aktif yang sedang ditugaskan kepada tiap Asprak.</p>
            </div>
        </div>

        @if ($assistants->isNotEmpty())
            <div class="table-wrap admin-table-scroll" role="region" aria-labelledby="workload-heading" tabindex="0">
                <table class="admin-table admin-table--compact" aria-labelledby="workload-heading">
                    <thead><tr><th scope="col">Asprak</th><th scope="col" class="number">Kelas aktif</th></tr></thead>
                    <tbody>
                        @foreach ($assistants as $assistant)
                            <tr><td><strong>{{ $assistant->name }}</strong><small>{{ $assistant->email }}</small></td><td class="number">{{ $assistant->kelas_aktif_count }}</td></tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <p class="admin-empty">Belum ada akun Asprak aktif untuk ditugaskan.</p>
        @endif
    </section>
@endsection
