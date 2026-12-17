import { createHash } from 'node:crypto';
import { readFileSync, writeFileSync, readdirSync } from 'node:fs';
import { execFileSync } from 'node:child_process';
import { join, basename, resolve } from 'node:path';

const source = key => 'resources/' + key;
const modules = [
    'admin/users/index', 'expanded/form', 'expanded/index', 'literatures/form', 'literatures/main',
    'photos/init', 'records/main', 'records/create/main', 'records/create/edit', 'specimen/index',
    ...['taxon','family','species','journal','municipality','landmark'].map(name => 'masters/'+name),
].map(name => 'js/components/'+name+'.js');
const styles = ['default', 'simple'].flatMap(theme =>
    readdirSync(source('themes/'+theme+'/css')).filter(name => name.endsWith('.css') && name !== 'bootstrap-icons.min.css')
        .map(name => 'themes/'+theme+'/css/'+name));
const auth = ['resources/css/app.css', 'resources/js/app.js'];
export const inputs = [...auth, ...[...modules, ...styles].map(source)];

// Classic scripts expose globals or run synchronously. Preserve their execution model.
const files = [
    'js/bootstrap.bundle.min.js', 'js/highlight.min.js', 'js/nextPageLoader.js', 'js/paginationMessage.js',
    'js/components/registration-tabs.js', 'js/components/records/pagination.js', 'js/components/photos/admin.js',
    'js/components/admin/history.js', 'js/components/admin/statistics.js', 'fonts/Anton/Anton-Regular.ttf',
    ...readdirSync(source('themes/default/assets')).filter(name => /\.(svg|ico|png|jpg)$/.test(name)).map(name => 'themes/default/assets/'+name),
];
const digest = data => createHash('sha256').update(data).digest('hex');

export function distribution(stage) {
    const refs = new Map();
    return {
        name: 'kaikon-distribution', apply: 'build',
        configResolved(config) {
            if (resolve(config.build.outDir) !== stage) {
                throw new Error('Use KAIKON_ASSET_STAGE instead of --outDir');
            }
        },
        buildStart() {
            for (const name of files) {
                this.addWatchFile(source(name));
                refs.set(name, this.emitFile({type:'asset', name:name.split('/').pop(), source:readFileSync(source(name))}));
            }
        },
        writeBundle: {order:'post', handler({dir}, bundle) {
            const manifest = readFileSync(join(dir, 'manifest.json'));
            const vite = JSON.parse(manifest);
            const entries = {};
            for (const key of auth) entries[key] = vite[key].file;
            for (const key of [...modules, ...styles]) entries[key] = vite[source(key)].file;
            for (const [name, ref] of refs) entries[name] = this.getFileName(ref);
            const hashes = {};
            for (const file of Object.keys(bundle).sort()) {
                if (file.startsWith('assets/')) {
                    const part = bundle[file];
                    hashes[file] = digest(part.type === 'chunk' ? part.code : part.source);
                }
            }
            const payload = JSON.stringify({release:basename(process.cwd()), entries, hashes, viteHash:digest(manifest)});
            const index = JSON.stringify({id:digest(payload), payload, built:new Date().toISOString()});
            writeFileSync(join(dir, 'candidate.json'), index);
            execFileSync('php', ['scripts/publish-assets.php', stage], {stdio:'inherit'});
        }},
    };
}
