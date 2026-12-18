<div class="activity-grid">
    <div class="stack">
        @yield('priority')
        <section class="panel reviews">
            <div class="section-heading">
                <h2>{{ $teaching ? 'Menunggu nilai' : 'Kiriman terbaru' }} @if ($teaching)<span class="count">{{ $workCount }}</span>@endif</h2>
                <a class="text-link" href="{{ route($teaching ? 'asprak.antrean.index' : 'praktikan.nilai.index') }}">{{ $teaching ? 'Antrean' : 'Nilai' }}</a>
            </div>
            @forelse ($recentWork as $item)
                <a class="record" href="{{ $teaching ? route('asprak.antrean.show', $item) : route('praktikan.tugas.show', $item->tugas) }}">
                    <div><strong>{{ $teaching ? $item->praktikan->name : $item->tugas->judul }}</strong>
                        <small>{{ $item->tugas->kelasPraktikum->kode }} · {{ $teaching ? $item->tugas->judul : 'Percobaan '.$item->attempt_number }}</small>
                    </div>
                    @if ($teaching)
                        <span>{{ $item->judge_status === 'error' ? 'Periksa kegagalan' : 'Periksa' }} →</span>
                    @else
                        <x-grade :submission="$item" />
                    @endif
                </a>
            @empty
                <x-empty>{{ $teaching ? 'Tidak ada kiriman yang menunggu nilai.' : 'Belum ada tugas yang kamu kirim.' }}</x-empty>
            @endforelse
        </section>
        @if ($recentWork->count() < 2 && $materials->isNotEmpty())
            <section class="panel">
                <div class="section-heading">
                    <h2>Materi terbaru</h2>
                    <a class="text-link" href="{{ route($role.'.materi.index') }}">Semua materi</a>
                </div>
                @foreach ($materials->take(2) as $file)
                    <a class="record" href="{{ $teaching ? route('asprak.materi.index').'#materi-'.$file->id : route('praktikan.materi.download', $file) }}">
                        <span class="nav-icon" aria-hidden="true">@include('lms.partials.navigation-icon', ['name' => 'materi'])</span>
                        <div>
                            <strong>{{ $file->judul }}</strong>
                            <small>{{ $file->kelasPraktikum->kode }} · {{ $file->published_at->timezone('Asia/Jakarta')->locale('id')->isoFormat('D MMM YYYY') }}</small>
                        </div>
                        <span>{{ $teaching ? 'Kelola' : 'Unduh' }}</span>
                    </a>
                @endforeach
            </section>
        @endif
    </div>
    <div class="schedule">
        <section class="panel agenda">
            <div class="section-heading">
                <h2>{{ $teaching ? 'Tenggat tugas' : 'Agenda tugas' }}</h2>
                <a class="text-link" href="{{ route($role.'.tugas.index') }}">Semua tugas</a>
            </div>
            @forelse ($upcoming->take(4) as $task)
                <a class="record" href="{{ $teaching ? route('asprak.tugas.index').'#task-'.$task->id : route('praktikan.tugas.show', $task) }}">
                    <time datetime="{{ $task->tenggat_at->toAtomString() }}">
                        {{ $task->tenggat_at->timezone('Asia/Jakarta')->format('d') }}
                        <small>{{ $task->tenggat_at->timezone('Asia/Jakarta')->locale('id')->isoFormat('MMM') }}</small>
                    </time>
                    <div><strong>{{ $task->judul }}</strong>
                        <small>{{ $task->kelasPraktikum->kode }} · {{ $task->tenggat_at->timezone('Asia/Jakarta')->format('H:i') }} WIB</small>
                    </div>
                    @unless ($teaching)<span>{{ $task->submissions_count ? 'Dikirim' : 'Kerjakan' }}</span>@endunless
                </a>
            @empty
                <x-empty>{{ $teaching ? 'Belum ada tenggat mendatang.' : 'Tidak ada tenggat lain.' }}</x-empty>
            @endforelse
        </section>
        <section class="panel">
            <div class="section-heading">
                <h2>Jadwal kuis</h2>
                <a class="text-link" href="{{ route($role.'.kuis.index') }}">Semua kuis</a>
            </div>
            @forelse ($quizzes->take(3) as $quiz)
                @php($live = $quiz->mulai_at->isPast())
                <a class="record" href="{{ route($role.'.kuis.index') }}#quiz-{{ $quiz->id }}">
                    <span class="nav-icon" aria-hidden="true">@include('lms.partials.navigation-icon', ['name' => 'kuis'])</span>
                    <div><strong>{{ $quiz->judul }}</strong>
                        <small>{{ $quiz->kelasPraktikum->kode }} · {{ $live ? 'Berakhir' : 'Mulai' }}
                        {{ ($live ? $quiz->selesai_at : $quiz->mulai_at)->timezone('Asia/Jakarta')->locale('id')->isoFormat('D MMM, HH.mm') }} WIB</small>
                    </div>
                </a>
            @empty
                <p class="meta">Belum ada jadwal kuis.</p>
            @endforelse
        </section>
    </div>
</div>
