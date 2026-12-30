@extends('lms.layouts.app', [
    'role' => 'admin',
    'page' => 'enrollment',
    'title' => 'Impor enrollment',
    'subtitle' => 'Unggah CSV dan periksa hasilnya sebelum mendaftarkan praktikan.',
])

{{-- [FITUR: IMPOR CSV] Unggah berkas untuk pratinjau sebelum mengonfirmasi pendaftaran peserta. --}}
@section('content')
    @if ($errors->hasAny(['import', 'token']))
        <p class="form-error" role="alert">{{ $errors->first('import') ?: 'Buat pratinjau baru sebelum mengonfirmasi impor.' }}</p>
    @endif

    <section class="admin-panel" aria-labelledby="import-upload-heading">
        <div class="admin-section-heading">
            <div>
                <h2 id="import-upload-heading">File CSV</h2>
                <p>Gunakan email akun praktikan dan periode kelas yang terdaftar. Maksimal 500 baris dan 1 MB.</p>
            </div>
            <a class="button button--soft" href="{{ route('admin.enrollment.index') }}">Kembali ke enrollment</a>
        </div>

        <div class="grid gap-4 px-4 pb-5 sm:px-6">
            <div>
                <p class="mb-2 text-sm font-semibold" id="csv-format">Contoh format CSV UTF-8</p>
                <pre class="overflow-x-auto rounded-lg bg-slate-100 p-3 text-xs text-slate-700">email,kode_mata_kuliah,kode_kelas,semester,tahun_ajaran
praktikan@kampus.ac.id,PW-201,24-04,Ganjil,2026/2027</pre>
            </div>

            <form class="flex flex-wrap items-end gap-3" method="POST" enctype="multipart/form-data" action="{{ route('admin.enrollment.import.preview') }}">
                @csrf
                <div class="grid min-w-0 flex-1 basis-56 gap-1.5 sm:max-w-sm">
                    <label class="text-sm font-semibold" for="enrollment-csv">Pilih file .csv</label>
                    <input class="input" id="enrollment-csv" name="csv" type="file" accept=".csv,text/csv" required
                        aria-describedby="csv-format{{ $errors->has('csv') ? ' import-csv-error' : '' }}"
                        @error('csv') aria-invalid="true" @enderror>
                    <output class="meta" for="enrollment-csv" id="csv-info"></output>
                    @error('csv')
                        <p class="admin-field-error" id="import-csv-error" role="alert">{{ $message }}</p>
                    @enderror
                </div>
                <button class="button button--dark" type="submit">Tampilkan pratinjau</button>
            </form>
        </div>
    </section>

    @if ($preview)
        @php($invalidCount = count($preview['rows']) - $preview['valid_count'])
        <section class="admin-panel" aria-labelledby="import-preview-heading">
            <div class="admin-section-heading">
                <div>
                    <h2 id="import-preview-heading">Pratinjau pendaftaran</h2>
                    <p>{{ $preview['valid_count'] }} baris valid · {{ $invalidCount }} perlu diperbaiki</p>
                    @if ($invalidCount > 0)
                        <p>Perbaiki baris yang bermasalah dan unggah ulang untuk melanjutkan.</p>
                    @endif
                </div>
                @if ($invalidCount === 0)
                    <form method="POST" action="{{ route('admin.enrollment.import.store') }}">
                        @csrf
                        <input type="hidden" name="token" value="{{ $preview['token'] }}">
                        <button class="button button--dark" type="submit">Impor {{ $preview['valid_count'] }} pendaftaran</button>
                    </form>
                @endif
            </div>

            <p class="admin-scroll-hint">Geser tabel untuk melihat kolom lainnya.</p>
            <div class="table-wrap admin-table-scroll" role="region" aria-labelledby="import-preview-heading" tabindex="0">
                <table class="admin-table" aria-labelledby="import-preview-heading">
                    <thead>
                        <tr><th scope="col">Baris CSV</th><th scope="col">Email</th><th scope="col">Mata kuliah / Kelas</th><th scope="col">Periode</th><th scope="col">Hasil pemeriksaan</th></tr>
                    </thead>
                    <tbody>
                        @foreach ($preview['rows'] as $row)
                            <tr>
                                <td>{{ $row['line'] }}</td>
                                <td>{{ $row['fields']['email'] ?: '—' }}</td>
                                <td>
                                    {{ $row['fields']['kode_mata_kuliah'] ?: '—' }}
                                    @if ($row['fields']['kode_kelas'] !== '')
                                        <small>{{ $row['fields']['kode_kelas'] }}</small>
                                    @endif
                                </td>
                                <td>{{ trim($row['fields']['semester'].' '.$row['fields']['tahun_ajaran']) ?: '—' }}</td>
                                <td>
                                    @if ($row['errors'] === [])
                                        <span class="badge badge--green">Valid</span>
                                    @else
                                        <ul class="grid list-disc gap-1 pl-4">
                                            @foreach ($row['errors'] as $error)
                                                <li>{{ $error }}</li>
                                            @endforeach
                                        </ul>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    @endif
@endsection
