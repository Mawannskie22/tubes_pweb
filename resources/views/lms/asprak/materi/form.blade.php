@extends('lms.layouts.app', [
    'role' => 'asprak',
    'page' => 'materi',
    'title' => $material ? 'Edit materi' : 'Tambah materi',
    'subtitle' => 'Unggah PDF dan pilih status publikasinya.',
    'showClassContext' => false,
])

{{-- [FITUR: MATERI] Form unggah dan edit materi. SaveClassContent::materi mengelola berkasnya. --}}
@section('content')
    @php
        $titleValue = old('judul', $material?->judul);
        $description = old('deskripsi', $material?->deskripsi);
    @endphp

    <section class="panel max-w-3xl" aria-labelledby="material-details-heading">
        <div class="section-heading"><h2 id="material-details-heading">Detail materi</h2></div>
        <form class="grid gap-5" method="POST" enctype="multipart/form-data" action="{{ $material ? route('asprak.materi.update', $material) : route('asprak.materi.store') }}">
            @csrf
            @if ($material)
                @method('PATCH')
            @endif
            @if ($errors->any())
                <p class="form-error" role="alert">Periksa kolom yang ditandai sebelum menyimpan.</p>
            @endif

            @include('lms.asprak.partials.class-fields', ['record' => $material, 'classes' => $classes])

            <div class="grid gap-1.5">
                <label class="text-sm font-semibold" for="material-title">Judul materi</label>
                <input class="input" id="material-title" name="judul" value="{{ is_string($titleValue) ? $titleValue : '' }}" maxlength="150" required
                    @error('judul') aria-invalid="true" aria-describedby="material-title-error" @enderror>
                @error('judul')<p class="text-sm text-red-800" id="material-title-error">{{ $message }}</p>@enderror
            </div>
            <div class="grid gap-1.5">
                <label class="text-sm font-semibold" for="material-description">Deskripsi (opsional)</label>
                <textarea class="input" id="material-description" name="deskripsi" rows="4" maxlength="5000"
                    @error('deskripsi') aria-invalid="true" aria-describedby="material-description-error" @enderror>{{ is_string($description) ? $description : '' }}</textarea>
                @error('deskripsi')<p class="text-sm text-red-800" id="material-description-error">{{ $message }}</p>@enderror
            </div>
            <div class="grid gap-1.5">
                <label class="text-sm font-semibold" for="material-file">{{ $material ? 'Ganti PDF (opsional)' : 'File PDF' }}</label>
                <input class="input" id="material-file" name="file" type="file" accept=".pdf,application/pdf" @required(! $material)
                    aria-describedby="material-file-hint{{ $errors->has('file') ? ' material-file-error' : '' }}"
                    @error('file') aria-invalid="true" @enderror>
                <p class="text-xs text-slate-600" id="material-file-hint">PDF maksimal {{ number_format($uploadLimit, 0, ',', '.') }} KB.</p>
                @error('file')<p class="text-sm text-red-800" id="material-file-error">{{ $message }}</p>@enderror
            </div>

            <div class="flex flex-wrap justify-end gap-2">
                <a class="button button--soft" href="{{ route('asprak.materi.index') }}">Kembali</a>
                <button class="button button--dark disabled:opacity-50" type="submit" @disabled($classes->isEmpty())>Simpan materi</button>
            </div>
        </form>
    </section>
@endsection
