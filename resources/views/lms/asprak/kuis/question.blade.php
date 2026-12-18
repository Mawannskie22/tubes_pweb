<div class="rounded-xl border border-slate-200 p-4"><h3 class="mb-3 font-semibold">Soal {{ $loop->iteration ?? (is_numeric($index) ? $index + 1 : 'baru') }}</h3><div class="grid gap-3">
    <label>Pertanyaan<textarea class="input" name="soal[{{ $index }}][pertanyaan]" rows="2" required maxlength="2000">{{ $question['pertanyaan'] }}</textarea></label>
    <div class="grid gap-2 sm:grid-cols-2">@foreach (['A','B','C','D'] as $letter)<label>Opsi {{ $letter }}<input class="input" name="soal[{{ $index }}][opsi][{{ $letter }}]" value="{{ $question['opsi'][$letter] ?? '' }}" required maxlength="1000"></label>@endforeach</div>
    <label>Jawaban benar<select class="input" name="soal[{{ $index }}][kunci]">@foreach (['A','B','C','D'] as $letter)<option value="{{ $letter }}" @selected(($question['kunci'] ?? 'A') === $letter)>{{ $letter }}</option>@endforeach</select></label>
    <label>Poin<input class="input" type="number" name="soal[{{ $index }}][poin]" min="1" max="100" value="{{ $question['poin'] ?? 10 }}" required></label>
</div></div>
