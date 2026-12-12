(function () {
    'use strict';
    const panel = document.getElementById('obs-panel');
    const dialog = document.getElementById('obs-dialog');
    const expand = document.getElementById('obs-expand');
    const csv = document.getElementById('obs-csv');
    if (dialog.showModal) {
        expand.hidden = false;
        expand.onclick = function () {
            if (dialog.open) return dialog.close();
            dialog.appendChild(panel);
            expand.textContent = 'Cerrar';
            dialog.showModal();
            expand.focus();
        };
        dialog.onclose = function () {
            dialog.before(panel);
            expand.textContent = 'Ampliar';
            expand.focus();
        };
    }

    // Exportar únicamente las celdas que ya pasaron el umbral de privacidad.
    csv.hidden = false;
    csv.onclick = function () {
        const lines = Array.from(panel.querySelectorAll('tr'), row =>
            Array.from(row.cells, cell => {
                let text = cell.textContent.trim().replace(/"/g, '""');
                if (/^[=+@-]/.test(text)) text = "'" + text;
                return '"' + text + '"';
            }).join(';')
        );
        const link = document.createElement('a');
        link.href = URL.createObjectURL(new Blob(['\ufeff' + lines.join('\r\n')], {type:'text/csv;charset=utf-8'}));
        link.download = 'observatorio.csv';
        link.click();
        setTimeout(() => URL.revokeObjectURL(link.href), 1000);
    };
})();
