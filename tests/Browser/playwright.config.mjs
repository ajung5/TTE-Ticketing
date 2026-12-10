import { defineConfig } from '@playwright/test';

const url = new URL(process.env.QA_BASE_URL || 'http://127.0.0.1:8765');
if (url.protocol !== 'http:' ||
    !['localhost', '127.0.0.1', '[::1]'].includes(url.hostname) ||
    url.pathname !== '/' || url.username || url.password || url.search || url.hash) {
    throw new Error('QA_BASE_URL must be a local HTTP origin; never use production.');
}

export default defineConfig({
    testDir: './specs',
    reporter: 'list',
    use: { baseURL: url.origin, browserName: 'chromium', trace: 'retain-on-failure' },
    projects: [
        { name: 'desktop', use: { viewport: { width: 1280, height: 800 } } },
        { name: 'mobile', use: { viewport: { width: 390, height: 844 }, isMobile: true, hasTouch: true } },
    ],
});
