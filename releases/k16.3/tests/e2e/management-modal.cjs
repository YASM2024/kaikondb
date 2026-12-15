// Set KAIKON_E2E_HTML to the fixture directory used by ManagementModalTest.
const { chromium } = require('playwright-core');
const assert = require('node:assert/strict');
const path = require('node:path');
const fs = require('node:fs');

(async () => {
    const fixtures = process.env.KAIKON_E2E_HTML;
    const assets = path.resolve(__dirname, '../../../../share/public');
    const browser = await chromium.launch({
        channel: 'msedge', headless: true, ignoreDefaultArgs: ['--hide-scrollbars'],
    });
    try {
        const page = await browser.newPage();
        page.setDefaultTimeout(4000);
        const errors = [];
        page.on('pageerror', error => errors.push(error.message));
        for (const tab of ['users', 'roles', 'tags', 'invalid']) {
            const html = fs.readFileSync(path.join(fixtures, tab + '.html'), 'utf8');
            const origin = new URL(html.match(/src="([^"]+\/js\/bootstrap.bundle.min.js)"/)[1]).origin;
            await page.unrouteAll();
            await page.route('**/*', route => {
                const url = new URL(route.request().url());
                if (url.origin !== origin) return route.abort();
                if (url.pathname === '/admin/users') return route.fulfill({ contentType: 'text/html', body: html });
                const file = path.resolve(assets, '.' + url.pathname);
                return file.startsWith(assets + path.sep) && fs.existsSync(file)
                    ? route.fulfill({ path: file }) : route.abort();
            });
            await page.goto(origin + '/admin/users?tab=' + tab);
            if (tab === 'users') {
                const patterns = await page.locator('#userModal').evaluate(modal => {
                    const roles = modal.querySelector('#rolesRow');
                    const tags = modal.querySelector('#tagsRow');
                    const patterns = [0, 1, 2].map(count => {
                        roles.classList.toggle('d-none', count < 1);
                        tags.classList.toggle('d-none', count < 2);
                        return [...modal.querySelectorAll('.zebra:not(.d-none)')]
                            .map(row => getComputedStyle(row).backgroundColor);
                    });
                    return patterns;
                });
                for (const colors of patterns) {
                    assert.equal(colors[0], 'rgba(0, 0, 0, 0)');
                    assert.equal(colors[1], 'rgb(233, 236, 239)');
                    colors.forEach((color, i) => assert.equal(color, colors[i % 2]));
                }
            }
            const modal = page.locator('#createModal');
            if (tab === 'invalid') {
                await modal.locator('.invalid-feedback').waitFor();
                assert.equal(await modal.locator('[name=name]').inputValue(), '地域');
                assert.ok(await page.locator('#managementRows button.btn-outline-danger').isDisabled());
                continue;
            }
            for (const width of [1280, 390]) {
                await page.setViewportSize({ width, height: 850 });
                await page.evaluate(() => {
                    document.body.style.minHeight = '200vh';
                    window.positions = new Set();
                    function measure() {
                        const bounds = ['.card-header', '.fixed-top > :first-child'].map(selector => {
                            const { x, width } = document.querySelector(selector).getBoundingClientRect();
                            return [x, width];
                        });
                        window.positions.add(JSON.stringify(bounds));
                        window.frame = requestAnimationFrame(measure);
                    }
                    measure();
                });
                const add = page.locator('.card-header').getByRole('button', { name: '追加', exact: true });
                const a = await add.boundingBox();
                const b = await page.locator('#countPill').boundingBox();
                assert.ok(a.x + a.width <= b.x && Math.abs(a.y + a.height / 2 - b.y - b.height / 2) < 2);
                await add.click();
                await modal.locator('input[name=name]').fill('テスト');
                assert.equal(await modal.locator('input[required]').count(), { users: 4, roles: 2, tags: 1 }[tab]);
                await modal.getByText('キャンセル').click();
                await modal.waitFor({ state: 'hidden' });
                await page.locator('.modal-backdrop').waitFor({ state: 'detached' });
                const positions = await page.evaluate(async () => {
                    await new Promise(requestAnimationFrame);
                    cancelAnimationFrame(window.frame);
                    return [...window.positions];
                });
                assert.equal(positions.length, 1, positions.join(' → '));
            }
        }
        assert.deepEqual(errors, []);
        console.log('3 tabs at 2 widths, error recovery and disabled delete passed');
    } finally {
        await browser.close();
    }
})();
