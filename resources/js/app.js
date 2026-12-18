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
