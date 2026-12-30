@extends('lms.layouts.app', [
    'role' => 'superadmin',
    'page' => 'dashboard',
    'title' => 'Beranda Dosen Koordinator',
    'subtitle' => 'Pengawasan dan penugasan pengajar praktikum.',
    'showClassContext' => false,
])

@section('actions')
    <a href="{{ route('superadmin.penugasan.index') }}">Tinjau penugasan Asprak</a>
        <a class="button button--dark" href="{{ route('superadmin.aslab.create') }}">Tambah akun Aslab</a>
@endsection

{{-- [FITUR: DASHBOARD] Ringkasan Dosen Koordinator berasal dari BuildDashboardOverview. --}}
@section('content')
    <div class="admin-metrics" aria-label="Ikhtisar praktikum">
        <a href="{{ route('superadmin.penugasan.index') }}">
            <span>Kelas aktif</span>
            <strong>{{ number_format($activeClassCount, 0, ',', '.') }}</strong>
            <span class="admin-metric-action">Lihat penugasan</span>
        </a>
        <a href="{{ route('superadmin.penugasan.index') }}">
            <span>Perlu pengajar</span>
            <strong>{{ number_format($unassignedClassCount, 0, ',', '.') }}</strong>
            <span class="admin-metric-action">Tinjau kelas</span>
        </a>
        <a href="{{ route('superadmin.penugasan.index') }}">
            <span>Asprak aktif</span>
            <strong>{{ number_format($activeAssistantCount, 0, ',', '.') }}</strong>
            <span class="admin-metric-action">Lihat beban mengajar</span>
        </a>
    </div>

    <div class="admin-overview">
        <section class="admin-panel" aria-labelledby="unassigned-heading">
            <div class="admin-section-heading">
                <div>
                    <h2 id="unassigned-heading">Kelas perlu pengajar</h2>
                    <p>Kelas aktif tanpa Asprak yang aktif.</p>
                </div>
                <a class="button button--soft" href="{{ route('superadmin.penugasan.index') }}">Semua kelas</a>
            </div>

            @if ($unassignedClasses->isNotEmpty())
                <p class="admin-scroll-hint">Geser tabel untuk melihat kolom lainnya.</p>
                <div class="table-wrap admin-table-scroll" role="region" aria-labelledby="unassigned-heading" tabindex="0">
                    <table class="admin-table admin-table--compact" aria-labelledby="unassigned-heading">
                        <thead><tr><th scope="col">Mata kuliah / Kelas</th><th scope="col">Periode</th><th scope="col">Tindakan</th></tr></thead>
                        <tbody>
                            @foreach ($unassignedClasses as $kelas)
                                <tr>
                                    <td><strong>{{ $kelas->mataKuliah->nama }}</strong><small>{{ $kelas->kode }} · {{ $kelas->mataKuliah->kode }}</small></td>
                                    <td>{{ $kelas->semester }}<small>{{ $kelas->tahun_ajaran }}</small></td>
                                    <td><a class="button text-link" href="{{ route('superadmin.penugasan.edit', $kelas) }}" aria-label="Atur Asprak kelas {{ $kelas->kode }}">Atur Asprak</a></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <p class="admin-empty">Semua kelas aktif sudah memiliki Asprak pengajar.</p>
            @endif
        </section>

        <section class="admin-panel" aria-labelledby="assigned-heading">
            <div class="admin-section-heading">
                <div>
                    <h2 id="assigned-heading">Penugasan berjalan</h2>
                    <p>Pengajar dan jumlah pendaftaran yang disetujui.</p>
                </div>
                <a class="button button--soft" href="{{ route('superadmin.penugasan.index') }}">Kelola penugasan</a>
            </div>

            @if ($assignedClasses->isNotEmpty())
                <p class="admin-scroll-hint">Geser tabel untuk melihat kolom lainnya.</p>
                <div class="table-wrap admin-table-scroll" role="region" aria-labelledby="assigned-heading" tabindex="0">
                    <table class="admin-table admin-table--compact" aria-labelledby="assigned-heading">
                        <thead><tr><th scope="col">Mata kuliah / Kelas</th><th scope="col">Asprak</th><th scope="col" class="number">Praktikan</th></tr></thead>
                        <tbody>
                            @foreach ($assignedClasses as $kelas)
                                <tr>
                                    <td><strong>{{ $kelas->mataKuliah->nama }}</strong><small>{{ $kelas->kode }}</small></td>
                                    <td>
                                        @foreach ($kelas->asisten as $assistant)
                                            <span class="block">{{ $assistant->name }}</span>
                                        @endforeach
                                    </td>
                                    <td class="number">{{ number_format($kelas->praktikan_terdaftar, 0, ',', '.') }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <p class="admin-empty">Belum ada kelas aktif dengan Asprak pengajar.</p>
            @endif
        </section>
    </div>

    <div class="admin-overview">
        <section class="admin-panel" aria-labelledby="participants-heading">
            <div class="admin-section-heading">
                <div>
                    <h2 id="participants-heading">Praktikan</h2>
                    <p>Gambaran akun dan pendaftaran pada kelas aktif.</p>
                </div>
            </div>
            <ul class="admin-role-list" role="list">
                <li><span>Akun Praktikan aktif</span><strong>{{ number_format($activePractitionerCount, 0, ',', '.') }}</strong></li>
                <li><span>Pendaftaran disetujui</span><strong>{{ number_format($approvedEnrollmentCount, 0, ',', '.') }}</strong></li>
            </ul>
        </section>

        <section class="admin-panel" aria-labelledby="scores-heading">
            <div class="admin-section-heading">
                <div>
                    <h2 id="scores-heading">Ringkasan penilaian</h2>
                    <p>Aktivitas terpublikasi pada kelas aktif yang sudah dinilai.</p>
                </div>
            </div>
            <ul class="admin-role-list" role="list">
                <li><span>Submission tugas dinilai</span><strong>{{ number_format($gradedTaskCount, 0, ',', '.') }}</strong></li>
                <li><span>Rata-rata skor submission tugas</span><strong>{{ $averageTaskScore === null ? '—' : number_format($averageTaskScore, 1, ',', '.') }}</strong></li>
                <li><span>Percobaan kuis dinilai</span><strong>{{ number_format($gradedQuizCount, 0, ',', '.') }}</strong></li>
                <li><span>Rata-rata skor percobaan kuis</span><strong>{{ $averageQuizScore === null ? '—' : number_format($averageQuizScore, 1, ',', '.') }}</strong></li>
            </ul>
        </section>
    </div>

    <section class="admin-panel" aria-labelledby="aslab-heading">
        <div class="admin-section-heading">
            <div>
                <h2 id="aslab-heading">Akun Aslab</h2>
                <p>Kelola administrator operasional praktikum.</p>
            </div>
            <a class="button button--soft" href="{{ route('superadmin.aslab.index') }}">Kelola Aslab</a>
        </div>
    </section>
@endsection
