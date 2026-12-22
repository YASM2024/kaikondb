const { chromium } = require('playwright-core');
const assert = require('node:assert/strict');
const { pathToFileURL } = require('node:url');
const path = require('node:path');

(async () => {
    const browser = await chromium.launch({ channel: 'msedge' });
    try {
        for (const width of [1280, 390, 320]) {
            const page = await browser.newPage({ viewport: { width, height: 900 } });
            await page.goto(pathToFileURL(path.resolve('tasks/0032.html')).href);
            assert.deepEqual(await page.locator('summary i').allTextContents(),
                ['重要なお知らせ', 'システム情報', '更新情報']);
            assert.match(await page.locator('details[open]').innerText(), /脆弱性/);
            assert.equal(await page.evaluate(() => document.documentElement.scrollWidth), width);
            if (width !== 320) {
                await page.screenshot({ path: 'tasks/0032-' + width + '.png', fullPage: true });
            }
            for (const item of await page.locator('details').all()) {
                const body = item.locator('p');
                const visible = await body.isVisible();
                await item.locator('summary').click();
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
