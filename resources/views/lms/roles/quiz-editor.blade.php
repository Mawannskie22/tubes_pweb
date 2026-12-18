<div class="content-grid content-grid--wide" id="quiz-editor">
    <section class="panel">
        <div class="section-heading">
            <div><p class="eyebrow">DRAF KUIS</p><h2>Susun kuis</h2></div>
            <span class="badge badge--blue" id="quiz-save-status" role="status">Belum disimpan</span>
        </div>
        <form id="quiz-draft-form">
            <div class="form-grid">
                <div><label class="field-label" for="quiz-title">Judul kuis</label><input class="input" id="quiz-title" type="text" placeholder="Contoh: Kuis 05 · REST API" maxlength="120"></div>
                <div><label class="field-label" for="quiz-class">Kelas</label><select class="input" id="quiz-class"><option value="Pemrograman Web · 24-04">Pemrograman Web · 24-04</option></select></div>
                <div><label class="field-label" for="quiz-schedule">Jadwal mulai</label><input class="input" id="quiz-schedule" type="datetime-local"></div>
                <div><label class="field-label" for="quiz-end">Deadline</label><input class="input" id="quiz-end" type="datetime-local"></div>
                <div><label class="field-label" for="quiz-duration">Durasi (menit)</label><input class="input" id="quiz-duration" type="number" min="1" max="300" value="30"></div>
            </div>
            <div class="rule-strip"><strong>Maksimal 3 attempt</strong><span>Nilai tertinggi dipakai; attempt baru tidak tersedia setelah deadline.</span></div>
            <div class="quiz-editor-actions">
                <button class="button button--dark" type="submit">Simpan draf</button>
                <button class="button button--soft" type="button" id="quiz-new">+ Buat kuis baru</button>
            </div>
            <p class="panel-note">Draf tersimpan di browser ini. Buka lagi dari riwayat saat kembali ke halaman kuis.</p>
        </form>
        <div class="subsection">
            <div class="section-heading"><div><p class="eyebrow">RIWAYAT DRAF</p><h2>Kuis tersimpan</h2></div></div>
            <div id="quiz-draft-list" class="quiz-draft-list"></div>
        </div>
    </section>
    <aside class="panel">
        <div class="section-heading"><div><p class="eyebrow">DAFTAR SOAL</p><h2>Soal pilihan ganda</h2></div><span class="count-bubble" id="quiz-question-count">0 soal</span></div>
        <div id="quiz-questions"></div>
        <button class="button button--soft" type="button" id="quiz-add-question">+ Tambah soal</button>
    </aside>
</div>
