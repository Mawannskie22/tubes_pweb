document.querySelectorAll('.demo-action').forEach((button) => {
    button.addEventListener('click', () => {
        const toast = document.createElement('div');
        toast.className = 'toast';
        toast.setAttribute('role', 'status');
        toast.textContent = button.dataset.message || 'Fitur ini adalah pratinjau desain.';
        document.querySelector('.toast')?.remove();
        document.body.append(toast);
        window.setTimeout(() => toast.remove(), 3800);
    });
});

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
    }
});

document.querySelectorAll('[data-table-search]').forEach((input) => {
    input.addEventListener('input', () => {
        const table = document.getElementById(input.dataset.tableSearch);
        const search = input.value.trim().toLocaleLowerCase('id');
        table?.querySelectorAll('tbody tr').forEach((row) => {
            row.hidden = !row.textContent.toLocaleLowerCase('id').includes(search);
        });
    });
});

document.getElementById('export-csv')?.addEventListener('click', () => {
    const rows = [...document.querySelectorAll('#grade-table tr')];
    const csv = rows.map((row) => [...row.cells].map((cell) => `"${cell.textContent.trim().replaceAll('"', '""')}"`).join(',')).join('\r\n');
    const url = URL.createObjectURL(new Blob(['\ufeff', csv], { type: 'text/csv;charset=utf-8' }));
    const link = document.createElement('a');
    link.href = url;
    link.download = 'rekap-nilai-demo.csv';
    link.click();
    URL.revokeObjectURL(url);
});

const quizEditor = document.getElementById('quiz-editor');

if (quizEditor) {
    const storageKey = 'lms-labor-asprak-quiz-drafts-v1';
    const form = document.getElementById('quiz-draft-form');
    const questionList = document.getElementById('quiz-questions');
    const draftList = document.getElementById('quiz-draft-list');
    const saveStatus = document.getElementById('quiz-save-status');
    const fields = ['title', 'class', 'schedule', 'end', 'duration'];
    const blankQuestion = () => ({ text: '', points: '10', options: ['', '', '', ''], correct: '0' });
    const blankDraft = () => ({ id: crypto.randomUUID(), title: '', class: 'Pemrograman Web · 24-04', schedule: '', end: '', duration: '30', questions: [], updatedAt: '' });
    let drafts;

    try {
        const stored = JSON.parse(localStorage.getItem(storageKey) || '[]');
        drafts = Array.isArray(stored) ? stored : [];
    } catch {
        drafts = [];
    }

    let current = drafts[0] || blankDraft();

    const showStatus = (message) => {
        saveStatus.textContent = message;
    };

    const renderHistory = () => {
        draftList.replaceChildren();

        if (drafts.length === 0) {
            const empty = document.createElement('p');
            empty.className = 'panel-note';
            empty.textContent = 'Belum ada draf kuis.';
            draftList.append(empty);
            return;
        }

        drafts.forEach((draft) => {
            const button = document.createElement('button');
            button.type = 'button';
            button.className = `quiz-draft-item${draft.id === current.id ? ' is-current' : ''}`;
            button.textContent = `${draft.title || 'Kuis tanpa judul'} · ${Array.isArray(draft.questions) ? draft.questions.length : 0} soal`;
            button.addEventListener('click', () => {
                current = draft;
                renderEditor();
                showStatus('Draf dibuka');
            });
            draftList.append(button);
        });
    };

    const saveDraft = () => {
        current.updatedAt = new Date().toISOString();
        drafts = [current, ...drafts.filter((draft) => draft.id !== current.id)];

        try {
            localStorage.setItem(storageKey, JSON.stringify(drafts));
            showStatus('Draf tersimpan di browser');
            renderHistory();
        } catch {
            showStatus('Gagal menyimpan draf di browser');
        }
    };

    const renderQuestions = () => {
        questionList.replaceChildren();
        current.questions.forEach((question, index) => {
            const card = document.createElement('div');
            card.className = 'quiz-question-card';
            card.innerHTML = `<div class="section-heading"><strong>Soal ${index + 1}</strong><button class="text-button quiz-remove-question" type="button" aria-label="Hapus soal ${index + 1}">Hapus soal</button></div>
                <label class="field-label">Pertanyaan</label><textarea class="input quiz-question-text" rows="3" placeholder="Tulis pertanyaan"></textarea>
                <label class="field-label">Poin</label><input class="input quiz-question-points" type="number" min="1" max="100" value="10">
                <p class="field-label">Pilihan jawaban</p><div class="quiz-option-fields"></div>
                <label class="field-label">Jawaban benar</label><select class="input quiz-question-correct"><option value="0">A</option><option value="1">B</option><option value="2">C</option><option value="3">D</option></select>`;
            card.querySelector('.quiz-question-text').value = question.text || '';
            card.querySelector('.quiz-question-points').value = question.points || '10';
            card.querySelector('.quiz-question-correct').value = question.correct || '0';
            const options = card.querySelector('.quiz-option-fields');
            ['A', 'B', 'C', 'D'].forEach((letter, optionIndex) => {
                const label = document.createElement('label');
                label.className = 'quiz-option-field';
                label.textContent = letter;
                const input = document.createElement('input');
                input.className = 'input quiz-question-option';
                input.type = 'text';
                input.placeholder = `Opsi ${letter}`;
                input.value = question.options?.[optionIndex] || '';
                label.append(input);
                options.append(label);
            });
            card.querySelector('.quiz-remove-question').addEventListener('click', () => {
                current.questions.splice(index, 1);
                renderQuestions();
                saveDraft();
            });
            card.addEventListener('input', () => {
                question.text = card.querySelector('.quiz-question-text').value;
                question.points = card.querySelector('.quiz-question-points').value;
                question.options = [...card.querySelectorAll('.quiz-question-option')].map((input) => input.value);
                question.correct = card.querySelector('.quiz-question-correct').value;
                saveDraft();
            });
            card.querySelector('.quiz-question-correct').addEventListener('change', () => {
                question.correct = card.querySelector('.quiz-question-correct').value;
                saveDraft();
            });
            questionList.append(card);
        });
        document.getElementById('quiz-question-count').textContent = `${current.questions.length} soal`;
    };

    const renderEditor = () => {
        fields.forEach((field) => {
            document.getElementById(`quiz-${field}`).value = current[field] || '';
        });
        renderQuestions();
        renderHistory();
    };

    fields.forEach((field) => {
        const input = document.getElementById(`quiz-${field}`);
        const update = () => {
            current[field] = input.value;
            saveDraft();
        };
        input.addEventListener('input', update);
        input.addEventListener('change', update);
    });

    form.addEventListener('submit', (event) => {
        event.preventDefault();
        saveDraft();
    });
    document.getElementById('quiz-add-question').addEventListener('click', () => {
        current.questions.push(blankQuestion());
        renderQuestions();
        saveDraft();
    });
    document.getElementById('quiz-new').addEventListener('click', () => {
        current = blankDraft();
        renderEditor();
        showStatus('Kuis baru');
    });

    if (!Array.isArray(current.questions)) {
        current.questions = [];
    }
    renderEditor();
    if (drafts.length > 0) {
        showStatus('Draf tersimpan di browser');
    }
}
