@extends('lms.layouts.app', [
    'role' => 'admin',
    'page' => 'kelas',
    'title' => $kelas ? 'Edit kelas' : 'Buat kelas',
    'subtitle' => $kelas ? 'Perbarui kelas '.$kelas->kode.' dan penugasan asistennya.' : 'Tentukan mata kuliah, periode, asisten, dan bobot penilaian.',
])

@section('content')
    @php
        $code = old('kode', $kelas?->kode);
        $year = old('tahun_ajaran', $kelas?->tahun_ajaran);
        $courseId = old('mata_kuliah_id', $kelas?->mata_kuliah_id);
        $semester = old('semester', $kelas?->semester ?? 'Ganjil');
        $status = old('is_active', (int) ($kelas?->is_active ?? true));
        $selectedAssistantIds = array_map('strval', array_filter((array) old('asisten_ids', $errors->any() ? [] : $assignedAssistantIds), 'is_scalar'));
        $assistantError = $errors->first('asisten_ids') ?: $errors->first('asisten_ids.*');
    @endphp

    <section class="admin-panel max-w-3xl" aria-labelledby="class-details-heading">
        <div class="admin-section-heading">
            <h2 id="class-details-heading">Detail kelas</h2>
        </div>

        <form class="grid gap-6 px-4 pb-5 sm:px-6" method="POST" action="{{ $kelas ? route('admin.kelas.update', $kelas) : route('admin.kelas.store') }}">
            @csrf
            @if ($kelas)
                @method('PATCH')
            @endif

            @if ($errors->any())
                <p class="form-error" role="alert">Periksa kolom yang ditandai sebelum menyimpan.</p>
            @endif

            <div class="grid gap-4 sm:grid-cols-2">
                <div class="grid content-start gap-1.5">
                    <label class="text-sm font-semibold" for="class-course">Mata kuliah</label>
                    <select class="input" id="class-course" name="mata_kuliah_id" required
                        @error('mata_kuliah_id') aria-invalid="true" aria-describedby="class-course-error" @enderror>
                        <option value="">Pilih mata kuliah</option>
                        @foreach ($courses as $course)
                            <option value="{{ $course->id }}" @selected(is_scalar($courseId) && (string) $courseId === (string) $course->id)>
                                {{ $course->kode }} · {{ $course->nama }}{{ $course->is_active ? '' : ' (nonaktif)' }}
                            </option>
                        @endforeach
                    </select>
                    @if ($courses->isEmpty())
                        <p class="admin-field-hint">Aktifkan atau tambah mata kuliah dari <a class="text-link" href="{{ route('admin.mata-kuliah.index') }}">daftar mata kuliah</a>.</p>
                    @endif
                    @error('mata_kuliah_id')
                        <p class="admin-field-error" id="class-course-error">{{ $message }}</p>
                    @enderror
                </div>
                <div class="grid content-start gap-1.5">
                    <label class="text-sm font-semibold" for="class-code">Kode kelas</label>
                    <input class="input" id="class-code" name="kode" value="{{ is_string($code) ? $code : '' }}" maxlength="20" placeholder="24-04" required
                        @error('kode') aria-invalid="true" aria-describedby="class-code-error" @enderror>
                    @error('kode')
                        <p class="admin-field-error" id="class-code-error">{{ $message }}</p>
                    @enderror
                </div>
                <div class="grid content-start gap-1.5">
                    <label class="text-sm font-semibold" for="class-semester">Semester</label>
                    <select class="input" id="class-semester" name="semester" required
                        @error('semester') aria-invalid="true" aria-describedby="class-semester-error" @enderror>
                        <option value="Ganjil" @selected($semester === 'Ganjil')>Ganjil</option>
                        <option value="Genap" @selected($semester === 'Genap')>Genap</option>
                    </select>
                    @error('semester')
                        <p class="admin-field-error" id="class-semester-error">{{ $message }}</p>
                    @enderror
                </div>
                <div class="grid content-start gap-1.5">
                    <label class="text-sm font-semibold" for="class-year">Tahun ajaran</label>
                    <input class="input" id="class-year" name="tahun_ajaran" value="{{ is_string($year) ? $year : '' }}" maxlength="9" placeholder="2026/2027" required
                        @error('tahun_ajaran') aria-invalid="true" aria-describedby="class-year-error" @enderror>
                    @error('tahun_ajaran')
                        <p class="admin-field-error" id="class-year-error">{{ $message }}</p>
                    @enderror
                </div>
                <div class="grid content-start gap-1.5">
                    <label class="text-sm font-semibold" for="class-status">Status kelas</label>
                    <select class="input" id="class-status" name="is_active" required
                        @error('is_active') aria-invalid="true" aria-describedby="class-status-error" @enderror>
                        <option value="1" @selected(in_array($status, [1, '1', true], true))>Aktif</option>
                        <option value="0" @selected(in_array($status, [0, '0', false], true))>Nonaktif</option>
                    </select>
                    @error('is_active')
                        <p class="admin-field-error" id="class-status-error">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <fieldset class="min-w-0 border-t border-slate-200 pt-3" @if ($assistantError) aria-describedby="class-assistants-error" @endif>
                <legend class="text-sm font-semibold">Asisten praktikum (opsional)</legend>
                @if ($assistants->isEmpty())
                    <p class="admin-field-hint">Belum ada asisten yang bisa dipilih. Kelola akun Asprak dari <a class="text-link" href="{{ route('admin.pengguna.index', ['role' => 'asprak']) }}">halaman Pengguna</a>.</p>
                @else
                    <div class="max-h-60 overflow-auto rounded-lg border border-slate-200">
                        @foreach ($assistants as $assistant)
                            <label class="flex min-h-11 cursor-pointer items-start gap-3 border-b border-slate-200 px-3 py-2 text-sm last:border-b-0 hover:bg-slate-50">
                                <input class="mt-1 size-4 shrink-0 accent-blue-700" type="checkbox" name="asisten_ids[]" value="{{ $assistant->id }}"
                                    @checked(in_array((string) $assistant->id, $selectedAssistantIds, true))>
                                <span class="min-w-0 wrap-anywhere">
                                    <strong class="block">{{ $assistant->name }}</strong>
                                    <small class="block text-slate-600">{{ $assistant->email }}{{ ! $assistant->is_active || $assistant->role !== \App\Enums\UserRole::Asprak ? ' · Penugasan lama' : '' }}</small>
                                </span>
                            </label>
                        @endforeach
                    </div>
                @endif
                @if ($assistantError)
                    <p class="admin-field-error" id="class-assistants-error">{{ $assistantError }}</p>
                @endif
            </fieldset>

            <fieldset class="min-w-0 border-t border-slate-200 pt-3" data-class-weights aria-describedby="class-weights-hint{{ $errors->has('bobot') ? ' class-weights-error' : '' }}">
                <legend class="text-sm font-semibold">Bobot penilaian</legend>
                <p class="admin-field-hint" id="class-weights-hint">Jumlahkan ketiga bobot hingga tepat 100%.</p>
                <div class="mt-3 grid gap-4 sm:grid-cols-3">
                    @foreach (['bobot_tp' => ['Tugas praktikum (TP)', 60], 'bobot_tr' => ['Tugas rumah (TR)', 0], 'bobot_kuis' => ['Kuis', 40]] as $field => [$label, $defaultWeight])
                        @php($weight = old($field, $kelas?->{$field} ?? $defaultWeight))
                        <div class="grid content-start gap-1.5">
                            <label class="text-sm font-semibold" for="class-{{ $field }}">{{ $label }} (%)</label>
                            <input class="input" id="class-{{ $field }}" name="{{ $field }}" type="number" min="0" max="100" step="1"
                                value="{{ is_scalar($weight) ? $weight : '' }}" required
                                @error($field) aria-invalid="true" aria-describedby="class-{{ $field }}-error" @enderror>
                            @error($field)
                                <p class="admin-field-error" id="class-{{ $field }}-error">{{ $message }}</p>
                            @enderror
                        </div>
                    @endforeach
                </div>
                <output class="mt-3 block text-sm font-semibold tabular-nums" for="class-bobot_tp class-bobot_tr class-bobot_kuis" data-weight-total hidden></output>
                @error('bobot')
                    <p class="admin-field-error" id="class-weights-error">{{ $message }}</p>
                @enderror
            </fieldset>

            <div class="flex flex-wrap justify-end gap-2">
                <a class="button button--soft" href="{{ route('admin.kelas.index') }}">Kembali ke daftar</a>
                <button class="button button--dark" type="submit" @disabled($courses->isEmpty())>{{ $kelas ? 'Simpan perubahan' : 'Buat kelas' }}</button>
            </div>
        </form>
    </section>
@endsection
