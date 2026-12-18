@extends('lms.layouts.app', [
    'role' => 'admin',
    'page' => 'kelas',
    'title' => 'Kelas',
    'subtitle' => 'Kelola kelas praktikum, periode, dan bobot nilai. Penugasan Asprak ditentukan Dosen Koordinator.',
])

@section('actions')
    <a class="button button--dark" href="{{ route('admin.kelas.create') }}">Buat kelas</a>
@endsection

@section('content')
    @if (session('status'))
        <p class="flash-note" role="status">{{ session('status') }}</p>
    @endif

    <section class="admin-panel" aria-labelledby="classes-heading">
        <div class="admin-section-heading">
            <div>
                <h2 id="classes-heading">Daftar kelas praktikum</h2>
                <p>{{ $classes->total() }} kelas terdaftar</p>
            </div>
            <div class="flex flex-wrap gap-2">
                <a class="button button--soft" href="{{ route('admin.enrollment.index') }}">Kelola enrollment</a>

            </div>
        </div>

        @if ($classes->count() > 0)
            <p class="admin-scroll-hint">Geser tabel untuk melihat kolom lainnya.</p>
            <div class="table-wrap admin-table-scroll" role="region" aria-labelledby="classes-heading" tabindex="0">
                <table class="admin-table" aria-labelledby="classes-heading">
                    <thead>
                        <tr>
                            <th scope="col">Kelas / Mata kuliah</th>
                            <th scope="col">Periode</th>
                            <th scope="col">Asisten</th>
                            <th scope="col" class="number">TP / TR / Kuis</th>
                            <th scope="col">Status</th>
                            <th scope="col">Tindakan</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($classes as $kelas)
                            <tr>
                                <td><strong>{{ $kelas->mataKuliah->nama }}</strong><small>{{ $kelas->kode }} · {{ $kelas->mataKuliah->kode }}</small></td>
                                <td>{{ $kelas->semester }}<small>{{ $kelas->tahun_ajaran }}</small></td>
                                <td>
                                    @forelse ($kelas->asisten as $assistant)
                                        <span class="block">
                                            {{ $assistant->name }}{{ ! $assistant->is_active || $assistant->role !== \App\Enums\UserRole::Asprak ? ' (penugasan lama)' : '' }}
                                        </span>
                                    @empty
                                        Belum ditugaskan
                                    @endforelse
                                </td>
                                <td class="number">{{ $kelas->bobot_tp }}% / {{ $kelas->bobot_tr }}% / {{ $kelas->bobot_kuis }}%</td>
                                <td>
                                    <span @class(['badge', 'badge--green' => $kelas->is_active, 'badge--amber' => ! $kelas->is_active])>
                                        {{ $kelas->is_active ? 'Aktif' : 'Nonaktif' }}
                                    </span>
                                </td>
                                <td>
                                    <a class="button text-link" href="{{ route('admin.kelas.edit', $kelas) }}" aria-label="Edit kelas {{ $kelas->kode }} {{ $kelas->mataKuliah->nama }}">Edit</a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <p class="admin-empty">
                {{ $classes->total() === 0 ? 'Belum ada kelas praktikum. Pilih “Buat kelas” untuk menambahkan kelas pertama.' : 'Belum ada kelas di halaman ini.' }}
            </p>
        @endif

        @if ($classes->hasPages())
            <div class="px-4 py-4 sm:px-6">{{ $classes->links() }}</div>
        @endif
    </section>
@endsection
