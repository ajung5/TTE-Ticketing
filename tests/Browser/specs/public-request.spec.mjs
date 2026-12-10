import { test, expect } from '@playwright/test';

test.beforeEach(async ({ page }, testInfo) => {
    const origin = new URL(testInfo.project.use.baseURL).origin;
    // Read-only smoke tests: no external calls, real NIK, or ticket submissions.
    await page.route('**/*', route => {
        const request = route.request();
        if (new URL(request.url()).origin !== origin ||
            !['GET', 'HEAD'].includes(request.method())) return route.abort();
        return route.continue();
    });
    await page.goto('/permohonan');
});

test('progressive form starts locked and email notice expands', async ({ page }) => {
    await expect(page.locator('#nik')).toBeVisible();
    await expect(page.locator('#request-details')).toBeHidden();
    await expect(page.locator('#email_display')).toHaveJSProperty('readOnly', true);
    await expect(page.locator('#public-submit')).toBeDisabled();
    await expect(page.locator('#signature-pad')).toBeVisible();

    const notice = page.locator('#email-access-notice');
    await expect(notice).toHaveJSProperty('open', false);
    await notice.locator('summary').click();
    await expect(notice).toHaveJSProperty('open', true);
    await notice.locator('summary').click();
    await expect(notice).toHaveJSProperty('open', false);
});

test('terms require scrolling and explicit consent, without enabling incomplete submission', async ({ page }) => {
    const dialog = page.locator('#terms-dialog');
    const content = page.locator('#terms-content');
    const done = page.locator('#terms-done');
    const consent = page.locator('[name="persetujuan"]');

    await expect(consent).toBeDisabled();
    await expect(consent).not.toBeChecked();
    await page.locator('#terms-open').click();
    await expect(dialog).toBeVisible();
    await expect(done).toBeDisabled();
    await page.keyboard.press('Escape');
    await expect(dialog).not.toBeVisible();
    await expect(consent).toBeDisabled();

    await page.locator('#terms-open').click();
    await expect.poll(() => content.evaluate(el => el.scrollHeight - el.clientHeight)).toBeGreaterThan(0);
    await content.evaluate(el => { el.scrollTop = el.scrollHeight; });
    await expect(done).toBeEnabled();
    await done.click();
    await expect(dialog).not.toBeVisible();
    await expect(consent).toBeEnabled();
    await expect(consent).not.toBeChecked();
    await consent.check();
    await expect(page.locator('#public-submit')).toBeDisabled();
});

for (const theme of ['light', 'dark']) {
    test(`terms text is readable and modal fits the viewport (${theme})`, async ({ page }) => {
        await page.evaluate(theme => { document.documentElement.dataset.theme = theme; }, theme);
        await page.locator('#terms-open').click();
        const dialog = page.locator('#terms-dialog');
        await expect(dialog).toBeVisible();
        await expect(page.locator('#terms-dialog-title')).toHaveCSS('color', 'rgb(255, 255, 255)');
        await expect(page.locator('#terms-content p').first()).toHaveCSS('color', 'rgb(255, 255, 255)');
        const bounds = await dialog.boundingBox();
        const viewport = page.viewportSize();
        expect(bounds).not.toBeNull();
        expect(bounds.x).toBeGreaterThanOrEqual(-1);
        expect(bounds.y).toBeGreaterThanOrEqual(-1);
        expect(bounds.x + bounds.width).toBeLessThanOrEqual(viewport.width + 1);
        expect(bounds.y + bounds.height).toBeLessThanOrEqual(viewport.height + 1);
        await expect(page.locator('#terms-content')).toBeVisible();
    });
}
