/* TTE v6.17 consolidated asset: public/js/tte-request.js. Original module order preserved. */

/* ===== BEGIN public/js/public-request.js ===== */
/* v15 public form: NIK/NIP directory autofill, editable profile, immutable full email, touch signature. */
(() => {
    'use strict';
    const form = document.getElementById('tte-public-form');
    if (!form) return;

    const nik = document.getElementById('nik');
    const layanan = document.getElementById('layanan');
    const whatsapp = document.getElementById('no_wa');
    const email = document.getElementById('email_display');
    const uptdField = document.getElementById('uptd-field');
    const uptdDisplay = document.getElementById('uptd_display');
    const nikStatus = document.getElementById('nik-status');
    const details = document.getElementById('request-details');
    const pending = document.getElementById('request-details-pending');
    const submit = document.getElementById('public-submit');
    const modal = document.getElementById('email-help-modal');
    const modalClose = document.getElementById('email-modal-close');
    const helpTrigger = document.getElementById('email-help-trigger');
    const canvas = document.getElementById('signature-pad');
    const signatureInput = document.getElementById('signature_data');
    const signatureStatus = document.getElementById('signature-status');
    const consent = form.querySelector('[name="persetujuan"]');
    const terms = document.getElementById('terms-content');
    const termsStatus = document.getElementById('terms-read-status');
    // TTE_UI_HOTFIX_TERMS_AMS_V180
    const termsDialog = document.getElementById('terms-dialog');
    const termsOpen = document.getElementById('terms-open');
    const termsClose = document.getElementById('terms-close');
    const termsDone = document.getElementById('terms-done');
    const termsModalStatus = document.getElementById('terms-modal-status');
    let termsRead = false;
    consent.checked = false;
    consent.disabled = true;

    function checkTermsEnd() {
        // Hidden form sections have zero dimensions and must never unlock consent.
        if (termsRead || !termsDialog.open || !terms || terms.clientHeight <= 0) return;
        if (terms.scrollHeight - terms.scrollTop - terms.clientHeight > 2) return;
        termsRead = true;
        consent.disabled = false;
        termsDone.disabled = false;
        termsModalStatus.textContent = 'Seluruh ketentuan telah ditampilkan. Kembali ke formulir untuk memberikan persetujuan.';
        termsStatus.textContent = 'Seluruh Syarat dan Ketentuan telah ditampilkan. Centang persetujuan untuk melanjutkan.';
        refreshSubmit();
    }
    termsOpen.addEventListener('click', () => {
        if (termsDialog.open) return;
        termsDialog.showModal();
        terms.focus({ preventScroll: true });
        requestAnimationFrame(checkTermsEnd);
    });
    termsClose.addEventListener('click', () => termsDialog.close());
    termsDone.addEventListener('click', () => {
        if (termsRead) termsDialog.close();
    });
    termsDialog.addEventListener('close', () => {
        if (termsOpen.getClientRects().length) termsOpen.focus({ preventScroll: true });
    });
    terms?.addEventListener('scroll', checkTermsEnd, { passive: true });
    if (terms && typeof ResizeObserver !== 'undefined') {
        new ResizeObserver(checkTermsEnd).observe(terms);
    }

    const profileKeys = ['nama_user', 'jabatan', 'opd'];
    const profileInputs = Object.fromEntries(
        profileKeys.map((key) => [key, document.getElementById(key)]),
    );
    const ctx = canvas.getContext('2d');
    let matched = false;
    let signed = false;
    let previousPoint = null;
    let debounce;
    let controller;
    let sequence = 0;
    let wasRestored =
        [16, 18].includes(nik.value.length) &&
        profileKeys.some((key) => profileInputs[key].value.trim());

    ctx.strokeStyle = '#173759';
    ctx.lineWidth = 3;
    ctx.lineCap = 'round';
    ctx.lineJoin = 'round';

    const certificateWarning = document.getElementById('certificate-warning');
    const certificateTitle = document.getElementById('certificate-warning-title');
    const certificateMessage = document.getElementById('certificate-warning-message');
    const certificateExpiry = document.getElementById('certificate-warning-expiry');
    const certificateAction = document.getElementById('certificate-warning-action');
    let certificate = null;
    const serverCertificateWarning = document.getElementById('certificate-server-warning');

    function closeCertificateDialog(dialog, focusService = false) {
        if (dialog?.open) dialog.close();
        if (focusService) layanan.focus();
    }

    function clearCertificateWarning() {
        closeCertificateDialog(certificateWarning);
        closeCertificateDialog(serverCertificateWarning);
    }

    // TTE_CERTIFICATE_SERVICE_FILTER_V2: show the existing dialog as soon as a mismatch is detected.
    function revealCertificateWarning(event) {
        if (!matched || !certificateMismatch()) return false;
        event?.preventDefault();
        closeCertificateDialog(serverCertificateWarning);
        renderCertificateWarning();
        if (!certificateWarning.open) certificateWarning.showModal();
        return true;
    }

    function dismissCertificateWarning(dialog) {
        // Never leave a known invalid service selected after dismissing a warning.
        // The server error can appear before the restored NIK/NIP lookup completes.
        if (certificateMismatch() || dialog === serverCertificateWarning) {
            layanan.value = '';
        }
        closeCertificateDialog(dialog, true);
        refreshSubmit();
    }

    for (const dialog of [certificateWarning, serverCertificateWarning]) {
        if (!dialog) continue;
        dialog.querySelector('[data-certificate-close]').addEventListener('click', () => {
            dismissCertificateWarning(dialog);
        });
        dialog.addEventListener('cancel', (event) => {
            event.preventDefault();
            dismissCertificateWarning(dialog);
        });
    }

    function certificateMismatch() {
        return Boolean(
            certificate?.recommended_service &&
            layanan.value &&
            certificate.recommended_service !== layanan.value,
        );
    }
    function renderCertificateWarning() {
        const mismatch = certificateMismatch();
        certificateAction.hidden = !mismatch;
        const titles = {
            active: 'Sertifikat Elektronik Masih Aktif',
            expired: 'Sertifikat Elektronik Kedaluwarsa',
            revoked: 'Sertifikat Elektronik Dicabut (Revoke)',
            unissued: 'Sertifikat Elektronik Belum Terbit',
        };
        certificateTitle.textContent = mismatch
            ? (titles[certificate.state] || 'Jenis layanan tidak sesuai')
            : 'Informasi Sertifikat Elektronik';
        certificateMessage.textContent = certificate
            ? certificate.message +
              (mismatch ? ' Silakan pilih layanan ' + certificate.recommended_label + '.' : '')
            : '';
        const showExpiry =
            certificate &&
            (certificate.expires_label ||
                ['active', 'expired', 'revoked'].includes(certificate.state));
        certificateExpiry.hidden = !showExpiry;
        certificateExpiry.textContent = showExpiry
            ? 'Tanggal berakhir SE: ' + (certificate.expires_label || 'Belum tersedia di direktori')
            : '';
        certificateAction.textContent = mismatch ? 'Pilih ' + certificate.recommended_label : '';
    }
    certificateAction.addEventListener('click', () => {
        if (!certificateMismatch()) return;
        layanan.value = certificate.recommended_service;
        layanan.dispatchEvent(new Event('change', { bubbles: true }));
        layanan.focus();
    });

    function refreshSubmit() {
        renderCertificateWarning();
        submit.disabled =
            !matched || !signed || !termsRead || consent.disabled || !consent.checked || !layanan.value || !whatsapp.checkValidity();
    }
    function setMatch(value) {
        matched = value;
        details.hidden = !value;
        pending.hidden = value;
        checkTermsEnd();
        refreshSubmit();
    }
    let modalReturnFocus = nik;
    function openModal() {
        modalReturnFocus =
            document.activeElement instanceof HTMLElement ? document.activeElement : nik;
        modal.hidden = false;
        modal.querySelector('.directory-modal-body').focus();
    }
    function closeModal() {
        modal.hidden = true;
        (modalReturnFocus?.isConnected ? modalReturnFocus : nik).focus();
    }
    modalClose.addEventListener('click', closeModal);
    modal.querySelector('[data-close-directory-modal]').addEventListener('click', closeModal);
    helpTrigger.addEventListener('click', openModal);
    // UX-V613: trap focus inside the public help dialog, including Shift+Tab.
    document.addEventListener('keydown', (e) => {
        if (modal.hidden) return;
        if (e.key === 'Escape') {
            e.preventDefault();
            closeModal();
            return;
        }
        if (e.key === 'Tab') {
            const focusable = [...modal.querySelectorAll('a[href], button:not([disabled])')].filter(
                (element) => element.getClientRects().length > 0,
            );
            const first = focusable[0];
            const last = focusable[focusable.length - 1];
            if (!first) {
                e.preventDefault();
                modal.querySelector('.directory-modal-body').focus();
            } else if (
                e.shiftKey &&
                (document.activeElement === first ||
                    document.activeElement === modal.querySelector('.directory-modal-body'))
            ) {
                e.preventDefault();
                last.focus();
            } else if (
                !e.shiftKey &&
                (document.activeElement === last || !modal.contains(document.activeElement))
            ) {
                e.preventDefault();
                first.focus();
            }
        }
    });
    consent.addEventListener('change', () => {
        if (!termsRead) consent.checked = false;
        refreshSubmit();
    });
    layanan.addEventListener('change', () => {
        clearCertificateWarning();
        refreshSubmit();
        revealCertificateWarning();
    });
    // Check on explicit click, before native constraint validation can suppress submit.
    submit.addEventListener('click', revealCertificateWarning);

    // Field memakai nomor lokal (8...), sedangkan +62 ditampilkan secara terpisah.
    // Nilai lama dan nomor yang ditempel dengan awalan 08/628 tetap ditangani.
    function localWhatsApp(value) {
        const digits = value.replace(/\D/g, '');
        const local = digits.startsWith('628')
            ? digits.slice(2)
            : digits.startsWith('08')
              ? digits.slice(1)
              : digits;
        return local.startsWith('8') ? local.slice(0, 13) : '';
    }
    whatsapp.value = localWhatsApp(whatsapp.value);
    whatsapp.addEventListener('input', () => {
        whatsapp.value = localWhatsApp(whatsapp.value);
        refreshSubmit();
    });

    function setUptd(value) {
        const name = typeof value === 'string' ? value.trim() : '';
        uptdDisplay.value = name === '-' ? '' : name;
        uptdField.hidden = uptdDisplay.value === '';
    }

    function setProfile(person, preserveExisting) {
        setUptd(person.uptd);
        for (const key of profileKeys) {
            // Old input has priority only after a server-side validation error.
            if (preserveExisting && profileInputs[key].value.trim()) continue;
            profileInputs[key].value = typeof person[key] === 'string' ? person[key] : '';
        }
        // No editable or named email field is submitted. The backend resolves it from the identifier again.
        email.value = person.email || '';
    }

    function lookupNik(preserveExisting = false) {
        clearTimeout(debounce);
        controller?.abort();
        const currentSequence = ++sequence;
        const currentNik = nik.value;
        certificate = null;
        setMatch(false);
        helpTrigger.hidden = true;
        email.value = '';
        setUptd('');
        nikStatus.textContent = [16, 18].includes(currentNik.length)
            ? 'Memeriksa data...'
            : 'Masukkan NIK/NIP untuk mencari data.';
        if (![16, 18].includes(currentNik.length)) return;

        debounce = setTimeout(
            async () => {
                controller = new AbortController();
                try {
                    const response = await fetch(form.dataset.lookupUrl, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            Accept: 'application/json',
                            'X-CSRF-TOKEN': form.querySelector('[name="_token"]').value,
                        },
                        body: JSON.stringify({ nik: currentNik }),
                        signal: controller.signal,
                        credentials: 'same-origin',
                        cache: 'no-store',
                    });
                    const result = await response.json();
                    if (currentSequence !== sequence || currentNik !== nik.value) return;

                    if (response.ok && result.status === 'found' && result.email) {
                        certificate = result.certificate || null;
                        setProfile(result, preserveExisting);
                        nikStatus.textContent = 'Data pegawai ditemukan.';
                        setMatch(true);
                        // A restored choice or a new identity can make the current choice invalid.
                        // Do not stack a second dialog over the authoritative server warning.
                        if (!serverCertificateWarning?.open) revealCertificateWarning();
                    } else if (result.status === 'not_found') {
                        helpTrigger.hidden = false;
                        nikStatus.textContent =
                            currentNik.length === 16
                                ? 'NIK tidak ditemukan. Coba gunakan NIP 18 digit.'
                                : 'NIK/NIP atau username Email Gov tidak tersedia.';
                        if (currentNik.length === 18) openModal();
                    } else if (response.status === 429) {
                        nikStatus.textContent =
                            'Terlalu banyak pencarian. Silakan coba beberapa saat lagi.';
                    } else {
                        nikStatus.textContent =
                            result.message || 'Direktori belum bisa diperiksa. Silakan coba lagi.';
                    }
                } catch (e) {
                    if (e.name !== 'AbortError' && currentSequence === sequence) {
                        nikStatus.textContent =
                            'Tidak dapat terhubung ke direktori. Silakan coba lagi.';
                    }
                } finally {
                    if (currentSequence === sequence) refreshSubmit();
                }
            },
            preserveExisting ? 100 : 450,
        );
    }

    nik.addEventListener('input', () => {
        clearCertificateWarning();
        nik.value = nik.value.replace(/\D/g, '').slice(0, 18);
        for (const key of profileKeys) profileInputs[key].value = '';
        wasRestored = false;
        if (!modal.hidden) modal.hidden = true;
        lookupNik(false);
    });

    const point = (e) => {
        const rect = canvas.getBoundingClientRect();
        return {
            x: ((e.clientX - rect.left) * canvas.width) / rect.width,
            y: ((e.clientY - rect.top) * canvas.height) / rect.height,
        };
    };
    canvas.addEventListener('pointerdown', (e) => {
        if (!e.isPrimary) return;
        canvas.setPointerCapture(e.pointerId);
        previousPoint = point(e);
    });
    canvas.addEventListener('pointermove', (e) => {
        if (!previousPoint || !e.isPrimary) return;
        const p = point(e);
        ctx.beginPath();
        ctx.moveTo(previousPoint.x, previousPoint.y);
        ctx.lineTo(p.x, p.y);
        ctx.stroke();
        previousPoint = p;
        if (!signed) {
            signed = true;
            signatureStatus.textContent = 'Tanda tangan telah diisi.';
            refreshSubmit();
        }
    });
    const endStroke = (e) => {
        if (e.isPrimary) previousPoint = null;
    };
    canvas.addEventListener('pointerup', endStroke);
    canvas.addEventListener('pointercancel', endStroke);
    canvas.addEventListener('lostpointercapture', endStroke);
    document.getElementById('signature-clear').addEventListener('click', () => {
        ctx.clearRect(0, 0, canvas.width, canvas.height);
        signed = false;
        signatureInput.value = '';
        signatureStatus.textContent = 'Tanda tangan belum diisi.';
        refreshSubmit();
    });
    form.addEventListener('submit', (e) => {
        // Also handle keyboard/implicit submission and requestSubmit().
        if (revealCertificateWarning(e)) return;
        if (
            !matched ||
            !signed ||
            !termsRead ||
            consent.disabled ||
            !consent.checked ||
            !layanan.value ||
            !whatsapp.checkValidity()
        ) {
            e.preventDefault();
            return;
        }
        signatureInput.value = canvas.toDataURL('image/png');
        submit.disabled = true;
        submit.textContent = 'Mengirim permohonan...';
    });

    // A failed POST may redirect back with old input; restore corrections, then recheck NIK/NIP.
    if ([16, 18].includes(nik.value.length)) lookupNik(wasRestored);
    refreshSubmit();
    // A server-side mismatch can happen if the directory changed since lookup.
    if (serverCertificateWarning && !serverCertificateWarning.open) {
        serverCertificateWarning.showModal();
    }
})();
/* ===== END public/js/public-request.js ===== */

/* ===== BEGIN public/js/public-email-admin-whatsapp.js ===== */
/* TTE v65: kontak pengelola email dari formulir publik.
 * Mobile: tautan native whatsapp:// hanya saat ketukan langsung oleh pengguna.
 * Browser fallback tetap tersedia tanpa perlu AJAX, login, atau form submission.
 * Desktop: WhatsApp Web. Tanpa JS: link wa.me dari Blade tetap berfungsi.
 */
(() => {
    'use strict';
    const primary = document.querySelector('[data-email-admin-wa="1"]');
    if (!primary) return;

    // Hanya tautan resmi dari konfigurasi server yang dapat menjadi deep link.
    let destination;
    try {
        destination = new URL(primary.href);
    } catch (_) {
        return;
    }
    if (
        destination.protocol !== 'https:' ||
        destination.hostname !== 'wa.me' ||
        destination.username ||
        destination.password ||
        destination.port ||
        destination.hash
    )
        return;
    const phone = destination.pathname.slice(1);
    const message = destination.searchParams.get('text');
    if (!/^628[0-9]{7,12}$/.test(phone) || !message || destination.pathname !== '/' + phone) return;

    const mobile =
        Boolean(navigator.userAgentData?.mobile) ||
        /Android|iPhone|iPad|iPod|IEMobile|Windows Phone|Opera Mini/i.test(
            navigator.userAgent || '',
        ) ||
        (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1);

    if (!mobile) {
        primary.href =
            'https://web.whatsapp.com/send?phone=' + phone + '&text=' + encodeURIComponent(message);
        primary.target = '_blank';
        primary.rel = 'noopener noreferrer';
        return;
    }

    // Anchor scheme harus ditap secara langsung. Jangan memanggilnya setelah await/timer:
    // Safari/iOS dan sebagian browser Android membatasi deep link tanpa user gesture.
    primary.href = 'whatsapp://send?phone=' + phone + '&text=' + encodeURIComponent(message);
    primary.textContent = 'Buka Aplikasi WhatsApp';
    primary.removeAttribute('target');
    primary.setAttribute(
        'aria-label',
        'Buka aplikasi WhatsApp untuk menghubungi Pengelola Email Dinas',
    );
    primary.dataset.waNativeLink = '1';

    const fallback = document.createElement('a');
    fallback.href = destination.href;
    fallback.textContent = 'Buka melalui browser';
    fallback.className = 'btn btn-outline';
    fallback.target = '_blank';
    fallback.rel = 'noopener noreferrer';
    fallback.dataset.waBrowserFallback = '1';
    primary.insertAdjacentElement('afterend', fallback);

    const notice = document.createElement('p');
    notice.className = 'small muted';
    notice.textContent =
        'Jika WhatsApp tidak terbuka, pilih Buka melalui browser. Pesan baru terkirim setelah Anda menekan Kirim di WhatsApp.';
    notice.style.flexBasis = '100%';
    notice.style.margin = '2px 0 0';
    fallback.insertAdjacentElement('afterend', notice);
})();
/* ===== END public/js/public-email-admin-whatsapp.js ===== */

/* ===== BEGIN public/js/public-success-copy.js ===== */
/* TTE v6.13: clipboard helper for the public success page only. */
(() => {
    'use strict';
    const button = document.querySelector('[data-tte-ticket-copy]');
    const number = document.getElementById('tte-ux-ticket-number');
    const feedback = document.getElementById('tte-ux-copy-feedback');
    if (!button || !number || !feedback) return;

    button.addEventListener('click', async () => {
        const value = number.textContent?.trim() || '';
        if (!value) return;
        try {
            if (!navigator.clipboard?.writeText) throw new Error('Clipboard unavailable');
            await navigator.clipboard.writeText(value);
            feedback.textContent = 'Nomor tiket berhasil disalin.';
        } catch (_) {
            const selection = window.getSelection();
            if (selection) {
                const range = document.createRange();
                range.selectNodeContents(number);
                selection.removeAllRanges();
                selection.addRange(range);
            }
            feedback.textContent = 'Pilih nomor tiket di atas, lalu salin secara manual.';
        }
    });
})();
/* ===== END public/js/public-success-copy.js ===== */
