@php($upcoming = $tasks)
@section('priority')
    <div class="workload">
        @foreach (['kelas' => [$classes, 'Kelas yang diajar', '#kelas'], 'tugas' => [$tasks, 'Tugas aktif', route('asprak.tugas.index')], 'kuis' => [$quizzes, 'Kuis terjadwal', route('asprak.kuis.index')]] as $icon => [$items, $label, $url])
            <a href="{{ $url }}">
                <span class="nav-icon" aria-hidden="true">@include('lms.partials.navigation-icon', ['name' => $icon])</span>
                <strong>{{ $items->count() }}</strong>{{ $label }}
            </a>
        @endforeach
    </div>
@endsection
@include('lms.partials.activity')
