#!/usr/bin/env python3
"""TTE-Ticketing v1.8.0 UI hotfix. Run from repo root; --check previews only."""
import argparse
import os
from pathlib import Path
import shutil
import tempfile

MARK = "TTE_UI_HOTFIX_TERMS_AMS_V180"

def once(src, old, new):
    if src.count(old) != 1:
        raise ValueError("Anchor missing/ambiguous: " + old[:100])
    return src.replace(old, new, 1)

def request_view(s):
    start = '                        <div\n                            class="terms-content"'
    end = '                        <noscript>'
    if s.count(start) != 1 or s.count(end) < 1:
        raise ValueError("Unexpected terms markup")
    a = s.index(start)
    b = s.index(end, a)
    old = s[a:b]
    if "@include ('public.terms')" not in old or 'id="terms-read-status"' not in old:
        raise ValueError("Unexpected terms content")
    return once(s, old, '''                        {{-- TTE_UI_HOTFIX_TERMS_AMS_V180 --}}
                        <button type="button" id="terms-open" class="btn terms-open"
                            aria-haspopup="dialog" aria-controls="terms-dialog">Baca Syarat dan Ketentuan</button>
                        <p id="terms-read-status" class="terms-read-status" role="status" aria-live="polite">Buka Syarat dan Ketentuan, lalu gulir sampai akhir untuk mengaktifkan persetujuan.</p>
                        <dialog id="terms-dialog" class="terms-dialog" aria-labelledby="terms-dialog-title">
                            <header class="terms-dialog-header">
                                <h2 id="terms-dialog-title">Syarat dan Ketentuan</h2>
                                <button type="button" id="terms-close" class="btn terms-close" aria-label="Tutup Syarat dan Ketentuan">Tutup</button>
                            </header>
                            <div class="terms-content" id="terms-content" tabindex="0" autofocus
                                role="region" aria-label="Isi syarat dan ketentuan"
                                aria-describedby="terms-modal-status">
                                @include ('public.terms')
                            </div>
                            <footer class="terms-dialog-footer">
                                <p id="terms-modal-status" role="status" aria-live="polite">Gulir isi Syarat dan Ketentuan sampai akhir.</p>
                                <button type="button" id="terms-done" class="btn terms-done" disabled>Selesai membaca</button>
                            </footer>
                        </dialog>
''')

def request_js(s):
    s = once(s, "    let termsRead = false;", """    // TTE_UI_HOTFIX_TERMS_AMS_V180
    const termsDialog = document.getElementById('terms-dialog');
    const termsOpen = document.getElementById('terms-open');
    const termsClose = document.getElementById('terms-close');
    const termsDone = document.getElementById('terms-done');
    const termsModalStatus = document.getElementById('terms-modal-status');
    let termsRead = false;""")
    s = once(s, "if (termsRead || !terms || terms.clientHeight <= 0) return;", "if (termsRead || !termsDialog.open || !terms || terms.clientHeight <= 0) return;")
    s = once(s, "        consent.disabled = false;\n", """        consent.disabled = false;
        termsDone.disabled = false;
        termsModalStatus.textContent = 'Seluruh ketentuan telah ditampilkan. Kembali ke formulir untuk memberikan persetujuan.';
""")
    s = once(s, "    terms?.addEventListener('scroll', checkTermsEnd, { passive: true });", """    termsOpen.addEventListener('click', () => {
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
    terms?.addEventListener('scroll', checkTermsEnd, { passive: true });""")
    return s

REQUEST_CSS = r"""
/* TTE_UI_HOTFIX_TERMS_AMS_V180 */
@media screen {
    html[data-theme] .public-request-v5 .request-email-access-notice__toggle {
        background: #fff000; color: #272b32; border-color: #2f6fed; border-radius: 18px;
    }
    html[data-theme] .public-request-v5 .request-email-access-notice__toggle * { color: inherit; }
    html[data-theme] .public-request-v5 .request-email-access-notice__icon {
        background: #d9cc00; color: #272b32;
    }
    html[data-theme] .public-request-v5 .consent-section {
        background: #123044; border-color: #34566f; color: #fff;
    }
    html[data-theme] .public-request-v5 .consent-section :is(.terms-title,.terms-intro,.terms-read-status,.terms-agreement span) {
        color: #fff;
    }
    html[data-theme] .public-request-v5 .consent-section .terms-agreement:has(input:disabled) span {
        color: #fff;
    }
    .public-request-v5 .terms-open, .public-request-v5 .terms-close {
        background: transparent; color: #fff; border: 1px solid #a5b9ca;
        min-height: 44px; white-space: normal;
    }
    .public-request-v5 .terms-dialog:not([open]) { display: none; }
    .public-request-v5 .terms-dialog[open] {
        display: flex; flex-direction: column; gap: 14px;
        position: fixed; inset: 0; margin: auto;
        width: min(720px, calc(100% - 24px)); max-width: calc(100% - 24px);
        max-height: calc(100vh - 24px); max-height: calc(100dvh - 24px);
        box-sizing: border-box; overflow: hidden; padding: clamp(12px, 3vw, 24px);
        background: #123044; color: #fff; border: 1px solid #648097;
        border-radius: 14px; box-shadow: 0 16px 64px #0006;
    }
    .public-request-v5 .terms-dialog::backdrop { background: rgb(0 0 0 / 65%); }
    .public-request-v5 .terms-dialog-header, .public-request-v5 .terms-dialog-footer {
        display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap;
        gap: 10px; flex: 0 0 auto;
    }
    .public-request-v5 .terms-dialog-header h2 { margin: 0; color: #fff; font-size: clamp(17px, 3vw, 22px); }
    html[data-theme] .public-request-v5 .terms-dialog .terms-content {
        flex: 1 1 auto; min-height: 0; max-height: none; overflow-y: auto;
        overscroll-behavior: contain; background: #193b50; border-color: #648097;
        color: #fff; font-size: 14px; line-height: 1.75;
    }
    html[data-theme] .public-request-v5 .terms-dialog .terms-content :is(p,li,h3,strong,em) { color: #fff; }
    html[data-theme] .public-request-v5 .terms-dialog .terms-content a { color: #c5ebff; }
    .public-request-v5 .terms-dialog-footer p { flex: 1 1 220px; color: #fff; font-size: 13px; margin: 0; }
    .public-request-v5 .terms-done { background: #fff; color: #123044; min-height: 44px; border-color: #fff; }
    .public-request-v5 .terms-done:disabled { background: #405d70; color: #fff; border-color: #8da2b1; opacity: 1; cursor: not-allowed; }
    .public-request-v5 :is(.terms-open,.terms-close,.terms-done):focus-visible { outline: 3px solid #f7d66a; outline-offset: 3px; }
    @media (max-width: 480px) {
        .public-request-v5 .terms-dialog-footer .terms-done { width: 100%; }
    }
}
"""

def ams_view(s):
    s = once(s, '    <div class="note-box mt">\n        <strong>Konfirmasi tindakan pelayanan AMS</strong>\n        <label class="small" for="ams-action-confirmed">', '''    {{-- TTE_UI_HOTFIX_TERMS_AMS_V180 --}}
    <section class="ams-confirmation mt" aria-labelledby="ams-confirmation-title">
        <h3 id="ams-confirmation-title">Konfirmasi tindakan pelayanan AMS</h3>
        <label class="ams-confirmation-choice" for="ams-action-confirmed">''')
    s = once(s, '''                value="1" />
            Saya telah melakukan tindakan {{ $ticket->service_label }} melalui AMS BSrE sesuai hasil
            pemeriksaan ini.''', '''                value="1" aria-describedby="ams-confirmation-help" />
            <span>Saya telah melakukan tindakan <strong>{{ $ticket->service_label }}</strong> melalui AMS BSrE sesuai hasil pemeriksaan ini.</span>''')
    s = once(s, '<p class="small muted">Centang hanya jika', '<p class="ams-confirmation-help" id="ams-confirmation-help">Centang hanya jika')
    return once(s, '    </div>\n@endif\n<div class="ams-actions">', '    </section>\n@endif\n<div class="ams-actions">')

TICKET_CSS = r"""
/* TTE_UI_HOTFIX_TERMS_AMS_V180 */
@media screen {
    #ams-verification-form .ams-confirmation {
        padding: 16px; background: var(--tte-panel, #fff);
        color: var(--ink, #253247); border: 1px solid var(--tte-control-border, #8a887e);
        border-radius: 10px; min-width: 0;
    }
    #ams-verification-form .ams-confirmation h3 {
        margin: 0 0 12px; font-size: 15px; font-weight: 750; color: inherit;
    }
    #ams-verification-form .ams-confirmation-choice {
        display: grid; grid-template-columns: 22px minmax(0,1fr); align-items: start; gap: 12px;
        padding: 14px; min-height: 48px; border: 1px solid var(--tte-control-border, #8a887e);
        border-radius: 8px; background: var(--tte-raised, #f4f5f6); color: inherit;
        font-size: 14px; font-weight: 500; line-height: 1.55; cursor: pointer;
    }
    #ams-verification-form #ams-action-confirmed {
        appearance: auto; width: 22px; height: 22px; min-height: 0; margin: 0;
        padding: 0; box-shadow: none; accent-color: var(--tte-primary, #17654e); cursor: pointer;
    }
    #ams-verification-form .ams-confirmation-choice:has(input:checked) {
        background: #e1ebdb; color: #23452d; border-color: #527148;
    }
    html[data-theme='dark'] #ams-verification-form .ams-confirmation {
        color: var(--catalog-text); background: var(--catalog-panel);
    }
    html[data-theme='dark'] #ams-verification-form .ams-confirmation-choice {
        background: var(--catalog-raised);
    }
    html[data-theme='dark'] #ams-verification-form .ams-confirmation-choice:has(input:checked) {
        background: #233c57; color: #e1e9ff; border-color: #a5b4fc;
    }
    #ams-verification-form .ams-confirmation-choice:focus-within {
        outline: 2px solid var(--tte-focus-ring, #435237); outline-offset: 3px;
    }
    #ams-verification-form .ams-confirmation-help {
        margin: 12px 0 0; color: inherit; font-size: 12px; line-height: 1.65;
    }
    #ams-verification-form .ams-actions {
        position: static; inset: auto; z-index: auto; margin-top: 16px;
        justify-content: flex-end; gap: 10px;
    }
    #ams-verification-form .ams-actions [hidden] { display: none !important; }
    @media (max-width: 540px) {
        #ams-verification-form .ams-actions .btn { flex: 1 1 100%; }
    }
}
"""

def ticket_css(s):
    s = once(s, "    position: sticky;\n    bottom: 12px;\n    z-index: 3;", "    position: static;\n    z-index: auto;")
    s = once(s, "    .tte-compact-workspace .ams-actions {\n        bottom: 6px;\n    }\n", "")
    return s.rstrip() + "\n" + TICKET_CSS

def main():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("--check", action="store_true")
    args = parser.parse_args()
    root = Path.cwd().resolve()
    if not (root/"artisan").is_file() or (root/"VERSION").read_text().strip() != "1.8.0":
        raise ValueError("Run from TTE-Ticketing v1.8.0 root")
    edits = {
        "resources/views/public/request.blade.php": request_view,
        "public/js/tte-request.js": request_js,
        "public/css/tte-request.css": lambda s: s.rstrip()+"\n"+REQUEST_CSS,
        "resources/views/tickets/ams-fields.blade.php": ams_view,
        "public/css/tte-ticket.css": ticket_css,
    }
    src = {}
    for path in edits:
        p = root/path
        if not p.is_file() or p.is_symlink():
            raise ValueError("Invalid target: "+path)
        src[path] = p.read_bytes()
    marked = [MARK.encode() in data for data in src.values()]
    if all(marked):
        print("Hotfix already installed; no changes.")
        return
    if any(marked):
        raise ValueError("Partial hotfix detected; restore original files first.")
    out = {}
    for path, data in src.items():
        raw = data.decode("utf-8")
        updated = edits[path](raw.replace("\r\n","\n"))
        if "\r\n" in raw:
            updated = updated.replace("\n","\r\n")
        out[path] = updated.encode("utf-8")
        print("MOD", path)
    if args.check:
        print("CHECK OK; no files modified.")
        return
    backup = Path(tempfile.mkdtemp(prefix=root.name+"-ui-hotfix-backup-", dir=root.parent))
    for path in src:
        dest = backup/path
        dest.parent.mkdir(parents=True, exist_ok=True)
        shutil.copy2(root/path, dest)
    def write(path, data):
        p = root/path
        with tempfile.NamedTemporaryFile(dir=p.parent, delete=False) as f:
            tmp = Path(f.name)
            f.write(data)
        try:
            shutil.copymode(p,tmp)
            os.replace(tmp,p)
        finally:
            if tmp.exists():
                tmp.unlink()
    written = []
    try:
        for path, data in out.items():
            write(path,data)
            written.append(path)
    except BaseException:
        for path in written:
            write(path,src[path])
        raise
    print("Hotfix installed. Backup:", backup)
    print("Run: php artisan optimize:clear && php artisan view:cache")

if __name__ == "__main__":
    main()
