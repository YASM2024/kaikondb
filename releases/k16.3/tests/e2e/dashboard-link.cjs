// Generate fixtures with KAIKON_E2E_HTML and --filter="admin menu destinations".
const { chromium } = require('playwright-core');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const dir = process.env.KAIKON_E2E_HTML;
const assets = path.resolve(__dirname, '../../../../share/public');

(async () => {
    const files = fs.readdirSync(dir).filter(name => name.startsWith('dashboard-'));
    assert.equal(files.length, 21);
    const browser = await chromium.launch({ channel: 'msedge' });
    try {
        const page = await browser.newPage();
        await page.route('**/*', route => {
            const url = new URL(route.request().url());
            const file = path.resolve(assets, '.' + url.pathname);
            if (url.pathname.startsWith('/themes/') && file.startsWith(assets + path.sep)
                && fs.existsSync(file) && fs.statSync(file).isFile()) {
                return route.fulfill({ path: file });
            }
            return route.abort();
        });
        for (const width of [390, 1024, 1280]) {
            await page.setViewportSize({ width, height: 850 });
            for (const file of files) {
                await page.goto('about:blank');
                await page.setContent(fs.readFileSync(path.join(dir, file), 'utf8'));
                const gap = await page.getByRole('link', { name: '管理者メニューへ戻る' })
                    .evaluate(link => link.getBoundingClientRect().top -
                        document.querySelector('header nav').getBoundingClientRect().bottom);
                assert.ok(gap >= 8, `${file} at ${width}px: gap ${gap}px`);
            }
            console.log(width, files.length, 'passed');
        }
    } finally {
        await browser.close();
    }
})();
