{{-- [FITUR: KELAS] Kelompokkan materi, tugas dan kuis menurut kelas yang dapat diakses akun. --}}
<section class="panel classroom" id="kelas">
    <div class="section-heading">
        <h2>{{ $teaching ? 'Kelas yang diajar' : 'Kelas saya' }}</h2>
        <a class="text-link" href="{{ route($teaching ? 'asprak.rekap.index' : 'praktikan.nilai.index') }}">Rekap nilai</a>
    </div>
    @forelse ($classes as $course)
        <details name="classrooms" @if ($loop->first) open @endif>
            <summary><strong>{{ $course->mataKuliah->nama }}</strong> · {{ $course->kode }} <small>{{ $course->semester }} {{ $course->tahun_ajaran }}</small></summary>
            <p>Asisten Praktikum · {{ $course->asisten->pluck('name')->join(', ') ?: 'Belum ditugaskan' }}</p>
            <a class="text-link" href="{{ route($teaching ? 'asprak.rekap.index' : 'praktikan.nilai.index', ['kelas' => $course->id]) }}">
                {{ $teaching ? 'Peserta dan nilai kelas' : 'Nilai dan umpan balik' }}
            </a>
            <div class="resources">
                @foreach (['materi' => $materials, 'tugas' => $tasks, 'kuis' => $quizzes] as $type => $items)
                    <section>
                        <h3><span class="nav-icon" aria-hidden="true">@include('lms.partials.navigation-icon', ['name' => $type])</span>{{ ['materi' => 'Materi terbaru', 'tugas' => 'Tugas aktif', 'kuis' => 'Jadwal kuis'][$type] }}</h3>
                        @forelse ($items->where('kelas_praktikum_id', $course->id)->take(3) as $item)
                            @php
                                $url = match (true) {
                                    $type === 'kuis' => route($role.'.kuis.index').'#quiz-'.$item->id,
                                    $teaching => route('asprak.'.$type.'.index').'#'.($type === 'tugas' ? 'task' : $type).'-'.$item->id,
                                    $type === 'materi' => route('praktikan.materi.download', $item),
                                    default => route('praktikan.tugas.show', $item),
                                };
                            @endphp
                            <a class="text-link" href="{{ $url }}">{{ $item->judul }}</a>
                            <small>{{ ($item->tenggat_at ?? $item->mulai_at ?? $item->published_at)->timezone('Asia/Jakarta')->format('d/m/Y H:i') }} WIB</small>
                        @empty
                            <small>Belum ada {{ $type }}.</small>
                        @endforelse
                    </section>
                @endforeach
            </div>
        </details>
    @empty
        <x-empty>Belum ada kelas untuk akun ini.</x-empty>
    @endforelse
</section>
