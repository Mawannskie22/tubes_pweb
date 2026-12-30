@extends('lms.layouts.app', [
    'role' => 'superadmin',
    'page' => 'penugasan',
    'title' => 'Atur Asprak pengajar',
    'subtitle' => $kelas->mataKuliah->nama.' · '.$kelas->kode.' · '.$kelas->semester.' '.$kelas->tahun_ajaran,
    'showClassContext' => false,
])

{{-- [FITUR: PENUGASAN] Daftar pengajar terpilih disimpan oleh SavePenugasanAsprak. --}}
@section('content')
    @php($selectedAssistantIds = array_map('strval', (array) old('asisten_ids', $assignedAssistantIds)))

    <section class="admin-panel max-w-3xl" aria-labelledby="assignment-heading">
        <div class="admin-section-heading">
            <div>
                <h2 id="assignment-heading">Asprak kelas {{ $kelas->kode }}</h2>
                <p>Pilih satu atau beberapa Asprak aktif. Kosongkan pilihan untuk melepas semua penugasan.</p>
            </div>
        </div>

        <form class="grid gap-5 px-4 pb-5 sm:px-6" method="POST" action="{{ route('superadmin.penugasan.update', $kelas) }}">
            @csrf
            @method('PATCH')

            @if ($errors->any())
                <p class="form-error" role="alert">{{ $errors->first('asisten_ids') ?: $errors->first('asisten_ids.*') ?: 'Periksa pilihan Asprak sebelum menyimpan.' }}</p>
            @endif

            @if ($assistants->isNotEmpty())
                <fieldset class="min-w-0">
                    <legend class="text-sm font-semibold">Asprak tersedia</legend>
                    <div class="mt-3 max-h-80 overflow-auto rounded-lg border border-slate-200">
                        @foreach ($assistants as $assistant)
                            <label class="flex min-h-12 cursor-pointer items-start gap-3 border-b border-slate-200 px-3 py-2 text-sm last:border-b-0 hover:bg-slate-50">
                                <input class="mt-1 size-4 shrink-0 accent-blue-700" type="checkbox" name="asisten_ids[]" value="{{ $assistant->id }}"
                                    @checked(in_array((string) $assistant->id, $selectedAssistantIds, true))>
                                <span class="min-w-0 wrap-anywhere">
                                    <strong class="block">{{ $assistant->name }}</strong>
                                    <small class="block text-slate-600">{{ $assistant->email }} · {{ $assistant->kelas_aktif_count }} kelas aktif</small>
                                </span>
                            </label>
                        @endforeach
                    </div>
                </fieldset>
            @else
                <p class="admin-empty">Belum ada akun Asprak aktif. Aslab perlu membuat atau mengaktifkan akun Asprak sebelum penugasan.</p>
            @endif

            @php($oldAssignments = $kelas->asisten->filter(fn ($assistant) => ! $assistant->is_active || $assistant->role !== \App\Enums\UserRole::Asprak))
            @if ($oldAssignments->isNotEmpty())
                <div class="border-t border-slate-200 pt-3">
                    <h3 class="text-sm font-semibold">Penugasan lama</h3>
                    <p class="admin-field-hint">Akun berikut sudah tidak aktif sebagai Asprak dan akan dilepas saat penugasan disimpan.</p>
                    <ul class="mt-2 space-y-1 text-sm" role="list">
                        @foreach ($oldAssignments as $assistant)
                            <li>{{ $assistant->name }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div class="flex flex-wrap justify-end gap-2">
                <a class="button button--soft" href="{{ route('superadmin.penugasan.index') }}">Batal</a>
                <button class="button button--dark" type="submit">Simpan penugasan</button>
            </div>
        </form>
    </section>
@endsection
