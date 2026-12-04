import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { test } from 'node:test';
import vm from 'node:vm';

const source = readFileSync(new URL('../public/js/tte-request.js', import.meta.url), 'utf8');
const blade = readFileSync(new URL('../resources/views/public/request.blade.php', import.meta.url), 'utf8');

class Element {
    constructor() {
        this.value = '';
        this.hidden = false;
        this.disabled = false;
        this.checked = false;
        this.textContent = '';
        this.handlers = new Map();
        this.focused = 0;
        this.open = false;
        this.opened = 0;
        this.closed = 0;
    }
    addEventListener(type, fn) {
        const list = this.handlers.get(type) || [];
        list.push(fn);
        this.handlers.set(type, list);
    }
    dispatchEvent(event) {
        for (const fn of this.handlers.get(event.type) || []) fn(event);
        return !event.defaultPrevented;
    }
    emit(type, options = {}) {
        const event = { type, defaultPrevented: false, preventDefault() { this.defaultPrevented = true; }, ...options };
        this.dispatchEvent(event);
        return event;
    }
    focus() { this.focused++; }
    showModal() { assert.equal(this.open, false); this.open = true; this.opened++; }
    close() { assert.equal(this.open, true); this.open = false; this.closed++; }
    checkValidity() { return true; }
    setPointerCapture() {}
    getBoundingClientRect() { return { left: 0, top: 0, width: 620, height: 185 }; }
    toDataURL() { return 'data:image/png;base64,test'; }
    getContext() { return { beginPath() {}, moveTo() {}, lineTo() {}, stroke() {}, clearRect() {} }; }
}

const states = {
    expired: { state: 'expired', recommended_service: 'Pembaruan', recommended_label: 'Pembaruan Sertifikat Elektronik', expires_label: '25 November 2020', message: 'Sertifikat Elektronik Anda telah kedaluwarsa.' },
    active: { state: 'active', recommended_service: 'Reset Passphrase', recommended_label: 'Reset Passphrase', expires_label: '1 Januari 2099', message: 'Sertifikat Elektronik Anda masih aktif.' },
    unissued: { state: 'unissued', recommended_service: 'Pendaftaran', recommended_label: 'Penerbitan Sertifikat Elektronik', expires_label: null, message: 'Sertifikat Elektronik Anda belum pernah terbit.' },
    revoked: { state: 'revoked', recommended_service: 'Pendaftaran', recommended_label: 'Penerbitan Sertifikat Elektronik', expires_label: '1 Januari 2099', message: 'Sertifikat Elektronik Anda telah dicabut.' },
    unknown: { state: 'unknown', recommended_service: null, recommended_label: null, expires_label: null, message: 'Perlu verifikasi petugas.' },
};

async function setup(state, serverError = false) {
    const elements = new Map();
    const get = (id) => {
        if (['data-tte-ticket-copy', 'tte-ux-ticket-number', 'tte-ux-copy-feedback'].includes(id)) return null;
        if (id === 'certificate-server-warning' && !serverError) return null;
        if (!elements.has(id)) elements.set(id, new Element());
        return elements.get(id);
    };
    const form = get('tte-public-form');
    form.dataset = { lookupUrl: '/permohonan/cek-nik' };
    form.querySelector = get;
    get('email-help-modal').querySelector = get;
    get('email-help-modal').hidden = true;
    get('certificate-warning').querySelector = () => get('certificate-close');
    if (serverError) get('certificate-server-warning').querySelector = () => get('certificate-server-close');
    get('signature-pad').width = 620;
    get('signature-pad').height = 185;
    get('terms-content').clientHeight = 300;
    get('terms-content').scrollHeight = 1500;
    get('terms-content').scrollTop = 0;
    const jobs = [];
    const document = { getElementById: get, querySelector: () => null, addEventListener() {} };
    vm.runInNewContext(source, {
        document, HTMLElement: Element, AbortController, Event: class { constructor(type) { this.type = type; } },
        setTimeout: (fn) => { jobs.push(fn); return jobs.length; }, clearTimeout() {},
        fetch: async () => ({ ok: true, json: async () => ({ status: 'found', email: 'test@subang.go.id', certificate: states[state] }) }),
    });
    get('nik').value = '3273010101010001';
    // Set directly for the fallback test, so the initial error is still visible until edits.
    if (!serverError) {
        get('nik').emit('input');
        await jobs.shift()();
        get('no_wa').value = '85812341234';
        get('terms-content').scrollTop = 1200;
        get('terms-content').emit('scroll');
        const consent = get('[name="persetujuan"]');
        consent.checked = true;
        consent.emit('change');
        get('signature-pad').emit('pointerdown', { isPrimary: true, pointerId: 1, clientX: 1, clientY: 1 });
        get('signature-pad').emit('pointermove', { isPrimary: true, clientX: 10, clientY: 10 });
    }
    const choose = (value) => { get('layanan').value = value; get('layanan').emit('change'); };
    return { get, form, choose };
}

for (const [state, wrong] of [['expired', 'Reset Passphrase'], ['active', 'Pembaruan'], ['unissued', 'Reset Passphrase'], ['unissued', 'Pembaruan'], ['revoked', 'Pembaruan']]) {
    test(`${state}: ${wrong} warns only after click and allows correction`, async () => {
        const { get, form, choose } = await setup(state);
        choose(wrong);
        const warning = get('certificate-warning');
        const submit = get('public-submit');
        assert.equal(!warning.open, true);
        assert.equal(submit.disabled, false);
        assert.equal(submit.emit('click').defaultPrevented, true);
        assert.equal(!warning.open, false);
        assert.equal(warning.opened, 1);
        assert.match(get('certificate-warning-message').textContent, /Silakan pilih layanan/);
        const expiry = get('certificate-warning-expiry');
        assert.equal(expiry.hidden, states[state].expires_label === null);
        if (states[state].expires_label) assert.ok(expiry.textContent.includes(states[state].expires_label));
        assert.equal(get('signature_data').value, '');
        get('certificate-warning-action').emit('click');
        assert.equal(get('layanan').value, states[state].recommended_service);
        assert.equal(!warning.open, true);
        assert.equal(submit.disabled, false);
        assert.equal(submit.emit('click').defaultPrevented, false);
        assert.equal(form.emit('submit').defaultPrevented, false);
        assert.match(get('signature_data').value, /^data:image\/png/);
        assert.equal(submit.disabled, true);
    });
}

test('keyboard submit blocks mismatch; changing identity or service resets the warning', async () => {
    const { get, form, choose } = await setup('expired');
    choose('Reset Passphrase');
    assert.equal(form.emit('submit').defaultPrevented, true);
    assert.equal(!get('certificate-warning').open, false);
    choose('Pendaftaran');
    assert.equal(!get('certificate-warning').open, true);
    assert.equal(form.emit('submit').defaultPrevented, true);
    assert.equal(!get('certificate-warning').open, false);
    get('nik').value = '123';
    get('nik').emit('input');
    assert.equal(!get('certificate-warning').open, true);
    assert.equal(get('public-submit').disabled, true);
});

test('correct service submits without certificate warning', async () => {
    const { get, form, choose } = await setup('active');
    choose('Reset Passphrase');
    assert.equal(get('public-submit').emit('click').defaultPrevented, false);
    assert.equal(form.emit('submit').defaultPrevented, false);
    assert.equal(!get('certificate-warning').open, true);
});

test('unknown status preserves existing manual verification policy', async () => {
    const { get, form, choose } = await setup('unknown');
    choose('Pembaruan');
    assert.equal(get('public-submit').emit('click').defaultPrevented, false);
    assert.equal(form.emit('submit').defaultPrevented, false);
    assert.equal(!get('certificate-warning').open, true);
});

test('server-side mismatch fallback remains accessible and clears on edit', async () => {
    assert.match(blade, /<dialog\s+id="certificate-warning"[^>]*role="alertdialog"[^>]*aria-modal="true"/);
    assert.match(blade, /<dialog\s+id="certificate-server-warning"[^>]*role="alertdialog"[^>]*aria-modal="true"/);
    const { get, choose } = await setup('active', true);
    const warning = get('certificate-server-warning');
    assert.equal(!warning.open, false);
    assert.equal(warning.opened, 1);
    choose('Reset Passphrase');
    assert.equal(!warning.open, true);
});


test('close and Escape dismiss dialog without changing service or allowing mismatch', async () => {
    const { get, form, choose } = await setup('expired');
    choose('Reset Passphrase');
    const warning = get('certificate-warning');
    assert.equal(form.emit('submit').defaultPrevented, true);
    get('certificate-close').emit('click');
    assert.equal(warning.open, false);
    assert.equal(get('layanan').value, 'Reset Passphrase');
    assert.equal(get('layanan').focused, 1);
    assert.equal(form.emit('submit').defaultPrevented, true);
    assert.equal(warning.emit('cancel').defaultPrevented, true);
    assert.equal(warning.open, false);
    assert.equal(get('layanan').focused, 2);
    assert.equal(form.emit('submit').defaultPrevented, true);
    assert.equal(warning.opened, 3);
    assert.equal(get('signature_data').value, '');
});

test('server rejection modal supports dismissal without changing service', async () => {
    const { get } = await setup('active', true);
    const warning = get('certificate-server-warning');
    assert.equal(warning.open, true);
    get('certificate-server-close').emit('click');
    assert.equal(warning.open, false);
    assert.equal(get('layanan').focused, 1);
});


test('consent stays locked when hidden or partially read and unlocks only at the end', async () => {
    const { get, form, choose } = await setup('active', true);
    const terms = get('terms-content');
    const consent = get('[name="persetujuan"]');
    assert.equal(consent.disabled, true);
    terms.clientHeight = 0;
    terms.scrollHeight = 0;
    terms.emit('scroll');
    assert.equal(consent.disabled, true);
    terms.clientHeight = 300;
    terms.scrollHeight = 1500;
    terms.scrollTop = 1000;
    terms.emit('scroll');
    assert.equal(consent.disabled, true);
    consent.checked = true;
    consent.emit('change');
    assert.equal(consent.checked, false);
    assert.equal(form.emit('submit').defaultPrevented, true);
    terms.scrollTop = 1200;
    terms.emit('scroll');
    assert.equal(consent.disabled, false);
    assert.equal(consent.checked, false);
    terms.scrollTop = 0;
    terms.emit('scroll');
    assert.equal(consent.disabled, false);
});

test('short terms unlock only when the entire content is visible', async () => {
    const { get } = await setup('active', true);
    const terms = get('terms-content');
    terms.clientHeight = 300;
    terms.scrollHeight = 300;
    terms.emit('scroll');
    assert.equal(get('[name="persetujuan"]').disabled, false);
    assert.equal(get('[name="persetujuan"]').checked, false);
});
