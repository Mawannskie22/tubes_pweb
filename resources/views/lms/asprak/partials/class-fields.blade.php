@php
    $selected = old('kelas_praktikum_id');
    $published = old('published', (int) ($record?->published_at !== null));
@endphp

<div class="grid gap-4 sm:grid-cols-2">
    <div class="grid content-start gap-1.5">
        @if ($record)
            <span class="text-sm font-semibold">Kelas</span>
            @php($kelas = $classes->first())
            <p class="text-sm">{{ $kelas->mataKuliah->nama }} · {{ $kelas->kode }} · {{ $kelas->semester }} {{ $kelas->tahun_ajaran }}</p>
        @else
            <label class="text-sm font-semibold" for="content-class">Kelas</label>
            <select class="input" id="content-class" name="kelas_praktikum_id" required
                @error('kelas_praktikum_id') aria-invalid="true" aria-describedby="content-class-error" @enderror>
                <option value="">Pilih kelas</option>
                @foreach ($classes as $kelas)
                    <option value="{{ $kelas->id }}" @selected($selected == $kelas->id)>
                        {{ $kelas->mataKuliah->nama }} · {{ $kelas->kode }} · {{ $kelas->semester }} {{ $kelas->tahun_ajaran }}
                    </option>
                @endforeach
            </select>
            @if ($classes->isEmpty())
                <p class="field-hint">Belum ada kelas yang ditugaskan kepadamu.</p>
            @endif
        @endif
        @error('kelas_praktikum_id')
            <p class="text-sm text-red-800" id="content-class-error">{{ $message }}</p>
        @enderror
    </div>

    <div class="grid content-start gap-1.5">
        <label class="text-sm font-semibold" for="content-status">Status publikasi</label>
        <select class="input" id="content-status" name="published" required
            @error('published') aria-invalid="true" aria-describedby="content-status-error" @enderror>
            <option value="0" @selected(in_array($published, [0, '0', false], true))>Draft</option>
            <option value="1" @selected(in_array($published, [1, '1', true], true))>Terbit</option>
        </select>
        @error('published')
            <p class="text-sm text-red-800" id="content-status-error">{{ $message }}</p>
        @enderror
    </div>
</div>
