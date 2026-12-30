{{-- [FITUR: TEST CASE] Satu kasus berisi input, output acuan, poin dan visibilitas untuk Praktikan. --}}
<div class="grid gap-3 rounded-xl border border-slate-200 p-4" data-test-case data-visibility="{{ (string) ($case['is_sample'] ?? 0) === '1' ? 'sample' : 'hidden' }}">
    <div class="flex items-center justify-between"><strong class="text-sm" data-case-label>Test case {{ is_numeric($index) ? $index + 1 : 'baru' }}</strong><button class="text-link" type="button" data-remove-case>Hapus</button></div>
    <div class="grid gap-3 sm:grid-cols-2">
        <label class="grid gap-1 text-sm font-semibold">Input (boleh kosong)<textarea class="input font-mono" name="test_cases[{{ $index }}][stdin]" rows="3" maxlength="2000">{{ $case['stdin'] ?? '' }}</textarea></label>
        <label class="grid gap-1 text-sm font-semibold">Output yang diharapkan<textarea class="input font-mono" name="test_cases[{{ $index }}][expected_output]" rows="3" maxlength="2000" required>{{ $case['expected_output'] ?? '' }}</textarea></label>
    </div>
    <div class="grid gap-3 sm:grid-cols-2">
        <label class="grid gap-1 text-sm font-semibold">Bobot poin<input class="input" name="test_cases[{{ $index }}][poin]" type="number" min="1" max="100" value="{{ $case['poin'] ?? 10 }}" required></label>
        <label class="grid gap-1 text-sm font-semibold">Visibilitas<select class="input" name="test_cases[{{ $index }}][is_sample]" required><option value="1" @selected((string) ($case['is_sample'] ?? 0) === '1')>Contoh untuk Praktikan</option><option value="0" @selected((string) ($case['is_sample'] ?? 0) === '0')>Tersembunyi</option></select></label>
    </div>
</div>
