const { chromium } = require('playwright-core');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');

(async () => {
    const browser = await chromium.launch({ channel: 'msedge' });
    try {
        const page = await browser.newPage();
        const styles = ['bootstrap.min.css', 'highlight.css', 'addstyle.css'];
        await page.route('**/*', route => {
            const file = path.basename(new URL(route.request().url()).pathname);
            if (styles.includes(file)) {
                return route.fulfill({ path: path.resolve(__dirname, '../../resources/static/themes/default/css', file) });
            }
            return route.abort();
        });
        const html = fs.readFileSync(process.env.KAIKON_NOTICE_HTML || 'tasks/0033-test.html', 'utf8');
        await page.setContent(html.replace(/<script\b[^>]*>[\s\S]*?<\/script>/gi, ''));
        const section = page.locator('.home-notices');
        for (const width of [1280, 390, 320]) {
            await page.setViewportSize({ width, height: 900 });
            assert.deepEqual(await section.locator('details').evaluateAll(
                items => items.map(item => item.open)), [true, false, false]);
            assert.ok(await section.evaluate(el => el.scrollWidth <= el.clientWidth &&
                el.getBoundingClientRect().right <= window.innerWidth));
            for (const item of await section.locator('details').all()) {
                const body = item.locator('p');
                const visible = await body.isVisible();
                await item.locator('summary').click({ timeout: 3000 });
                assert.equal(await body.isVisible(), !visible);
                await page.keyboard.press('Enter');
                assert.equal(await body.isVisible(), visible);
            }
            console.log(width, 'OK');
        }
    } finally {
        await browser.close();
    }
})();
