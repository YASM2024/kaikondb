import fs from 'node:fs';
import path from 'node:path';
import { build } from 'vite';
import { execFileSync } from 'node:child_process';

test('two releases build independent themes and scripts without shared originals', () => {
    const root = fs.mkdtempSync(path.resolve('.theme-test-'));
    try {
        const legacy = path.join(root, 'share/public/build/k0');
        fs.mkdirSync(legacy, {recursive:true});
        fs.writeFileSync(path.join(legacy, 'distribution.json'), 'legacy');
        fs.writeFileSync(path.join(legacy, '../manifest.json'), 'original');
        const compile = (version, change) => {
            const cwd = path.join(root, 'releases', version);
            fs.mkdirSync(cwd, {recursive:true});
            for (const file of ['app/Support/AssetStore.php','scripts/publish-assets.php','resources','package.json','vite.config.js','build-assets.js','postcss.config.js','tailwind.config.js']) {
                fs.cpSync(file, path.join(cwd, file), {recursive:true});
            }
            const key = 'themes/simple/css/theme.css';
            if (change) fs.appendFileSync(path.join(cwd,'resources',key), '\n.only-new{color:purple}');
            execFileSync(process.execPath, [path.resolve('node_modules/vite/bin/vite.js'),'build','--logLevel','error'], {cwd, env:{...process.env, KAIKON_ASSET_STAGE:''}});
            const base = path.join(root, 'share/public/build', version);
            const meta = path.join(root, 'share/storage/app/private/distribution', version);
            const {payload,token} = JSON.parse(fs.readFileSync(path.join(meta,'distribution.json')));
            const dir = path.join(base, token);
            expect(fs.readdirSync(base, {recursive:true}).filter(name => name.endsWith('.json'))).toEqual([]);
            const {entries} = JSON.parse(payload);
            for (const name of [key,'js/bootstrap.bundle.min.js','js/components/records/create/edit.js','js/components/photos/init.js','themes/default/assets/wait.png','themes/default/assets/sample.jpg','themes/default/assets/favicon.ico','fonts/Anton/Anton-Regular.ttf','themes/default/css/addstyle.css']) {
                expect(fs.existsSync(path.join(dir, entries[name]))).toBe(true);
            }
            return path.join(dir, entries[key]);
        };
        const first = compile('k1', false);
        const original = fs.readFileSync(first, 'utf8');
        const second = compile('k2', true);
        expect(fs.readFileSync(second, 'utf8')).toContain('.only-new');
        expect(fs.readFileSync(first, 'utf8')).toBe(original);
        expect(path.basename(second)).not.toBe(path.basename(first));
        expect(fs.readFileSync(path.join(legacy, 'distribution.json'), 'utf8')).toBe('legacy');
        expect(fs.readFileSync(path.join(legacy, '../manifest.json'), 'utf8')).toBe('original');
    } finally {
        fs.rmSync(root, {recursive:true, force:true});
    }
}, 90000);

test('templates and scripts use no manual asset versions', () => {
    for (const root of ['resources']) {
        for (const name of fs.readdirSync(root, {recursive: true})) {
            if (!/\.(js|css|blade\.php)$/.test(name)) continue;
            const source = fs.readFileSync(path.join(root, name), 'utf8');
            if (name.endsWith('.blade.php')) {
                expect(source, name).not.toMatch(/(?:src|href)\s*=\s*["'](?!https?:|[^"']*Distribution::)[^"']*\.(?:js|css)\b/);
            }
            expect(source, name).not.toMatch(/\?(?:v|ver|version)=|script-version|filemtime\(\s*public_path\(['"](?:themes|js)\/.*\.(?:css|js)/);
        }
    }
});

test('static and lazy dependencies propagate their hashes independently of CSS', async () => {
    async function compile(a,b,c) {
        const sources = {'main.js':"import './a.js';window.load=()=>import('./b.js')", 'a.js':'window.a='+a,
            'b.js':'export default '+b, 'independent.js':'window.other=true','page.css':'body{color:'+c+'}'};
        const {output} = await build({configFile:false, base:'./', logLevel:'silent', plugins:[{
            name:'fixture',resolveId:id => id.replace(/^\.\//,''),load:id => sources[id],
        }],build:{write:false,rollupOptions:{input:['main.js','independent.js','page.css']}}});
        return Object.fromEntries(output.map(x=>[x.name,x.fileName]));
    }
    const first=await compile(1,1,'red');
    for(const next of [await compile(2,1,'red'),await compile(1,2,'red')]){
        expect(next.main).not.toBe(first.main);
        expect(next.independent).toBe(first.independent);
    }
    const css=await compile(1,1,'blue');
    expect(css.main).toBe(first.main);
    expect(css['page.css']).not.toBe(first['page.css']);
});
