import fs from 'node:fs';
import path from 'node:path';
import { build } from 'vite';

test('templates and scripts use no manual asset versions', () => {
    for (const root of ['resources', '../../share/public/js', '../../share/public/themes']) {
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
