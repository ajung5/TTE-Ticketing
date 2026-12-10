(() => {
    'use strict';
    const root = document.documentElement;
    const theme = document.getElementById('tte-error-theme');
    theme?.addEventListener('click', () => {
        const dark = root.dataset.theme !== 'dark';
        root.dataset.theme = dark ? 'dark' : 'light';
        theme.setAttribute('aria-label', dark ? 'Aktifkan tema terang' : 'Aktifkan tema gelap');
    });
    const copy = document.getElementById('tte-error-copy');
    const ref = document.getElementById('tte-error-reference');
    const feedback = document.getElementById('tte-error-feedback');
    copy?.addEventListener('click', async () => {
        try {
            await navigator.clipboard.writeText(ref.textContent);
            feedback.textContent = 'Kode referensi berhasil disalin.';
        } catch {
            const range = document.createRange();
            range.selectNodeContents(ref);
            window.getSelection()?.removeAllRanges();
            window.getSelection()?.addRange(range);
            feedback.textContent = 'Kode dipilih. Tekan Ctrl+C atau Cmd+C untuk menyalin.';
        }
    });
    // Navigate via GET only. Do not reload or replay a failed POST.
    const back = document.getElementById('tte-error-back');
    if (back && document.referrer) {
        try {
            const target = new URL(document.referrer);
            if (
                target.origin === location.origin &&
                !target.search &&
                !target.hash &&
                target.pathname !== location.pathname &&
                !target.pathname.startsWith('/errors/')
            ) {
                back.href = target.origin + target.pathname;
            }
        } catch {
            /* use safe fallback */
        }
    }
})();
