// Generate local fixtures with RegistrationTabsTest and KAIKON_E2E_HTML.
const { chromium } = require('playwright-core');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const assets = path.resolve(__dirname, '../../../../share/public');
const fixture = name => fs.readFileSync(path.join(process.env.KAIKON_E2E_HTML, name + '.html'), 'utf8');

(async () => {
    const browser = await chromium.launch({ channel: 'msedge' });
    try {
        for (const [search, resource, field] of [
            ['literatures', 'literatures', 'author'],
            ['specimens', 'specimens', 'locality'],
            ['species', 'records', 'memo'],
        ]) {
            const html = fixture(search);
            const origin = new URL(html.match(/id="tab-post"[^>]*href="([^"]+)"/)[1]).origin;
            const url = origin + '/' + search;
            const create = origin + '/' + resource + '/create';
            const page = await browser.newPage();
            page.setDefaultTimeout(5000);
            let loads = 0;
            const errors = [];
            page.on('pageerror', error => errors.push(error.message));
            await page.route('**/*', route => {
                const request = new URL(route.request().url());
                if (request.origin !== origin) return route.abort();
                if (request.href === url) return route.fulfill({ contentType: 'text/html', body: html });
                if (request.pathname === '/master/order/show_enabled') return route.fulfill({ json: [] });
                if (request.href === create) {
                    if (route.request().method() === 'POST') {
                        return route.fulfill({ contentType: 'text/html; charset=utf-8', body: '<p>送信先</p>' });
                    }
                    loads++;
                    return route.fulfill({ contentType: 'text/html', body: fixture(resource + '-create') });
                }
                const file = path.resolve(assets, '.' + request.pathname);
                if (file.startsWith(assets + path.sep) && fs.existsSync(file) && fs.statSync(file).isFile()) {
                    return route.fulfill({ path: file });
                }
                return route.fulfill({ json: { data: [], total: 0, last_page: 1, current_page: 1 } });
            });
            await page.goto(url);
            const keyword = page.locator('#pane-search input[type=text]').first();
            await keyword.fill('検索条件');
            await page.locator('#app').evaluate(app => app.append('検索結果 3ページ'));
            assert.equal(loads, 0);
            await page.click('#tab-post');
            assert.equal(page.url(), url);
            const frame = page.frameLocator('#pane-post iframe');
            const input = frame.locator('input[name=' + field + ']');
            await input.fill('入力途中');
            assert.equal(await frame.locator('main a[href]:not([target]):not([href^="#"])').count(), 0);
            assert.equal(await page.locator('#app').isVisible(), false);
            assert.deepEqual(await input.evaluate(el => [el.form.action, el.form.target]), [create, '_top']);
            await page.click('#tab-search');
            assert.equal(await keyword.inputValue(), '検索条件');
            assert.match(await page.locator('#app').innerText(), /検索結果 3ページ/);
            await page.setViewportSize({ width: 390, height: 844 });
            await page.click('#tab-post');
            assert.equal(await input.inputValue(), '入力途中');
            if (resource === 'records') {
                await frame.locator('#literatureSearchOpenBtn').click();
                await frame.locator('#literatureSearchModal.show .btn-close').click();
                await frame.locator('#literatureSearchModal').waitFor({ state: 'hidden' });
            }
            assert.equal(loads, 1);
            assert.deepEqual(errors, []);
            await Promise.all([
                page.waitForURL(create),
                input.evaluate(el => el.form.submit()),
            ]);
            assert.equal(await page.locator('p').innerText(), '送信先');
            await page.goto(create);
            assert.equal(await page.locator('input[name=' + field + ']').evaluate(el => el.form.target), '');
            await page.close();
            console.log(search, 'passed');
        }
    } finally {
        await browser.close();
    }
})();
