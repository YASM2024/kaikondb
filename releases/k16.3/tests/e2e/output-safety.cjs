// Generate the local Blade fixtures with OutputSafetyTest and KAIKON_E2E_HTML.
const { chromium } = require('playwright-core');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');

const fixture = file => fs.readFileSync(path.join(process.env.KAIKON_E2E_HTML, file), 'utf8');
const modules = path.resolve(__dirname, '../../../../share/public/js/components/photos');
const text = '蝶 <b>標本</b> & "観察" O\'Neil';

(async () => {
    const browser = await chromium.launch({ channel: 'msedge', headless: true });
    try {
        const page = await browser.newPage();
        page.setDefaultTimeout(4000);
        const errors = [];
        page.on('pageerror', error => errors.push(error.message));
        await page.route('**/*', route => {
            const url = new URL(route.request().url());
            if (url.origin !== 'https://fixture.test') return route.abort();
            if (url.pathname === '/detail') {
                return route.fulfill({ contentType: 'text/html; charset=utf-8',
                    body: fixture('detail.html') + '<button id="backBtn"></button>' });
            }
            if (['/utils.js', '/dom.js'].includes(url.pathname)) {
                return route.fulfill({ path: path.join(modules, url.pathname.slice(1)), contentType: 'text/javascript' });
            }
            if (url.pathname === '/photos/1/show') {
                return route.fulfill({ json: { id: 1, user_id: 2, photo_title: text, memo: text,
                    place: text, show_name: text, date: '2026', icon: 'test.png', url: '1.png' } });
            }
            return route.abort();
        });
        await page.goto('https://fixture.test/detail');
        await page.evaluate(async () => {
            window.photoBaseUrl = '/photos';
            (await import('/utils.js')).addModalEventListeners();
            const button = document.createElement('button');
            button.dataset.bsWhatever = '1';
            document.querySelector('#photoModal').dispatchEvent(new MouseEvent('show.bs.modal', { relatedTarget: button }));
        });
        await page.waitForSelector('#photoModal[code="1"]', { state: 'attached' });
        for (const selector of ['#ModalLabel', '[name=memo]', '[name=place]', '#openProfileBtn u']) {
            assert.equal(await page.locator(selector).textContent(), text);
            assert.equal(await page.locator(selector + ' b').count(), 0);
        }
        assert.deepEqual(errors, []);
        // Parse the rendered page again as HTML in Edge, without site scripts or networking.
        const viewer = await browser.newPage({ javaScriptEnabled: false });
        const css = fs.readFileSync(path.resolve(__dirname, '../../../../share/public/themes/default/css/bootstrap.min.css'), 'utf8');
        await viewer.route('**/*', route => route.abort());
        for (const locale of ['ja', 'en']) {
            for (const suffix of ['', '-preview']) {
                const html = fixture('expanded-' + locale + suffix + '.html');
                await viewer.setContent(html.replace('</head>', () => '<style>' + css + '</style></head>'));
                for (const width of [390, 767, 768, 867, 868, 1280]) {
                    await viewer.setViewportSize({ width, height: 800 });
                    assert.equal(await viewer.getByText('小画面用', { exact: true }).isVisible(), width <= 767);
                    assert.equal(await viewer.getByText('大画面用', { exact: true }).isVisible(), width > 767);
                    const sections = viewer.getByText('管理運営', { exact: true });
                    assert.equal(await sections.count(), 2);
                    assert.equal(await sections.first().isVisible(), width >= 868);
                    assert.equal(await sections.last().isVisible(), width < 868);
                }
                const paragraph = viewer.locator('p').filter({ hasText: '観察' });
                assert.equal(await paragraph.locator('strong').textContent(), '観察');
                assert.equal(await paragraph.locator('a').first().getAttribute('href'), '/photos');
                assert.equal(await paragraph.locator('[data-extra], [href^="ftp:"]').count(), 0);
                assert.equal(await paragraph.getAttribute('style'), null);
                assert.ok(!(await viewer.locator('body').textContent()).includes('除外するフォーム'));
            }
        }
        console.log('Photo text and expanded pages (ja/en, public/preview) passed');
    } finally {
        await browser.close();
    }
})();
