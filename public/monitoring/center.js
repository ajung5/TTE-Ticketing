(() => {
    'use strict';
    const root = document.querySelector('.tte-monitor');
    if (!root) return;
    const dialog = document.getElementById('tte-monitor-dialog');
    const fields = document.getElementById('tte-monitor-detail-fields');
    const feedback = document.getElementById('tte-monitor-feedback');
    let timer;
    root.addEventListener('click', async event => {
        const detail = event.target.closest('[data-monitor-detail]');
        if (detail && dialog && fields) {
            fields.replaceChildren();
            for (const cell of detail.closest('tr').querySelectorAll('[data-monitor-label]')) {
                const dt = document.createElement('dt');
                const dd = document.createElement('dd');
                dt.textContent = cell.dataset.monitorLabel;
                dd.textContent = cell.textContent.trim();
                fields.append(dt, dd);
            }
            dialog.showModal();
        }
        if (event.target.closest('[data-monitor-close]')) dialog?.close();
        const copy = event.target.closest('[data-monitor-copy]');
        if (copy) {
            try {
                await navigator.clipboard.writeText(copy.dataset.monitorCopy);
                feedback.textContent = 'Request ID disalin.';
            } catch {
                feedback.textContent = 'Clipboard tidak tersedia. Salin ID secara manual.';
            }
            feedback.hidden = false;
            clearTimeout(timer);
            timer = setTimeout(() => { feedback.hidden = true; }, 3500);
        }
    });
})();
