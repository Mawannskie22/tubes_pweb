@extends('lms.layouts.app', [
    'role' => 'admin',
    'page' => 'enrollment',
    'title' => 'Enrollment praktikan',
    'subtitle' => 'Daftarkan praktikan ke kelas dan tinjau permintaan masuk.',
])

@section('actions')
    <a class="button button--dark" href="{{ route('admin.enrollment.create') }}">Daftarkan praktikan</a>
@endsection

@section('content')
    @if (session('status'))
        <p class="flash-note" role="status">{{ session('status') }}</p>
    @endif

    <section class="admin-panel" aria-labelledby="enrollment-heading">
        <div class="admin-section-heading">
            <div>
                <h2 id="enrollment-heading">Permintaan masuk</h2>
                <p>{{ $pending->total() }} permintaan menunggu keputusan.</p>
            </div>
            <div class="flex flex-wrap gap-2">
                <a class="button button--soft" href="{{ route('admin.enrollment.import.index') }}">Impor daftar</a>

            </div>
        </div>
        @if ($pending->count() > 0)
            <p class="admin-scroll-hint">Geser tabel untuk melihat kolom lainnya.</p>
            <div class="table-wrap admin-table-scroll" role="region" aria-labelledby="enrollment-heading" tabindex="0">
                <table class="admin-table" aria-labelledby="enrollment-heading">
                    <thead>
                        <tr><th scope="col">Praktikan</th><th scope="col">Mata kuliah / Kelas</th><th scope="col">Diajukan</th><th scope="col">Tindakan</th></tr>
                    </thead>
                    <tbody>
                        @foreach ($pending as $enrollment)
                            <tr>
                                <td><strong>{{ $enrollment->praktikan->name }}</strong><small>{{ $enrollment->praktikan->nim ?? $enrollment->praktikan->email }}</small></td>
                                <td>
                                    <strong>{{ $enrollment->kelasPraktikum->mataKuliah->nama }}</strong>
                                    <small>{{ $enrollment->kelasPraktikum->kode }} · {{ $enrollment->kelasPraktikum->semester }} {{ $enrollment->kelasPraktikum->tahun_ajaran }}</small>
                                </td>
                                <td>{{ $enrollment->requested_at?->translatedFormat('d M Y, H:i') ?? '—' }}</td>
                                <td><a class="button text-link" href="{{ route('admin.enrollment.review', $enrollment) }}" aria-label="Tinjau permintaan {{ $enrollment->praktikan->name }}">Tinjau</a></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <p class="admin-empty">{{ $pending->total() === 0 ? 'Belum ada permintaan yang menunggu.' : 'Tidak ada permintaan pada halaman ini.' }}</p>
        @endif
        @if ($pending->hasPages())
            <div class="px-4 py-4 sm:px-6">{{ $pending->links() }}</div>
        @endif
    </section>

    <section class="admin-panel" aria-labelledby="enrollment-history-heading">
        <div class="admin-section-heading">
            <div>
                <h2 id="enrollment-history-heading">Riwayat enrollment</h2>
                <p>Pendaftaran langsung dan permintaan yang sudah ditinjau.</p>
            </div>
        </div>
        @if ($history->count() > 0)
            <p class="admin-scroll-hint">Geser tabel untuk melihat kolom lainnya.</p>
            <div class="table-wrap admin-table-scroll" role="region" aria-labelledby="enrollment-history-heading" tabindex="0">
                <table class="admin-table" aria-labelledby="enrollment-history-heading">
                    <thead>
                        <tr><th scope="col">Praktikan</th><th scope="col">Mata kuliah / Kelas</th><th scope="col">Diproses</th><th scope="col">Status</th></tr>
                    </thead>
                    <tbody>
                        @foreach ($history as $enrollment)
                            <tr>
                                <td><strong>{{ $enrollment->praktikan->name }}</strong><small>{{ $enrollment->praktikan->nim ?? $enrollment->praktikan->email }}</small></td>
                                <td>
                                    <strong>{{ $enrollment->kelasPraktikum->mataKuliah->nama }}</strong>
                                    <small>{{ $enrollment->kelasPraktikum->kode }} · {{ $enrollment->kelasPraktikum->semester }} {{ $enrollment->kelasPraktikum->tahun_ajaran }}</small>
                                </td>
                                <td>{{ $enrollment->reviewed_at?->translatedFormat('d M Y, H:i') ?? '—' }}</td>
                                <td>@include('lms.partials.enrollment-status', ['status' => $enrollment->status])</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <p class="admin-empty">{{ $history->total() === 0 ? 'Belum ada pendaftaran langsung atau permintaan yang sudah ditinjau.' : 'Tidak ada riwayat pada halaman ini.' }}</p>
        @endif
        @if ($history->hasPages())
            <div class="px-4 py-4 sm:px-6">{{ $history->links() }}</div>
        @endif
    </section>
@endsection
