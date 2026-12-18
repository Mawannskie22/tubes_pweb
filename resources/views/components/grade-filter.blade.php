@props(['classes', 'report', 'routeName'])
<form method="GET" action="{{ route($routeName) }}" class="flex flex-wrap items-end gap-3">
    <label class="grid gap-1 text-sm font-semibold">Kelas
        <select class="input" name="kelas" required>
            @foreach ($classes as $class)
                <option value="{{ $class->id }}" @selected($report && $report['kelas']->id === $class->id)>
                    {{ $class->mataKuliah->nama }} · {{ $class->kode }} · {{ $class->semester }} {{ $class->tahun_ajaran }}
                </option>
            @endforeach
        </select>
    </label>
    <button class="button button--dark" type="submit" @disabled($classes->isEmpty())>Tampilkan</button>
</form>
