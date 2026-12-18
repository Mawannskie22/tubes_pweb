@php
    $code = old('kode', $course?->kode);
    $name = old('nama', $course?->nama);
    $credits = old('sks', $course?->sks ?? 3);
    $semester = old('semester', $course?->semester ?? 'Ganjil');
@endphp

<div class="grid gap-4">
    <div class="grid gap-4 sm:grid-cols-2">
        <div class="grid content-start gap-1.5">
            <label class="text-sm font-semibold" for="mk-kode">Kode</label>
            <input class="input" id="mk-kode" name="kode" value="{{ is_string($code) ? $code : '' }}" placeholder="PW-201" maxlength="20" required
                @error('kode') aria-invalid="true" aria-describedby="mk-kode-error" @enderror
                @if ($course === null) autofocus @endif>
            @error('kode')
                <p class="admin-field-error" id="mk-kode-error">{{ $message }}</p>
            @enderror
        </div>
        <div class="grid content-start gap-1.5">
            <label class="text-sm font-semibold" for="mk-sks">SKS</label>
            <input class="input" id="mk-sks" name="sks" type="number" min="1" max="6" value="{{ is_scalar($credits) ? $credits : '' }}" required
                aria-describedby="mk-sks-hint{{ $errors->has('sks') ? ' mk-sks-error' : '' }}"
                @error('sks') aria-invalid="true" @enderror>
            <p class="admin-field-hint" id="mk-sks-hint">Antara 1 dan 6 SKS.</p>
            @error('sks')
                <p class="admin-field-error" id="mk-sks-error">{{ $message }}</p>
            @enderror
        </div>
    </div>

    <div class="grid gap-1.5">
        <label class="text-sm font-semibold" for="mk-nama">Nama mata kuliah</label>
        <input class="input" id="mk-nama" name="nama" value="{{ is_string($name) ? $name : '' }}" placeholder="Pemrograman Web" maxlength="120" required
            @error('nama') aria-invalid="true" aria-describedby="mk-nama-error" @enderror>
        @error('nama')
            <p class="admin-field-error" id="mk-nama-error">{{ $message }}</p>
        @enderror
    </div>

    <div class="grid gap-1.5">
        <label class="text-sm font-semibold" for="mk-semester">Semester</label>
        <select class="input" id="mk-semester" name="semester" required
            @error('semester') aria-invalid="true" aria-describedby="mk-semester-error" @enderror>
            <option value="Ganjil" @selected($semester === 'Ganjil')>Ganjil</option>
            <option value="Genap" @selected($semester === 'Genap')>Genap</option>
        </select>
        @error('semester')
            <p class="admin-field-error" id="mk-semester-error">{{ $message }}</p>
        @enderror
    </div>
</div>
