@foreach ($requests as $registration)
    <p class="flash-note">{{ $registration->kelasPraktikum->mataKuliah->nama }} · {{ $registration->kelasPraktikum->kode }} — {{ $registration->status->label() }}</p>
@endforeach
@php
    $next = $tasks->firstWhere('submissions_count', 0);
    $upcoming = $tasks->except($next ? [$next->id] : []);
@endphp
@section('priority')
    <section class="next-task">
        @if ($next)
            <p>Tenggat terdekat · {{ $next->kelasPraktikum->kode }}</p>
            <h2>{{ $next->judul }}</h2>
            <div>
                <time datetime="{{ $next->tenggat_at->toAtomString() }}">{{ $next->tenggat_at->timezone('Asia/Jakarta')->locale('id')->isoFormat('dddd, D MMMM · HH.mm') }} WIB</time>
                <a class="button" href="{{ route('praktikan.tugas.show', $next) }}">Buka tugas →</a>
            </div>
        @else
            <h2>Tidak ada tugas aktif yang belum dikirim.</h2>
            <a href="{{ route('praktikan.nilai.index') }}">Lihat nilai dan umpan balik →</a>
        @endif
    </section>
@endsection
@include('lms.partials.activity')
