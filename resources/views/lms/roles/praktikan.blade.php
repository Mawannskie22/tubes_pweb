@if ($page === 'dashboard')
    <section class="panel">
        <div class="section-heading">
            <div><h2>Tugas dan materi</h2><p>Konten yang sudah diterbitkan untuk kelas yang kamu ikuti.</p></div>
            <div class="flex flex-wrap gap-2"><a class="button button--dark" href="{{ route('praktikan.tugas.index') }}">Lihat tugas</a><a class="button button--soft" href="{{ route('praktikan.materi.index') }}">Lihat materi</a></div>
        </div>
    </section>
    <section class="panel"><div class="section-heading"><div><h2>Kuis kelas</h2><p>Lihat jadwal dan hasil kuis yang sudah diterbitkan.</p></div><a class="button button--soft" href="{{ route('praktikan.kuis.index') }}">Lihat kuis</a></div></section>
@endif
