document.querySelectorAll('[data-password-toggle]').forEach((button) => {
    const input = document.getElementById(button.dataset.passwordToggle);

    button.addEventListener('click', () => {
        const reveal = input.type === 'password';
        input.type = reveal ? 'text' : 'password';
        button.classList.toggle('is-revealed', reveal);
        button.setAttribute('aria-label', reveal ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi');
    });
});

document.querySelectorAll('[data-modal-open]').forEach((button) => {
    button.addEventListener('click', () => {
        document.getElementById(button.dataset.modalOpen)?.showModal();
    });
});

document.querySelectorAll('dialog').forEach((dialog) => {
    dialog.querySelectorAll('[data-modal-close]').forEach((button) => {
        button.addEventListener('click', () => dialog.close());
    });

    dialog.addEventListener('click', (event) => {
        if (event.target === dialog) {
            dialog.close();
        }
    });

    if (dialog.hasAttribute('data-autoopen')) {
        dialog.showModal();
        dialog.querySelector('[aria-invalid="true"]')?.focus();
    }
});

document.querySelectorAll('[data-table-search]').forEach((input) => {
    const table = document.getElementById(input.dataset.tableSearch);
    if (!table) {
        return;
    }

    const rows = table.querySelectorAll('tbody tr:not([data-search-empty])');
    const emptyRow = table.querySelector('[data-search-empty]');
    const status = document.querySelector(`[data-table-status="${table.id}"]`);

    const filterRows = () => {
        const search = input.value.trim().toLocaleLowerCase('id');
        let matchedRows = 0;

        rows.forEach((row) => {
            row.hidden = !row.textContent.toLocaleLowerCase('id').includes(search);
            matchedRows += Number(!row.hidden);
        });

        if (emptyRow) {
            emptyRow.hidden = matchedRows > 0;
        }

        if (status) {
            status.textContent = matchedRows > 0 ? `${matchedRows} hasil ditampilkan.` : emptyRow?.textContent.trim() ?? 'Tidak ada hasil.';
        }
    };

    input.addEventListener('input', filterRows);
    if (input.value) {
        filterRows();
    }
});

document.querySelectorAll('[data-class-weights]').forEach((group) => {
    const fields = [...group.querySelectorAll('input[type="number"]')];
    const output = group.querySelector('[data-weight-total]');

    const updateTotal = () => {
        const total = fields.reduce((sum, field) => sum + (field.valueAsNumber || 0), 0);
        output.textContent = `Total bobot ${total}%`;
    };

    group.addEventListener('input', updateTotal);
    updateTotal();
    output.hidden = false;
});

// [FITUR: NAVIGASI] Gunakan sidebar yang sama untuk menu desktop dan dialog pada ponsel.
const navigation = document.querySelector('#navigation');
const toggle = document.querySelector('.menu-toggle');
const profile = document.querySelector('.profile');

if (navigation && toggle) {
    const drawer = document.querySelector('.drawer');
    const mobile = matchMedia('(max-width: 900px)');
    const shell = navigation.parentElement;
    navigation.querySelector('.drawer-close').addEventListener('click', () => drawer.close());
    const syncNavigation = () => {
        if (drawer.open) drawer.close();
        if (mobile.matches) drawer.append(navigation);
        else shell.prepend(navigation);
        toggle.setAttribute('aria-expanded', String(!mobile.matches && !shell.classList.contains('compact')));
    };
    syncNavigation();
    mobile.addEventListener('change', syncNavigation);
    drawer.addEventListener('close', () => {
        if (mobile.matches) toggle.setAttribute('aria-expanded', 'false');
    });
    toggle.addEventListener('click', () => {
        if (mobile.matches) {
            drawer.showModal();
            toggle.setAttribute('aria-expanded', 'true');
            navigation.querySelector('[aria-current]')?.focus();
        } else {
            toggle.setAttribute('aria-expanded', String(!shell.classList.toggle('compact')));
        }
    });
    document.addEventListener('keydown', event => {
        if (event.key === 'Escape' && profile?.open) {
            profile.open = false;
            profile.querySelector('summary').focus();
        }
    });
    document.addEventListener('click', event => {
        if (profile?.open && !profile.contains(event.target)) profile.open = false;
    });
}

document.querySelectorAll('.table-wrap').forEach(wrapper => {
    const hint = wrapper.previousElementSibling;
    const updateOverflow = () => {
        const scrollable = wrapper.scrollWidth > wrapper.clientWidth;
        wrapper.tabIndex = scrollable ? 0 : -1;
        if (hint?.classList.contains('admin-scroll-hint')) hint.hidden = !scrollable;
    };
    const observer = new ResizeObserver(updateOverflow);
    observer.observe(wrapper);
    const table = wrapper.querySelector('table');
    if (table) observer.observe(table);
    updateOverflow();
    if (!wrapper.hasAttribute('aria-labelledby')) {
        wrapper.setAttribute('role', 'region');
        wrapper.setAttribute('aria-label', wrapper.closest('section')?.querySelector('h2')?.textContent || 'Tabel data');
    }
});

// [FITUR: KUIS] Hitung jawaban terisi dan minta konfirmasi sebelum mengirim formulir.
document.querySelectorAll('.quiz-attempt').forEach(quiz => {
    const progress = quiz.querySelector('progress');
    const questions = [...quiz.querySelectorAll('fieldset')];
    const links = [...quiz.querySelectorAll('.question-map a')];
    const form = quiz.querySelector('form');
    const dialog = quiz.querySelector('dialog');
    form.addEventListener('submit', event => {
        if (dialog.open) return;
        event.preventDefault();
        dialog.querySelector('[data-summary]').textContent = quiz.querySelector('.quiz-progress output').textContent + '.';
        dialog.showModal();
    });
    dialog.querySelector('[data-confirm]').addEventListener('click', () => {
        form.requestSubmit();
        dialog.close();
    });
    const updateProgress = () => {
        questions.forEach((question, index) => {
            const answered = !!question.querySelector(':checked');
            links[index].classList.toggle('answered', answered);
            links[index].ariaLabel = 'Soal ' + (index + 1) + (answered ? ', terjawab' : ', belum terjawab');
        });
        progress.value = quiz.querySelectorAll('input[type=radio]:checked').length;
        quiz.querySelector('.quiz-progress output').textContent = progress.value + ' dari ' + progress.max + ' soal terjawab';
    };
    quiz.addEventListener('change', updateProgress);
    updateProgress();
    const deadline = quiz.querySelector('[data-quiz-deadline]');
    // [FITUR: KUIS] Hitung mundur hanya untuk tampilan. CompleteQuizAttempt memeriksa waktu di server.
    const countdown = quiz.querySelector('[data-quiz-countdown]');
    if (deadline && countdown) {
        const expiresAt = new Date(deadline.dateTime).getTime();
        const updateCountdown = () => {
            const secondsLeft = Math.max(0, Math.ceil((expiresAt - Date.now()) / 1000));
            const minutes = Math.floor(secondsLeft / 60);
            const seconds = String(secondsLeft % 60).padStart(2, '0');
            countdown.textContent = secondsLeft ? `${minutes}:${seconds} tersisa` : 'Waktu pengerjaan habis';
            countdown.classList.toggle('is-urgent', secondsLeft <= 300);
            if (!secondsLeft) window.clearInterval(timer);
        };
        const timer = window.setInterval(updateCountdown, 1000);
        updateCountdown();
    }
});

document.addEventListener('submit', event => {
    const form = event.target;
    if (event.defaultPrevented || form.method !== 'post') return;
    if (form.getAttribute('aria-busy') === 'true') return event.preventDefault();
    form.setAttribute('aria-busy', 'true');
});
window.addEventListener('pageshow', () => {
    document.querySelectorAll('form[aria-busy]').forEach(form => form.removeAttribute('aria-busy'));
});

// [FITUR: JUDGE0] Ambil ulang halaman saat menunggu nilai. Ganti hanya panel hasil agar draf tetap utuh.
const waiting = document.querySelector('#review[data-waiting], #attempt-history:has([data-judge-status-url])');
if (waiting) {
    const refresh = async () => {
        if (!document.hidden && !document.querySelector('form[aria-busy]')) {
            try {
                const response = await fetch(location.href, { cache: 'no-store', redirect: 'error' });
                if (!response.ok) return;
                const html = new DOMParser().parseFromString(await response.text(), 'text/html');
                const next = html.getElementById(waiting.id);
                if (!next) return;
                if (next.textContent !== waiting.textContent) {
                    waiting.replaceChildren(...next.childNodes);
                }
                if (!next.hasAttribute('data-waiting') && !waiting.querySelector('[data-judge-status-url]')) {
                    waiting.removeAttribute('data-waiting');
                    return;
                }
            } catch {
                // A transient network failure leaves the last known status visible.
            }
        }
        window.setTimeout(refresh, 8000);
    };
    window.setTimeout(refresh, 6000);
}

document.getElementById('enrollment-csv')?.addEventListener('change', event => {
    const file = event.target.files[0];
    document.getElementById('csv-info').textContent = file
        ? file.name + ' · ' + Math.ceil(file.size / 1024) + ' KB'
        : '';
});

document.querySelectorAll('.local-filter').forEach(filter => {
    const entries = [...filter.closest('.panel').querySelectorAll('[data-entry]')];
    if (entries.length < 2) return;
    filter.hidden = false;
    const input = filter.querySelector('input');
    const apply = () => {
        const query = input.value.trim().toLocaleLowerCase('id');
        for (const entry of entries) {
            entry.hidden = !entry.textContent.toLocaleLowerCase('id').includes(query);
        }
        filter.querySelector('output').textContent = query ? entries.filter(row => !row.hidden).length + ' hasil' : '';
    };
    input.addEventListener('input', apply);
    window.addEventListener('pageshow', apply);
});

document.addEventListener('click', event => {
    const wrap = event.target.closest('[data-wrap]');
    if (wrap) {
        const wrapped = wrap.closest('.source').classList.toggle('wrapped');
        wrap.setAttribute('aria-pressed', String(wrapped));
    }
});

// [FITUR: KUIS] Tambahkan soal dari template Blade dengan indeks baru agar nama input tidak bertabrakan.
const questions = document.querySelector('#quiz-questions');
if (questions) {
    const add = document.querySelector('#add-question');
    const syncQuestions = () => {
        const count = questions.children.length;
        add.disabled = count >= 20;
        document.querySelector('#quiz-count').textContent = count + ' dari 20 soal';
        document.querySelector('#quiz-points').textContent = [...questions.querySelectorAll('input[name$="[poin]"]')]
            .reduce((total, field) => total + (field.valueAsNumber || 0), 0) + ' poin total';
        [...questions.children].forEach((question, index) => {
            question.querySelector('h3').textContent = 'Soal ' + (index + 1);
            const remove = question.querySelector('[data-remove-question]');
            remove.disabled = count === 1;
            remove.setAttribute('aria-label', 'Hapus soal ' + (index + 1));
        });
    };
    add.addEventListener('click', () => {
        const fields = [...questions.querySelectorAll('[name^="soal["]')];
        const index = Math.max(-1, ...fields.map(field => Number(field.name.match(/^soal\[(\d+)\]/)?.[1] ?? -1))) + 1;
        const template = document.querySelector('#question-template');
        questions.insertAdjacentHTML('beforeend', template.innerHTML.replaceAll('__INDEX__', String(index)));
        questions.lastElementChild.querySelector('textarea').focus();
        syncQuestions();
    });
    questions.addEventListener('click', event => {
        if (!event.target.closest('[data-remove-question]') || questions.children.length === 1) return;
        event.target.closest('[data-question-editor]').remove();
        syncQuestions();
    });
    questions.addEventListener('input', event => {
        if (event.target.matches('input[name$="[poin]"]')) syncQuestions();
    });
    syncQuestions();
}

// [FITUR: PENGUMPULAN] Nomor baris dan mode lebar membantu penulisan kode. Eksekusi terjadi di Judge0.
const editor = document.querySelector('#source-code');
if (editor) {
    const container = editor.closest('.editor');
    const lines = container.querySelector('.lines');
    const position = container.querySelector('.position');
    const expand = container.querySelector('[data-expand]');
    const syncScroll = () => { lines.scrollTop = editor.scrollTop; };
    const updateLines = () => {
        const count = editor.value.split('\n').length;
        if (lines.dataset.count !== String(count)) {
            lines.textContent = Array.from({length: count}, (_, i) => i + 1).join('\n');
            lines.dataset.count = String(count);
        }
        position.textContent = count + ' baris · ' + editor.value.length + ' / ' + editor.maxLength;
        syncScroll();
    };
    editor.addEventListener('input', updateLines);
    editor.addEventListener('scroll', syncScroll);
    window.addEventListener('pageshow', updateLines);
    expand.addEventListener('click', () => {
        const wide = editor.closest('.task-work').classList.toggle('wide');
        expand.setAttribute('aria-pressed', String(wide));
        expand.textContent = wide ? 'Perkecil' : 'Perluas';
        editor.focus({preventScroll: true});
        container.scrollIntoView({block: 'nearest'});
    });
    updateLines();
}
