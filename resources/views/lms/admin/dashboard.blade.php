@extends('lms.layouts.app', [
    'role' => 'admin',
    'page' => 'dashboard',
    'title' => 'Ringkasan sistem',
    'subtitle' => 'Enrollment dan kelas aktif di Telkom University.',
])

@section('actions')
    <a class="button button--dark" href="{{ route('admin.kelas.create') }}">Buat kelas</a>
@endsection

{{-- [FITUR: DASHBOARD] Ringkasan Admin berasal dari Admin/DashboardController. --}}
@section('content')
    <div class="admin-metrics" aria-label="Ikhtisar aktivitas">
        <a href="{{ route('admin.pengguna.index') }}">
            <span>Pengguna aktif</span>
            <strong>{{ number_format($activeAccountCount, 0, ',', '.') }}</strong>
            <span class="admin-metric-action">Lihat pengguna</span>
        </a>
        <a href="{{ route('admin.mata-kuliah.index') }}">
            <span>Mata kuliah</span>
            <strong>{{ number_format($courseCount, 0, ',', '.') }}</strong>
            <span class="admin-metric-action">Lihat mata kuliah</span>
        </a>
        <a href="{{ route('admin.kelas.index') }}">
            <span>Kelas aktif</span>
            <strong>{{ number_format($activeClassCount, 0, ',', '.') }}</strong>
            <span class="admin-metric-action">Lihat kelas</span>
        </a>
    </div>

    <div class="inbox"><h2>Perlu ditinjau</h2>
        <a href="{{ route('admin.enrollment.index') }}">
            <strong>{{ $pendingEnrollmentCount }}</strong> permintaan menunggu
            <span class="meta">{{ number_format($approvedEnrollmentCount, 0, ',', '.') }} pendaftaran disetujui</span>
        </a>
        <a href="{{ route('admin.bantuan.index') }}"><strong>{{ $openHelpCount }}</strong> bantuan terbuka</a>

    </div>
    <div class="admin-overview">
        <section class="admin-panel" aria-labelledby="admin-roles-heading">
            <div class="admin-section-heading">
                <div>
                    <h2 id="admin-roles-heading">Pengguna per peran</h2>
                        <p>Jumlah akun Asprak dan Praktikan yang aktif.</p>
                </div>
            </div>
            @if ($activeAccountCount > 0)
                <ul class="admin-role-list" role="list">
                    @foreach ([\App\Enums\UserRole::Praktikan, \App\Enums\UserRole::Asprak] as $roleOption)
                        @php($count = (int) $activeAccountsByRole->get($roleOption->value, 0))
                        <li>
                            <span>{{ $roleOption->label() }}</span>
                            <strong>{{ number_format($count, 0, ',', '.') }}</strong>
                            <span class="admin-role-bar" aria-hidden="true"><span style="width:{{ round($count / $activeAccountCount * 100, 1) }}%"></span></span>
                        </li>
                    @endforeach
                </ul>
            @else
                <p class="admin-empty">Belum ada akun Asprak atau Praktikan aktif.</p>
            @endif
        </section>

        <section class="admin-panel" aria-labelledby="admin-classes-heading">
            <div class="admin-section-heading">
                <div>
                    <h2 id="admin-classes-heading">Kelas aktif terbaru</h2>
                    <p>Asisten dan jumlah praktikan terdaftar.</p>
                </div>
            </div>

            @if ($recentClasses->isNotEmpty())
                <p class="admin-scroll-hint">Geser tabel untuk melihat kolom lainnya.</p>
                <div class="table-wrap admin-table-scroll" role="region" aria-labelledby="admin-classes-heading" tabindex="0">
                <table class="admin-table admin-table--compact" aria-labelledby="admin-classes-heading">
                    <thead>
                        <tr><th scope="col">Mata kuliah / Kelas</th><th scope="col">Asisten</th><th scope="col" class="number">Praktikan</th></tr>
                    </thead>
                    <tbody>
                        @foreach ($recentClasses as $kelas)
                            <tr>
                                <td><strong>{{ $kelas->mataKuliah->nama }}</strong><small>{{ $kelas->kode }} · {{ $kelas->semester }} {{ $kelas->tahun_ajaran }}</small></td>
                                <td>
                                    @forelse ($kelas->asisten as $assistant)
                                        <span class="block">{{ $assistant->name }}{{ ! $assistant->is_active || $assistant->role !== \App\Enums\UserRole::Asprak ? ' (penugasan lama)' : '' }}</span>
                                    @empty
                                        Belum ditugaskan
                                    @endforelse
                                </td>
                                <td class="number">{{ number_format($kelas->praktikan_terdaftar, 0, ',', '.') }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
                </div>
            @else
                <p class="admin-empty">Belum ada kelas aktif. <a class="text-link" href="{{ route('admin.kelas.create') }}">Buat kelas</a></p>
            @endif
        </section>
    </div>
@endsection
