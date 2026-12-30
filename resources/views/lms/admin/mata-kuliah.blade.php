@extends('lms.layouts.app', [
    'role' => 'admin',
    'page' => 'mata-kuliah',
    'title' => 'Mata kuliah',
    'subtitle' => 'Daftar mata kuliah yang membuka kelas praktikum.',
])

@section('actions')
    <button class="button button--dark" type="button" data-modal-open="mata-kuliah-modal" aria-haspopup="dialog">Tambah mata kuliah</button>
@endsection

{{-- [FITUR: MATA KULIAH] Daftar mata kuliah, dialog tambah dan kontrol status. --}}
@section('content')
    @if (session('status'))
        <p class="flash-note" role="status">{{ session('status') }}</p>
    @endif

    <section class="admin-panel" aria-labelledby="courses-heading">
        <div class="admin-section-heading">
            <div>
                <h2 id="courses-heading">Daftar mata kuliah</h2>
                <p>{{ $mataKuliah->count() }} mata kuliah terdaftar</p>
            </div>

        </div>
        @if ($mataKuliah->isNotEmpty())
            <div class="admin-table-toolbar">
                <label for="courses-search">Cari mata kuliah</label>
                <input class="input" id="courses-search" type="search" placeholder="Kode atau nama mata kuliah" data-table-search="courses-table" aria-controls="courses-table">
            </div>
            <p class="admin-scroll-hint">Geser tabel untuk melihat kolom lainnya.</p>
            <div class="table-wrap admin-table-scroll" role="region" aria-labelledby="courses-heading" tabindex="0">
                <table id="courses-table" class="admin-table admin-table--courses" aria-labelledby="courses-heading">
                    <thead>
                        <tr><th scope="col">Kode</th><th scope="col">Mata kuliah</th><th scope="col" class="number">SKS</th><th scope="col">Semester</th><th scope="col">Status</th><th scope="col">Tindakan</th></tr>
                    </thead>
                    <tbody>
                        @foreach ($mataKuliah as $item)
                            <tr>
                                <td>{{ $item->kode }}</td>
                                <td><strong>{{ $item->nama }}</strong></td>
                                <td class="number">{{ $item->sks }}</td>
                                <td>{{ $item->semester }}</td>
                                <td>
                                    @if ($item->is_active)
                                        <span class="badge badge--green">Aktif</span>
                                    @else
                                        <span class="badge badge--amber">Nonaktif</span>
                                    @endif
                                </td>
                                <td>
                                    <a class="button text-link" href="{{ route('admin.mata-kuliah.edit', $item) }}" aria-label="Edit mata kuliah {{ $item->nama }}">Edit</a>
                                </td>
                            </tr>
                        @endforeach
                        <tr data-search-empty hidden><td colspan="6" class="admin-empty">Mata kuliah tidak ditemukan. Coba kata kunci lain.</td></tr>
                    </tbody>
                </table>
            </div>
            <p class="sr-only" data-table-status="courses-table" role="status"></p>
        @else
            <p class="admin-empty">Belum ada mata kuliah. Pilih “Tambah mata kuliah” untuk mengisi daftar.</p>
        @endif
    </section>

    <dialog class="modal admin-modal" id="mata-kuliah-modal" aria-labelledby="course-form-heading" aria-describedby="course-form-hint" @if ($errors->any()) data-autoopen @endif>
        <form class="modal-form" method="POST" action="{{ route('admin.mata-kuliah.store') }}">
            @csrf
            <div class="modal-head">
                <div>
                    <h2 id="course-form-heading">Tambah mata kuliah</h2>
                    <p id="course-form-hint">Mata kuliah baru langsung aktif setelah disimpan.</p>
                </div>
            </div>
            @if ($errors->any())
                <p class="form-error" role="alert">Periksa kolom yang ditandai sebelum menyimpan.</p>
            @endif
            <div class="mt-4">
                @include('lms.admin.mata-kuliah.fields', ['course' => null])
            </div>
            <div class="modal-actions">
                <button class="button button--soft" type="button" data-modal-close>Batal</button>
                <button class="button button--dark" type="submit">Simpan mata kuliah</button>
            </div>
        </form>
    </dialog>
@endsection
