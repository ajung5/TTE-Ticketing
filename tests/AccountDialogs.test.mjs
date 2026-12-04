import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { test } from 'node:test';
import vm from 'node:vm';

const bundle = readFileSync(new URL('../public/js/tte-app.js', import.meta.url), 'utf8');
const source = bundle
    .split('/* ===== BEGIN account-dialogs ===== */')[1]
    .split('/* ===== END account-dialogs ===== */')[0];
class Element {
    constructor(name = '') {
        this.name = name;
        this.value = '';
        this.defaultValue = '';
        this.dataset = {};
        this.handlers = {};
        this.attributes = {};
        this.disabled = false;
        this.hidden = false;
        this.textContent = '';
        this.focused = 0;
        this.open = false;
    }
    addEventListener(name, fn) {
        (this.handlers[name] ??= []).push(fn);
    }
    async emit(type) {
        const event = {
            defaultPrevented: false,
            preventDefault() {
                this.defaultPrevented = true;
            },
        };
        for (const fn of this.handlers[type] ?? []) await fn(event);
        return event;
    }
    setAttribute(name, value) {
        this.attributes[name] = value;
    }
    removeAttribute(name) {
        delete this.attributes[name];
    }
    focus() {
        this.focused++;
    }
    showModal() {
        this.open = true;
    }
    close() {
        this.open = false;
        this.emit('close');
    }
}
function setup(
    response = {
        ok: true,
        status: 200,
        json: async () => ({
            message: 'Tersimpan',
            csrf_token: 'new-token',
            user: {
                name: '<img onerror=alert(1)>',
                email: 'user@example.test',
                initials: 'AB',
                avatar: 'AB',
            },
        }),
    },
) {
    const profile = new Element(),
        logout = new Element(),
        trigger = new Element(),
        logoutTrigger = new Element(),
        logoutButton = new Element(),
        closeProfile = new Element(),
        closeLogout = new Element(),
        name = new Element(),
        avatar = new Element(),
        meta = new Element();
    const token = new Element('_token');
    token.value = token.defaultValue = 'old-token';
    const otherToken = new Element('_token');
    otherToken.value = otherToken.defaultValue = 'old-token';
    const field = new Element('name');
    field.value = field.defaultValue = 'Nama Lama';
    field.dataset.profileField = 'name';
    const password = new Element('current_password');
    password.value = 'secret';
    const method = new Element('_method');
    method.value = 'PATCH';
    const submit = new Element();
    const feedback = new Element();
    feedback.hidden = true;
    const form = new Element();
    form.action = '/profile';
    form.fields = [token, field, password, method];
    form.elements = { namedItem: (name) => form.fields.find((el) => el.name === name) };
    form.reportValidity = () => true;
    form.reset = () => {
        for (const el of form.fields) el.value = el.defaultValue;
    };
    form.querySelector = () => feedback;
    form.querySelectorAll = (selector) =>
        selector === '[aria-invalid]'
            ? form.fields.filter((el) => el.attributes['aria-invalid'])
            : selector === 'input[type="password"]'
              ? [password]
              : [];
    profile.querySelectorAll = (selector) =>
        selector === '[data-account-close]'
            ? [closeProfile]
            : selector === '[data-account-form]'
              ? [form]
              : [token, field, password, method, submit, closeProfile];
    logout.querySelectorAll = (selector) =>
        selector === '[data-account-close]' ? [closeLogout] : [];
    logoutTrigger.querySelector = () => logoutButton;
    const document = {
        getElementById: (id) => (id === 'tte-profile-dialog' ? profile : logout),
        querySelector: () => meta,
        querySelectorAll: (selector) =>
            ({
                '[data-account-open]': [trigger],
                '[data-account-logout]': [logoutTrigger],
                'input[name="_token"]': [token, otherToken],
                '[data-account-name]': [name],
                '[data-account-avatar]': [avatar],
                '[data-profile-field]': [field],
            })[selector] ?? [],
    };
    const requests = [];
    vm.runInNewContext(source, {
        document,
        FormData: class {
            constructor(form) {
                this.data = Object.fromEntries(
                    form.fields.filter((el) => !el.disabled).map((el) => [el.name, el.value]),
                );
            }
        },
        fetch: async (...args) => {
            requests.push(args);
            return typeof response === 'function' ? await response() : response;
        },
    });
    return {
        profile,
        logout,
        trigger,
        logoutTrigger,
        logoutButton,
        closeProfile,
        closeLogout,
        feedback,
        form,
        field,
        password,
        submit,
        token,
        otherToken,
        name,
        avatar,
        meta,
        requests,
    };
}
test('opens profile without navigation and restores trigger focus after cancel', async () => {
    const c = setup();
    assert.equal((await c.trigger.emit('click')).defaultPrevented, true);
    assert.equal(c.profile.open, true);
    c.field.value = 'Unsaved';
    await c.closeProfile.emit('click');
    assert.equal(c.profile.open, false);
    assert.equal(c.trigger.focused, 1);
    assert.equal(c.field.value, 'Nama Lama');
    assert.equal(c.password.value, '');
});
test('logout trigger opens confirmation and cancel sends no request', async () => {
    const c = setup();
    assert.equal((await c.logoutTrigger.emit('submit')).defaultPrevented, true);
    assert.equal(c.logout.open, true);
    await c.closeLogout.emit('click');
    assert.equal(c.logout.open, false);
    assert.equal(c.logoutButton.focused, 1);
    assert.equal(c.requests.length, 0);
});
test('saving updates visible user text and every csrf token without leaving the page', async () => {
    const c = setup();
    await c.trigger.emit('click');
    await c.form.emit('submit');
    assert.equal(c.requests.length, 1);
    assert.equal(c.requests[0][1].body.data._token, 'old-token');
    assert.equal(c.requests[0][1].body.data._method, 'PATCH');
    assert.equal(c.requests[0][1].credentials, 'same-origin');
    assert.equal(c.name.textContent, '<img onerror=alert(1)>');
    assert.equal(c.avatar.textContent, 'AB');
    assert.equal(c.field.defaultValue, '<img onerror=alert(1)>');
    assert.equal(c.token.value, 'new-token');
    assert.equal(c.otherToken.value, 'new-token');
    assert.equal(c.otherToken.defaultValue, 'new-token');
    assert.equal(c.meta.content, 'new-token');
    assert.equal(c.password.value, '');
    assert.equal(c.feedback.dataset.state, 'success');
    assert.equal(c.profile.open, true);
    assert.equal(c.submit.disabled, false);
});
test('validation stays in the modal and marks fields without mutating persisted values', async () => {
    const c = setup({
        ok: false,
        status: 422,
        json: async () => ({ errors: { name: ['Nama tidak valid.'] } }),
    });
    await c.form.emit('submit');
    assert.equal(c.feedback.textContent, 'Nama tidak valid.');
    assert.equal(c.field.attributes['aria-invalid'], 'true');
    assert.equal(c.field.defaultValue, 'Nama Lama');
    assert.equal(c.token.value, 'old-token');
    assert.equal(c.submit.disabled, false);
});
for (const status of [401, 419, 429, 500]) {
    test(`HTTP ${status} shows feedback and restores the controls`, async () => {
        const c = setup({ ok: false, status, json: async () => ({}) });
        await c.form.emit('submit');
        assert.equal(c.feedback.dataset.state, 'error');
        assert.equal(c.feedback.hidden, false);
        assert.equal(c.submit.disabled, false);
        assert.equal(c.requests.length, 1);
    });
}
test('network failure reports uncertainty without automatic retry', async () => {
    const c = setup(async () => {
        throw new Error('offline');
    });
    await c.form.emit('submit');
    assert.match(c.feedback.textContent, /belum dapat dipastikan/);
    assert.equal(c.requests.length, 1);
    assert.equal(c.submit.disabled, false);
});
test('prevents duplicate submissions and closing during a pending save', async () => {
    let finish;
    const c = setup(
        () =>
            new Promise((resolve) => {
                finish = resolve;
            }),
    );
    await c.trigger.emit('click');
    const saving = c.form.emit('submit');
    await c.form.emit('submit');
    assert.equal(c.requests.length, 1);
    assert.equal(c.submit.disabled, true);
    assert.equal((await c.profile.emit('cancel')).defaultPrevented, true);
    await c.closeProfile.emit('click');
    assert.equal(c.profile.open, true);
    finish({
        ok: true,
        status: 200,
        json: async () => ({ message: 'Tersimpan', csrf_token: 'new' }),
    });
    await saving;
    assert.equal(c.submit.disabled, false);
    assert.equal(c.profile.dataset.busy, 'false');
});
