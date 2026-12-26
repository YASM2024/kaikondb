const { chromium } = require('playwright-core');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const http = require('node:http');

const stage = path.resolve(process.env.KAIKON_ASSET_STAGE);
const types = {'.js':'text/javascript','.css':'text/css','.svg':'image/svg+xml','.ico':'image/x-icon','.ttf':'font/ttf'};
let version = 'old', searches = 0;
const failures = [], hits = [];
const server = http.createServer((req, res) => {
    const origin = 'http://127.0.0.1:'+server.address().port;
    const url = new URL(req.url, origin).pathname;
    if (/^\/(login|home|photos|config)$/.test(url)) {
        const html = fs.readFileSync(path.join(stage, version+'-'+url.slice(1)+'.html'),'utf8');
        const host = html.match(/https?:\/\/[^/]+(?=\/build\/)/)[0];
        res.writeHead(200, {'Content-Type':'text/html; charset=utf-8','Cache-Control':'no-cache'});
        return res.end(html.replaceAll(host, origin).replaceAll(host.replaceAll('/','\\/'), origin)
            .replace(/<script[^>]+src="https:\/\/[^>]+>[\s\S]*?<\/script>|<link[^>]+href="https:\/\/[^>]+>/g,''));
    }
    if (url.startsWith('/build/')) {
        const file = path.resolve(stage, '.'+url);
        if (!file.startsWith(stage+path.sep) || !fs.existsSync(file) || !types[path.extname(file)]) {
            failures.push(url);
            res.writeHead(404);
            return res.end();
        }
        hits.push(url);
        res.writeHead(200, {'Content-Type':types[path.extname(file)],'Cache-Control':'public,max-age=31536000,immutable'});
        return res.end(fs.readFileSync(file));
    }
    if (url === '/photos/search') searches++;
    res.writeHead(200, {'Content-Type':'application/json'});
    res.end(JSON.stringify({data:[],total:0,current_page:1,last_page:1}));
});

(async () => {
    const { build } = await import('vite');
    const compile = async value => {
        const { output } = await build({
            configFile:false, base:'./', logLevel:'silent',
            plugins:[{name:'lazy-fixture', resolveId:id=>['entry.js','lazy.js'].includes(id) ? id : null,
                load:id=>id==='entry.js' ? "export const load=()=>import('lazy.js')"
                    : id==='lazy.js' ? 'export default '+value : null}],
            build:{outDir:path.join(stage,'build/lazy'), emptyOutDir:false,
                rollupOptions:{input:'entry.js',preserveEntrySignatures:'strict'}},
        });
        return '/build/lazy/'+output.find(chunk=>chunk.isEntry).fileName;
    };
    const browser = await chromium.launch({channel:'msedge',headless:true});
    try {
        await new Promise(resolve => server.listen(0,'127.0.0.1',resolve));
        const base = 'http://127.0.0.1:'+server.address().port;
        const page = await browser.newPage();
        page.setDefaultTimeout(5000);
        await page.addInitScript(() => { window.Chart = class {}; });
        page.on('pageerror', e => failures.push(e.message));
        page.on('requestfailed', req => { if (req.url().includes('/build/')) failures.push(req.url()); });
        await page.goto(base+'/login');
        await page.evaluate(async url => { window.oldLoad = (await import(url)).load; }, await compile(1));
        const next = await compile(2);
        assert.equal(await page.evaluate(async () => (await window.oldLoad()).default), 1);
        assert.equal(await page.evaluate(async url => (await (await import(url)).load()).default, next), 2);
        console.log('lazy imports passed');
        for (const name of ['home','login','photos','config']) {
            let first;
            for (version of ['old','new','new','old']) {
                if (first) await page.reload({waitUntil:'networkidle'});
                else await page.goto(base+'/'+name,{waitUntil:'networkidle'});
                const urls = await page.locator('script[src],link[rel=stylesheet]').evaluateAll(nodes =>
                    nodes.map(n => n.src || n.href).filter(url => url.includes('/build/')));
                assert.ok(urls.length >= 2);
                first ??= urls;
                assert.equal(new Set(urls).size, urls.length);
                if (version === 'old') assert.deepEqual(urls,first);
                else assert.ok(urls.every(url => !first.includes(url)));
                if (name === 'photos') {
                    const count = searches;
                    await page.evaluate(() => document.forms.search.requestSubmit());
                    await page.waitForLoadState('networkidle');
                    await page.waitForFunction(() => performance.getEntriesByType('resource').filter(r=>r.name.includes('/photos/search')).length >= 2);
                    assert.equal(searches,count+1);
                }
                if (name === 'login') assert.ok(await page.evaluate(() => !!window.Alpine));
                if (name === 'config') {
                    const checkbox = page.locator('input[name=confirm]');
                    await checkbox.check();
                    assert.ok(await checkbox.isChecked());
                }
                if (name === 'home') assert.ok(await page.evaluate(() => !!window.bootstrap));
            }
            console.log(name, 'passed');
        }
        assert.ok(hits.length);
        assert.deepEqual(failures,[]);
    } finally {
        await browser.close();
        server.close();
    }
})();
