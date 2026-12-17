// Run MasterCsvTest with INVENTORY=1 and the same KAIKON_E2E_HTML directory first.
const { chromium } = require('playwright-core');
const assert = require('node:assert/strict');
const path = require('node:path');
const fs = require('node:fs');
const headers = {
    order: 'code,order_ja,order,status',
    family: 'code,family_ja,family,status',
    species: 'code,species_ja,species,status',
    journal: 'journal_code,journal_name_ja,journal_name_en,category,publisher,url,provided_by,status',
    municipality: 'municipality_code,municipality_ja,municipality_en,status,delete_flg',
    landmark: 'code,label,lat,lon,pattern,sort_order',
};

(async () => {
    const browser = await chromium.launch({ channel: 'msedge' });
    const assets = path.resolve(__dirname, '../../resources');
    try {
        const page = await browser.newPage();
        page.setDefaultTimeout(4000);
        const errors = [];
        page.on('pageerror', error => errors.push(error.message));
        for (const [key, header] of Object.entries(headers)) {
            const html = fs.readFileSync(path.join(process.env.KAIKON_E2E_HTML, 'master-' + key + '.html'), 'utf8');
            const origin = new URL(html.match(/src="([^"]+\/js\/bootstrap.bundle.min.js)"/)[1]).origin;
            let status = 200;
            let rows = [];
            await page.unrouteAll();
            await page.route('**/*', route => {
                const url = new URL(route.request().url());
                if (url.origin !== origin) return route.abort();
                if (route.request().isNavigationRequest()) return route.fulfill({ contentType: 'text/html', body: html });
                if (route.request().resourceType() === 'fetch') return route.fulfill({ status, json: rows });
                const file = path.resolve(assets, '.' + url.pathname);
                return file.startsWith(assets + path.sep) && fs.existsSync(file)
                    ? route.fulfill({ path: file }) : route.abort();
            });
            const load = () => page.goto(origin + '/master/test?order_id=1&family_id=1', { waitUntil: 'networkidle' });
            const button = page.locator('#csvDownloadButton');
            const download = async () => {
                const [file] = await Promise.all([page.waitForEvent('download'), button.click()]);
                return fs.readFileSync(await file.path(), 'utf8').replace(/^\uFEFF/, '');
            };
            await load();
            assert.deepEqual(errors, []);
            assert.ok(await button.isEnabled(), key + ' empty CSV is disabled');
            const expected = header.split(',').map(field => '"' + field + '"').join(',');
            assert.equal(await download(), expected, key);
            if (key === 'order') {
                rows = [{ id: 1, code: '01', order_ja: 'テスト', order: 'Test', status: 1 }];
                await load();
                assert.ok(await button.isDisabled());
                await page.locator('tbody input[type=checkbox]').first().check();
                assert.ok((await download()).startsWith(expected + '\r\n"01",'));
            }
            status = 500;
            await load();
            assert.ok(await button.isDisabled(), key + ' failed load');
            assert.deepEqual(errors, []);
            console.log(key, 'passed');
        }
    } finally {
        await browser.close();
    }
})();
