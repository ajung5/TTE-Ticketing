/* TTE v6.17 consolidated asset: public/js/tte-app.js. Original module order preserved. */

/* ===== BEGIN public/js/tte-internal-refresh.js ===== */
/* TTE internal UI v47-v49. No business rules or network activity. */
(() => {
    'use strict';
    const root = document.querySelector('.tte-internal');
    if (!root) return;
    const sidebar = root.querySelector('.sidebar');
    const toggle = sidebar?.querySelector('[data-menu-toggle]');
    if (sidebar && toggle) {
        sidebar.classList.add('ui-menu-ready');
        const setOpen = (value) => {
            sidebar.classList.toggle('ui-menu-open', value);
            toggle.setAttribute('aria-expanded', String(value));
        };
        toggle.addEventListener('click', () =>
            setOpen(!sidebar.classList.contains('ui-menu-open')),
        );
        // Reset menu state when returning to desktop breakpoint.
        window.matchMedia('(min-width: 681px)').addEventListener('change', (e) => {
            if (e.matches) setOpen(false);
        });
    }

    const openDialog = (dialog, trigger) => {
        if (!dialog) return;
        if (typeof dialog.showModal === 'function') {
            if (!dialog.open) dialog.showModal();
        } else {
            dialog.setAttribute('open', '');
        }
        dialog.__returnFocus = trigger || null;
    };
    document.addEventListener('click', (e) => {
        const opener = e.target.closest('[data-open-dialog]');
        if (opener) {
            openDialog(document.getElementById(opener.dataset.openDialog), opener);
            return;
        }
        const closer = e.target.closest('[data-close-dialog]');
        if (closer) {
            const dialog = closer.closest('dialog');
            if (dialog)
                typeof dialog.close === 'function'
                    ? dialog.close()
                    : dialog.removeAttribute('open');
        }
    });
    for (const dialog of root.querySelectorAll('.tte-verifier-dialog')) {
        dialog.addEventListener('close', () => dialog.__returnFocus?.focus());
        if (dialog.hasAttribute('data-auto-open')) openDialog(dialog, null);
    }

    // Only one preset editor should be expanded, including browsers without details[name] grouping.
    const tokens = root.querySelector('#tte-token-guide .token-list');
    if (tokens) {
        for (const guide of root.querySelectorAll('.tte-preset-inline-guide')) {
            const showTokens = () => {
                if (!guide.open) return;
                guide
                    .querySelector('a[href="#tte-token-guide"]')
                    ?.replaceWith(tokens.cloneNode(true));
                guide.removeEventListener('toggle', showTokens);
            };
            guide.addEventListener('toggle', showTokens);
            showTokens();
        }
    }

    const presets = [...root.querySelectorAll('.tte-preset-detail')];
    for (const preset of presets) {
        preset.addEventListener('toggle', () => {
            if (preset.open)
                presets.forEach((other) => {
                    if (other !== preset) other.open = false;
                });
        });
    }
})();

/* TTE v51: persisted desktop sidebar toggle (independent from mobile menu). */
(() => {
    'use strict';
    const root = document.querySelector('.tte-internal');
    const toggle = root?.querySelector('[data-sidebar-toggle]');
    if (!root || !toggle) return;
    const storageKey = 'tte-sidebar-collapsed-v1';
    let collapsed = false;
    try {
        collapsed = window.localStorage.getItem(storageKey) === '1';
    } catch (_) {
        /* Storage can be unavailable in private browsing. */
    }
    const render = () => {
        root.classList.toggle('tte-sidebar-collapsed', collapsed);
        toggle.setAttribute('aria-pressed', String(collapsed));
        const label = collapsed ? 'Perbesar menu samping' : 'Perkecil menu samping';
        toggle.setAttribute('aria-label', label);
        toggle.setAttribute('title', label);
        // Accessible names remain as text in each link even when visually icon-only.
    };
    for (const link of root.querySelectorAll('.sidebar .nav-item')) {
        if (!link.hasAttribute('title')) link.title = link.textContent.trim().replace(/\s+/g, ' ');
    }
    const logout = root.querySelector('.sidebar-logout');
    if (logout && !logout.hasAttribute('title')) logout.title = 'Keluar Sistem';
    render();
    root.classList.add('tte-sidebar-ready');
    toggle.addEventListener('click', () => {
        collapsed = !collapsed;
        render();
        try {
            window.localStorage.setItem(storageKey, collapsed ? '1' : '0');
        } catch (_) {
            /* Keep working without persistence. */
        }
    });
})();
/* ===== END public/js/tte-internal-refresh.js ===== */

/* ===== BEGIN public/js/tte-back-to-top.js ===== */
(() => {
    'use strict';
    const button = document.querySelector('[data-tte-back-top]');
    if (!button) return;
    const mobile = window.matchMedia(
        '(max-width: 680px), (pointer: coarse) and (hover: none) and (orientation: landscape) and (max-height: 600px)',
    );
    const motion = window.matchMedia('(prefers-reduced-motion: reduce)');
    // TTE_UIUX_WARM_OLIVE_V180: the scroll pane replaces window scrolling.
    const pane = document.querySelector('[data-tte-scroll-pane]');
    const scrollTarget = pane || window;
    function update() {
        const hidden = !mobile.matches || (pane ? pane.scrollTop : window.scrollY) <= 0;
        if (button.hidden !== hidden) button.hidden = hidden;
    }
    function watchScroll() {
        if (mobile.matches) scrollTarget.addEventListener('scroll', update, { passive: true });
        else scrollTarget.removeEventListener('scroll', update);
        update();
    }
    button.addEventListener('click', () => {
        scrollTarget.scrollTo({ top: 0, behavior: motion.matches ? 'instant' : 'smooth' });
    });
    if (mobile.addEventListener) mobile.addEventListener('change', watchScroll);
    else mobile.addListener(watchScroll);
    window.addEventListener('pageshow', update);
    watchScroll();
})();
/* ===== END public/js/tte-back-to-top.js ===== */

/* ===== BEGIN public/js/tte.js ===== */
/* UI helper tanpa framework atau dependensi pihak ketiga. */
(() => {
    'use strict';
    let hideToast;
    const toast = (message, isError = false) => {
        const status = document.getElementById('clipboard-status');
        if (!status) return;
        status.textContent = message;
        status.classList.toggle('is-error', isError);
        status.classList.add('visible');
        clearTimeout(hideToast);
        hideToast = setTimeout(() => status.classList.remove('visible'), 2800);
    };

    async function writeClipboard(value) {
        if (navigator.clipboard && window.isSecureContext) {
            await navigator.clipboard.writeText(value);
            return;
        }
        // Fallback untuk browser lama / koneksi intranet non-HTTPS.
        const input = document.createElement('textarea');
        input.value = value;
        input.setAttribute('readonly', '');
        input.style.position = 'fixed';
        input.style.opacity = '0';
        document.body.appendChild(input);
        try {
            input.select();
            if (!document.execCommand('copy')) throw new Error('Clipboard unavailable');
        } finally {
            input.remove();
        }
    }

    let focusedPresetEditor = null;
    document.addEventListener('focusin', (event) => {
        if (event.target.matches('.template-textarea')) focusedPresetEditor = event.target;
    });
    document.addEventListener('click', (event) => {
        const button = event.target.closest('[data-insert-token]');
        if (!button) return;
        const token = button.getAttribute('data-insert-token');
        // A token in an inline guide must always target that same preset.
        const localEditor = button
            .closest('.tte-preset-detail')
            ?.querySelector('.template-textarea');
        const activeEditor = focusedPresetEditor?.closest('details')?.open
            ? focusedPresetEditor
            : null;
        const textarea =
            localEditor ||
            activeEditor ||
            document.querySelector('.tte-preset-detail[open] .template-textarea') ||
            document.querySelector('.template-textarea');
        if (!textarea || !token) return;
        const start = textarea.selectionStart,
            end = textarea.selectionEnd;
        textarea.setRangeText(token, start, end, 'end');
        textarea.dispatchEvent(new Event('input', { bubbles: true }));
        textarea.focus();
        toast('Variabel ' + token + ' dimasukkan ke editor.');
    });

    document.addEventListener('click', async (event) => {
        const button = event.target.closest('[data-copy-target]');
        if (!button) return;
        const target = document.getElementById(button.dataset.copyTarget);
        if (!target) return;
        const original = Array.from(button.childNodes);
        const label = button.dataset.copyLabel;
        button.disabled = true;
        try {
            await writeClipboard(target.textContent.trim());
            button.replaceChildren(label ? '✓' : '✓ Tersalin');
            toast(label ? 'Berhasil menyalin ' + label + '.' : 'Teks berhasil disalin.');
        } catch (_) {
            toast('Browser memblokir clipboard. Pilih teks dan salin secara manual.', true);
        } finally {
            setTimeout(() => {
                button.replaceChildren(...original);
                button.disabled = false;
            }, 1800);
        }
    });
})();
/* ===== END public/js/tte.js ===== */

/* ===== BEGIN public/js/tte-admin-period-v614.js ===== */
/* TTE v6.14: reveal/require custom dates only when the admin selects them. */
(() => {
    'use strict';
    const period = document.getElementById('tte-ux-period');
    const group = document.getElementById('tte-ux-period-custom-fields');
    const start = document.getElementById('tte-ux-date-from');
    const end = document.getElementById('tte-ux-date-to');
    if (!period || !group || !start || !end) return;

    const update = () => {
        const custom = period.value === 'custom';
        group.hidden = !custom;
        for (const input of [start, end]) {
            input.required = custom;
            input.disabled = !custom;
        }
        start.max = end.value || '';
        end.min = start.value || '';
    };
    period.addEventListener('change', update);
    start.addEventListener('change', update);
    end.addEventListener('change', update);
    update();
})();
/* ===== END public/js/tte-admin-period-v614.js ===== */

/* ===== BEGIN public/js/tte-preset-preview.js ===== */
/* TTE v58: safe preview using synthetic examples only. No staff/personal data. */
(() => {
    'use strict';
    const samples = {
        nama_pemohon: 'Bapak/Ibu Contoh',
        nomor_tiket: 'TTE-20261105-000123',
        nama_verifikator: 'Petugas Contoh',
        inisial_verifikator: 'PC',
        nama_instansi: 'Layanan TTE',
        opd: 'OPD Contoh',
        email: 'contoh@subang.go.id',
        nik: '32**********0001',
        nip: '198901012020011001',
        nomor_wa: '6281234567890',
        jabatan: 'Pegawai Contoh',
        keterangan: '-',
        layanan: 'Reset Passphrase',
        layanan_diajukan: 'Reset Passphrase',
        layanan_disarankan: 'Pembaruan Sertifikat Elektronik',
        proses_aktual: 'Pemeriksaan Sertifikat Elektronik',
        hasil_aktual: 'Layanan selesai',
        status_verifikasi_wa: 'Terverifikasi',
        form_url: 'https://contoh.invalid/permohonan',
        survey_url: 'https://contoh.invalid/survei/123?signature=CONTOH',
    };
    document.querySelectorAll('.tte-preset-detail').forEach((details) => {
        const editor = details.querySelector('textarea[name="body"]');
        const preview = details.querySelector('[data-tte-preset-preview]');
        if (!editor || !preview) return;
        const update = () => {
            const rendered = editor.value.replace(/\{([a-z_]+)\}/g, (whole, key) =>
                Object.prototype.hasOwnProperty.call(samples, key) ? samples[key] : whole,
            );
            const suffix = preview.dataset.guideSuffix || '';
            const additions = suffix.split(/\n\n/).filter((block) => {
                const url = block.split(/\n/).at(-1);
                return url && !rendered.includes(url);
            });
            preview.textContent = rendered + (additions.length ? '\n\n' + additions.join('\n\n') : '');
        };
        editor.addEventListener('input', update);
        details.addEventListener('toggle', () => {
            if (details.open) update();
        });
        if (details.open) update();
    });
})();
/* ===== END public/js/tte-preset-preview.js ===== */

document.addEventListener('submit', (event) => {
    const form = event.target;
    if (!form.matches('form[data-transfer-ticket]')) return;
    const receiver = form.elements.verifier_id.selectedOptions[0]?.textContent.trim();
    if (
        !window.confirm(
            `Alihkan tiket ${form.dataset.transferTicket} dari ${form.dataset.owner} kepada ${receiver}?`,
        )
    ) {
        event.preventDefault();
    }
});

/* TTE-THEME-FIX-20261204: Laravel session is the source of truth. */
(() => {
    'use strict';
    const root = document.documentElement;
    const toggles = [...document.querySelectorAll('[data-theme-toggle]')];
    const endpoint = document.querySelector('meta[name="tte-theme-endpoint"]')?.content;
    // v1.5.3: the login is always dark, without modifying the session preference.
    const login = Boolean(document.querySelector('.tte-login-page'));
    let pending = false;
    let feedbackTimer;

    const apply = (value) => {
        const theme = login || value === 'dark' ? 'dark' : 'light';
        root.dataset.theme = theme;
        const dark = theme === 'dark';
        const meta = document.querySelector('meta[name="theme-color"]');
        if (meta) meta.content = dark ? '#23272f' : '#f5f7fc';
        for (const toggle of toggles) {
            toggle.hidden = false;
            toggle.setAttribute('aria-checked', String(dark));
            toggle.title = dark ? 'Aktifkan tema terang' : 'Aktifkan tema gelap';
        }
    };
    const feedback = (message) => {
        const status = document.getElementById('clipboard-status');
        if (!status) return;
        status.textContent = message;
        status.classList.add('visible', 'is-error');
        clearTimeout(feedbackTimer);
        feedbackTimer = setTimeout(() => {
            status.classList.remove('visible', 'is-error');
        }, 5000);
    };

    apply(root.dataset.theme);
    for (const toggle of toggles) {
        toggle.addEventListener('click', async () => {
            if (pending || login) return;
            if (!endpoint) {
                feedback('Endpoint tema tidak tersedia. Muat ulang halaman.');
                return;
            }
            const csrf = document.querySelector('meta[name="csrf-token"]')?.content;
            if (!csrf) {
                feedback('Token sesi tidak tersedia. Muat ulang halaman.');
                return;
            }
            const theme = root.dataset.theme === 'dark' ? 'light' : 'dark';
            pending = true;
            for (const item of toggles) item.disabled = true;
            try {
                const response = await fetch(endpoint, {
                    method: 'POST',
                    credentials: 'same-origin',
                    cache: 'no-store',
                    headers: {
                        Accept: 'application/json',
                        'Content-Type': 'application/x-www-form-urlencoded;charset=UTF-8',
                        'X-CSRF-TOKEN': csrf,
                    },
                    body: new URLSearchParams({ theme, _token: csrf }),
                });
                if (response.status === 419 || response.status === 401) {
                    feedback('Sesi telah berubah atau berakhir. Muat ulang halaman.');
                    return;
                }
                if (response.status === 403) {
                    feedback('Perubahan tema ditolak (HTTP 403). Periksa akses akun.');
                    return;
                }
                if (!response.ok) {
                    feedback(`Preferensi tema gagal disimpan (HTTP ${response.status}).`);
                    return;
                }
                if (response.redirected || !response.headers.get('content-type')?.includes('application/json')) {
                    feedback('Respons tema tidak valid. Muat ulang halaman.');
                    return;
                }
                const result = await response.json();
                if (result.theme !== theme) throw new Error('Unexpected theme response');
                apply(result.theme);
            } catch (_) {
                feedback('Preferensi tema gagal disimpan. Silakan coba kembali.');
            } finally {
                pending = false;
                for (const item of toggles) item.disabled = false;
            }
        });
    }
    // A restored history snapshot must not revive a previous session's theme.
    window.addEventListener('pageshow', (event) => {
        if (event.persisted) window.location.reload();
    });
})();

/* v1.6 tte-monitor */
(() => {
    const select = document.getElementById('leader-period');
    if (!select) return;
    const update = () =>
        document.querySelectorAll('[data-periods]').forEach((label) => {
            const active = label.dataset.periods.split(' ').includes(select.value);
            label.hidden = !active;
            label.querySelectorAll('input').forEach((input) => (input.disabled = !active));
        });
    select.addEventListener('change', update);
    update();
})();

/* ===== BEGIN account-dialogs ===== */
/* Account dialogs keep the current workspace and refresh rotated CSRF tokens. */
(() => {
    'use strict';
    const profile = document.getElementById('tte-profile-dialog');
    const logout = document.getElementById('tte-logout-dialog');
    if (!profile || !logout) return;

    function openDialog(dialog, trigger) {
        if (typeof dialog.showModal !== 'function') return false;
        dialog.__accountTrigger = trigger;
        if (!dialog.open) dialog.showModal();
        return true;
    }

    for (const trigger of document.querySelectorAll('[data-account-open]')) {
        trigger.addEventListener('click', (event) => {
            if (openDialog(profile, trigger)) event.preventDefault();
        });
    }
    for (const form of document.querySelectorAll('[data-account-logout]')) {
        form.addEventListener('submit', (event) => {
            if (openDialog(logout, form.querySelector('button'))) event.preventDefault();
        });
    }
    for (const dialog of [profile, logout]) {
        for (const close of dialog.querySelectorAll('[data-account-close]')) {
            close.addEventListener('click', () => {
                if (dialog.dataset.busy !== 'true') dialog.close();
            });
        }
        dialog.addEventListener('cancel', (event) => {
            if (dialog.dataset.busy === 'true') event.preventDefault();
        });
        dialog.addEventListener('close', () => {
            for (const form of dialog.querySelectorAll('[data-account-form]')) {
                form.reset();
                clearFeedback(form);
            }
            dialog.__accountTrigger?.focus();
        });
    }

    function clearFeedback(form) {
        const feedback = form.querySelector('[data-account-feedback]');
        feedback.textContent = '';
        feedback.hidden = true;
        delete feedback.dataset.state;
        for (const input of form.querySelectorAll('[aria-invalid]')) {
            input.removeAttribute('aria-invalid');
        }
    }
    function showFeedback(form, message, state = 'error') {
        const feedback = form.querySelector('[data-account-feedback]');
        feedback.textContent = message;
        feedback.dataset.state = state;
        feedback.hidden = false;
        feedback.focus();
    }
    function refreshToken(token) {
        if (typeof token !== 'string' || !token) return;
        const meta = document.querySelector('meta[name="csrf-token"]');
        if (meta) meta.content = token;
        for (const input of document.querySelectorAll('input[name="_token"]')) {
            input.value = token;
            input.defaultValue = token;
        }
    }
    function refreshUser(user) {
        if (!user) return;
        for (const element of document.querySelectorAll('[data-account-name]')) {
            element.textContent = user.name;
        }
        for (const element of document.querySelectorAll('[data-account-avatar]')) {
            element.textContent = user.avatar;
        }
        for (const input of document.querySelectorAll('[data-profile-field]')) {
            const value = user[input.dataset.profileField] ?? '';
            input.value = value;
            input.defaultValue = value;
        }
    }

    for (const form of profile.querySelectorAll('[data-account-form]')) {
        form.addEventListener('submit', async (event) => {
            event.preventDefault();
            if (profile.dataset.busy === 'true' || !form.reportValidity()) return;
            clearFeedback(form);
            const body = new FormData(form);
            const controls = [...profile.querySelectorAll('input, button, select, textarea')].map(
                (element) => [element, element.disabled],
            );
            profile.dataset.busy = 'true';
            profile.setAttribute('aria-busy', 'true');
            for (const [element] of controls) element.disabled = true;
            showFeedback(form, 'Menyimpan perubahan…', 'pending');
            try {
                const response = await fetch(form.action, {
                    method: 'POST',
                    body,
                    credentials: 'same-origin',
                    cache: 'no-store',
                    headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                });
                if (response.redirected || [401, 419].includes(response.status)) {
                    showFeedback(
                        form,
                        'Sesi telah berakhir. Muat ulang halaman, lalu login kembali jika diminta.',
                    );
                    return;
                }
                const result = await response.json();
                if (response.status === 422) {
                    const errors = Object.values(result.errors ?? {})
                        .flat()
                        .filter((value) => typeof value === 'string');
                    for (const name of Object.keys(result.errors ?? {})) {
                        form.elements.namedItem(name)?.setAttribute?.('aria-invalid', 'true');
                    }
                    showFeedback(form, errors.join('\n') || 'Periksa kembali data yang Anda isi.');
                    return;
                }
                if (!response.ok) {
                    showFeedback(
                        form,
                        response.status === 429
                            ? 'Terlalu banyak percobaan. Tunggu sebentar sebelum menyimpan kembali.'
                            : 'Perubahan belum dapat dikonfirmasi. Periksa profil sebelum mencoba kembali.',
                    );
                    return;
                }
                refreshToken(result.csrf_token);
                refreshUser(result.user);
                for (const input of form.querySelectorAll('input[type="password"]'))
                    input.value = '';
                showFeedback(form, result.message || 'Perubahan berhasil disimpan.', 'success');
            } catch (_) {
                showFeedback(
                    form,
                    'Koneksi terputus atau respons tidak dapat dibaca. Status perubahan belum dapat dipastikan; periksa profil sebelum mencoba kembali.',
                );
            } finally {
                for (const [element, disabled] of controls) element.disabled = disabled;
                profile.dataset.busy = 'false';
                profile.removeAttribute('aria-busy');
            }
        });
    }
})();

/* ===== END account-dialogs ===== */

/* TTE_NOTIFICATION_CENTER_AUTOCLOSE_V1 */
(() => {
    const root = document.querySelector('.tte-notification-center');
    const toolbar = document.querySelector('[data-preset-toolbar]');
    if (!root || !toolbar) return;
    const nav = root.querySelector('[data-preset-nav]');
    const buttons = [...nav.querySelectorAll('[data-preset-select]')];
    const groups = [...nav.querySelectorAll('[data-preset-nav-group]')];
    const panels = [...root.querySelectorAll('[data-preset-code]')];
    const search = toolbar.querySelector('[data-preset-search]');
    const category = toolbar.querySelector('[data-preset-category]');
    const known = new Set([...root.querySelectorAll('[data-insert-token]')].map(el => el.dataset.insertToken));
    const dirty = new Set();
    let active = panels.find(el => el.open)?.dataset.presetCode || panels[0]?.dataset.presetCode;
    function select(code) {
        active = code;
        panels.forEach(p => { p.open = p.dataset.presetCode === code; });
        buttons.forEach(b => b.setAttribute('aria-pressed', String(b.dataset.presetSelect === code)));
        const selected = buttons.find(b => b.dataset.presetSelect === code);
        groups.forEach(g => {
            const shouldOpen = !!selected && g.contains(selected);
            if (g.open !== shouldOpen) g.open = shouldOpen;
        });
    }
    function filter() {
        const q = search.value.trim().toLowerCase();
        buttons.forEach(b => { b.hidden = (category.value && category.value !== b.dataset.presetGroup) || !(`${b.textContent} ${b.dataset.presetSelect}`.toLowerCase().includes(q)); });
        nav.querySelectorAll('[data-preset-nav-group]').forEach(g => { g.hidden = ![...g.querySelectorAll('button')].some(b => !b.hidden); });
        const visible = buttons.filter(b => !b.hidden);
        toolbar.querySelector('[data-preset-empty]').hidden = visible.length !== 0;
        if (visible.length) {
            select(visible.some(b => b.dataset.presetSelect === active) ? active : visible[0].dataset.presetSelect);
        } else {
            groups.forEach(g => { g.open = false; });
        }
    }
    panels.forEach(p => {
        const editor = p.querySelector('textarea[name="body"]');
        const form = editor?.form;
        if (!form) return;
        const saved = editor.value;
        const reset = p.querySelector('[data-preset-reset]');
        const validate = p.querySelector('[data-preset-validation]');
        const status = p.querySelector('[data-preset-dirty]');
        const update = () => {
            const v = editor.value;
            const unknown = [...v.matchAll(/\{[^{}]+\}/g)].map(m => m[0]).filter(x => !known.has(x));
            const required = v.includes('{nama_pemohon}') && v.includes('{nomor_tiket}') && (v.includes('{nama_verifikator}') || v.includes('{inisial_verifikator}'));
            validate.textContent = `${v.length}/3500 karakter · ${required ? 'Token wajib tersedia' : 'Token wajib belum lengkap'}${unknown.length ? ' · Token tidak dikenal: ' + [...new Set(unknown)].join(', ') : ''}`;
            status.textContent = v === saved ? 'Draft sama dengan isi awal' : 'Perubahan belum disimpan';
            if (v === saved) dirty.delete(p.dataset.presetCode); else dirty.add(p.dataset.presetCode);
            reset.hidden = v === saved;
        };
        editor.addEventListener('input', update);
        reset.addEventListener('click', () => { editor.value = saved; editor.dispatchEvent(new Event('input', {bubbles: true})); });
        form.addEventListener('submit', () => dirty.delete(p.dataset.presetCode));
        p.querySelector('summary')?.addEventListener('click', e => { if (root.classList.contains('is-enhanced')) e.preventDefault(); });
        update();
    });
    groups.forEach(g => g.addEventListener('toggle', () => {
        if (!g.open || g.hidden) return;
        groups.forEach(other => { if (other !== g && other.open) other.open = false; });
        const visible = buttons.filter(b => g.contains(b) && !b.hidden);
        if (visible.length && !visible.some(b => b.dataset.presetSelect === active)) select(visible[0].dataset.presetSelect);
    }));
    buttons.forEach(b => b.addEventListener('click', () => select(b.dataset.presetSelect)));
    search.addEventListener('input', filter); category.addEventListener('change', filter);
    window.addEventListener('beforeunload', event => { if (dirty.size) { event.preventDefault(); event.returnValue = ''; } });
    root.classList.add('is-enhanced'); nav.hidden = false; toolbar.hidden = false;
    select(active); filter();
})();

/* TTE_AUTO_PAGE_SIZE: opt-in for GET table pagination controls only. */
document.addEventListener('change', (event) => {
    const select = event.target;
    if (!(select instanceof HTMLSelectElement) || !select.hasAttribute('data-auto-page-size')) return;
    const form = select.form;
    if (!form || form.method.toLowerCase() !== 'get') return;
    form.requestSubmit();
});
