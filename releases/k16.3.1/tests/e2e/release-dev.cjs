// Run from the release directory after KaikondbRouteSmokeTest.
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const { chromium } = require('playwright-core');

(async () => {
    const { createServer } = await import('vite');
    const original = process.cwd();
    const html = fs.readFileSync(path.resolve(process.env.KAIKON_E2E_HTML, 'record-edit.html'), 'utf8');
    const root = fs.mkdtempSync(path.resolve('.dev-test-'));
    const release = path.join(root, 'releases/k2');
    const shared = path.join(root, 'share/public/hot');
    const sibling = path.join(root, 'releases/k1/bootstrap/cache/vite.hot');
    let server, browser;
    try {
        for (const file of [shared, sibling]) {
            fs.mkdirSync(path.dirname(file), {recursive:true});
            fs.writeFileSync(file, 'http://127.0.0.1:1');
        }
        fs.mkdirSync(path.join(release, 'bootstrap/cache'), {recursive:true});
        for (const file of ['resources', 'package.json', 'vite.config.js', 'build-assets.js', 'postcss.config.js', 'tailwind.config.js']) {
            fs.cpSync(file, path.join(release, file), {recursive:true});
        }
        process.chdir(release);
        server = await createServer({logLevel:'error', server:{host:'127.0.0.1', port:0}});
        await server.listen();
        const origin = fs.readFileSync('bootstrap/cache/vite.hot', 'utf8');
        assert.equal(origin, 'http://127.0.0.1:'+server.httpServer.address().port);
        for (const file of [shared, sibling]) assert.equal(fs.readFileSync(file, 'utf8'), 'http://127.0.0.1:1');
        browser = await chromium.launch({channel:'msedge', headless:true});
        const page = await browser.newPage();
        page.setDefaultTimeout(8000);
        const errors = [];
        page.on('pageerror', error => errors.push(error.message));
        page.on('response', res => { if (res.status() >= 400) errors.push(res.url()); });
        await page.route('**/*', route => {
            const url = new URL(route.request().url());
            if (url.pathname === '/edit') {
                return route.fulfill({contentType:'text/html; charset=utf-8',
                    body:html.replace(/https?:\/\/[^/"]+\/(?=(js|themes|fonts)\/)/g, origin+'/resources/')});
            }
            return url.origin === origin ? route.continue() : route.abort();
        });
        await page.goto(origin+'/edit');
        assert.deepEqual(errors, []);
        assert.ok(await page.evaluate(() => !!window.bootstrap && !!window.hljs));
        const toggle = page.locator('#municipalityOnlySelected');
        assert.ok(await toggle.isChecked());
        await toggle.uncheck();
        await page.locator('input[name=memo]').fill('記録編集');
        assert.deepEqual(errors, []);
        console.log('isolated hot file, classic scripts and record editor passed');
    } finally {
        await browser?.close();
        await server?.close();
        process.chdir(original);
        fs.rmSync(root, {recursive:true, force:true});
    }
})();
