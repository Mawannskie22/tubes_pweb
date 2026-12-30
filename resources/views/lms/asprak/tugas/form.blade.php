@extends('lms.layouts.app', [
    'role' => 'asprak',
    'page' => 'tugas',
    'title' => $task ? 'Edit tugas' : 'Buat tugas',
    'subtitle' => 'Atur instruksi, tenggat, dan status publikasi tugas.',
    'showClassContext' => false,
])

{{-- [FITUR: TUGAS] Tipe pengumpulan menentukan apakah bagian test case perlu ditampilkan. --}}
@section('content')
    @php
        $titleValue = old('judul', $task?->judul);
        $instructions = old('deskripsi', $task?->deskripsi);
        $deadline = old('tenggat', $task?->tenggat_at->timezone(\App\Models\TugasPraktikum::DEADLINE_TIMEZONE)->format('Y-m-d\TH:i'));
        $testCases = old('test_cases', $task?->testCases->map(fn ($case) => ['stdin' => $case->stdin, 'expected_output' => $case->expected_output, 'poin' => $case->poin, 'is_sample' => (int) $case->is_sample])->all() ?? [
            ['stdin' => '', 'expected_output' => '', 'poin' => 10, 'is_sample' => 1],
            ['stdin' => '', 'expected_output' => '', 'poin' => 10, 'is_sample' => 0],
        ]);
    @endphp

    <section class="panel max-w-3xl" aria-labelledby="task-details-heading">
        <div class="section-heading"><h2 id="task-details-heading">Detail tugas</h2></div>
        <form class="grid gap-5" method="POST" action="{{ $task ? route('asprak.tugas.update', $task) : route('asprak.tugas.store') }}">
            @csrf
            @if ($task)
                @method('PATCH')
            @endif
            @if ($errors->any())
                <p class="form-error" role="alert">Periksa kolom yang ditandai sebelum menyimpan.</p>
            @endif

            @include('lms.asprak.partials.class-fields', ['record' => $task, 'classes' => $classes])

            <div class="grid gap-1.5">
                <label class="text-sm font-semibold" for="task-title">Judul tugas</label>
                <input class="input" id="task-title" name="judul" value="{{ is_string($titleValue) ? $titleValue : '' }}" maxlength="150" required
                    @error('judul') aria-invalid="true" aria-describedby="task-title-error" @enderror>
                @error('judul')<p class="text-sm text-red-800" id="task-title-error">{{ $message }}</p>@enderror
            </div>
            <div class="grid gap-1.5">
                <label class="text-sm font-semibold" for="task-instructions">Instruksi</label>
                <textarea class="input" id="task-instructions" name="deskripsi" rows="6" maxlength="10000" required
                    @error('deskripsi') aria-invalid="true" aria-describedby="task-instructions-error" @enderror>{{ is_string($instructions) ? $instructions : '' }}</textarea>
                @error('deskripsi')<p class="text-sm text-red-800" id="task-instructions-error">{{ $message }}</p>@enderror
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <div class="grid content-start gap-1.5">
                    <label class="text-sm font-semibold" for="task-kind">Jenis tugas</label>
                    <select class="input" id="task-kind" name="jenis" required
                        @error('jenis') aria-invalid="true" aria-describedby="task-kind-error" @enderror>
                        <option value="TP" @selected(old('jenis', $task?->jenis ?? 'TP') === 'TP')>Tugas Praktikum (TP)</option>
                        <option value="TR" @selected(old('jenis', $task?->jenis) === 'TR')>Tugas Rumah (TR)</option>
                    </select>
                    @error('jenis')<p class="text-sm text-red-800" id="task-kind-error">{{ $message }}</p>@enderror
                </div>
                <div class="grid content-start gap-1.5">
                    <label class="text-sm font-semibold" for="task-submission-type">Tipe pengumpulan</label>
                    <select class="input" id="task-submission-type" name="tipe_pengumpulan" required
                        @error('tipe_pengumpulan') aria-invalid="true" aria-describedby="task-submission-type-error" @enderror>
                        <option value="repository" @selected(old('tipe_pengumpulan', $task?->tipe_pengumpulan ?? 'repository') === 'repository')>Tautan repository</option>
                        <option value="berkas" @selected(old('tipe_pengumpulan', $task?->tipe_pengumpulan) === 'berkas')>Berkas</option>
                        <option value="kode" @selected(old('tipe_pengumpulan', $task?->tipe_pengumpulan) === 'kode')>Kode algoritma</option>
                    </select>
                    @error('tipe_pengumpulan')<p class="text-sm text-red-800" id="task-submission-type-error">{{ $message }}</p>@enderror
                    <p class="field-hint">Mode kode: Algoritma Pemrograman memakai Go; Struktur Data memakai C++.</p>
                </div>
                <div class="grid content-start gap-1.5">
                    <label class="text-sm font-semibold" for="task-deadline">Tenggat (WIB)</label>
                    <input class="input" id="task-deadline" name="tenggat" type="datetime-local" value="{{ is_string($deadline) ? $deadline : '' }}" required
                        @error('tenggat') aria-invalid="true" aria-describedby="task-deadline-error" @enderror>
                    @error('tenggat')<p class="text-sm text-red-800" id="task-deadline-error">{{ $message }}</p>@enderror
                </div>
            </div>

            <section class="grid gap-4 rounded-xl border border-slate-200 p-4" id="algorithm-case-section" aria-labelledby="algorithm-case-heading" @if (old('tipe_pengumpulan', $task?->tipe_pengumpulan ?? 'repository') !== 'kode') hidden @endif>
                <div><h3 class="font-semibold" id="algorithm-case-heading">Test case algoritma</h3><p class="text-sm text-slate-600">Program membaca input teks dan menulis hasil ke standard output. Minimal satu test case tersembunyi saat diterbitkan. Maksimal 8 test case.</p></div>
                <div class="grid gap-4" id="algorithm-cases">
                    @foreach ($testCases as $index => $case)
                        @include('lms.asprak.tugas.test-case', ['index' => $index, 'case' => $case])
                    @endforeach
                </div>
                <output id="case-total" class="meta" aria-live="polite"></output>
                <button class="button button--soft justify-self-start" id="add-algorithm-case" type="button">Tambah test case</button>
            </section>

            <div class="flex flex-wrap justify-end gap-2">
                <a class="button button--soft" href="{{ route('asprak.tugas.index') }}">Kembali</a>
                <button class="button button--dark disabled:opacity-50" type="submit" @disabled($classes->isEmpty())>Simpan tugas</button>
            </div>
        </form>
    </section>
    <template id="algorithm-case-template">@include('lms.asprak.tugas.test-case', ['index' => '__INDEX__', 'case' => ['stdin' => '', 'expected_output' => '', 'poin' => 10, 'is_sample' => 0]])</template>
    @push('scripts')
        <script>
            const taskType = document.getElementById('task-submission-type');
            const caseSection = document.getElementById('algorithm-case-section');
            const caseList = document.getElementById('algorithm-cases');
            const syncCases = () => {
                const enabled = taskType.value === 'kode';
                caseSection.hidden = !enabled;
                caseSection.style.display = enabled ? '' : 'none';
                caseSection.querySelectorAll('input, textarea, select, button').forEach(element => { element.disabled = !enabled; });
            };
            taskType?.addEventListener('change', syncCases);
            document.getElementById('add-algorithm-case')?.addEventListener('click', () => {
                if (caseList.children.length >= 8) return;
                const ids = Array.from(caseList.querySelectorAll('[name^="test_cases["]')).map(element => Number(element.name.match(/^test_cases\[(\d+)\]/)?.[1] ?? -1));
                caseList.insertAdjacentHTML('beforeend', document.getElementById('algorithm-case-template').innerHTML.replaceAll('__INDEX__', String(Math.max(-1, ...ids) + 1)));
            });
            caseList?.addEventListener('click', event => { if (event.target.matches('[data-remove-case]') && caseList.children.length > 1) event.target.closest('[data-test-case]').remove(); });
            const updateCases = () => {
                const cases = [...caseList.children];
                const points = cases.reduce((sum, row) => sum + (row.querySelector('input[type=number]').valueAsNumber || 0), 0);
                document.getElementById('case-total').textContent = cases.length + ' test case · ' + points + ' poin';
                cases.forEach((row, index) => {
                    const sample = row.querySelector('select').value === '1';
                    row.dataset.visibility = sample ? 'sample' : 'hidden';
                    row.querySelector('[data-case-label]').textContent = 'Test case ' + (index + 1) + (sample ? ' · Contoh publik' : ' · Tersembunyi');
                    row.querySelector('[data-remove-case]').disabled = cases.length === 1;
                });
                document.getElementById('add-algorithm-case').disabled = cases.length >= 8;
            };
            new MutationObserver(updateCases).observe(caseList, { childList: true });
            caseList.addEventListener('input', updateCases);
            taskType.addEventListener('change', updateCases);
            syncCases();
            updateCases();
        </script>
    @endpush
@endsection
