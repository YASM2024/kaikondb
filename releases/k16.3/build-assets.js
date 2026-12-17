import { createHash } from 'node:crypto';
import { readFileSync, writeFileSync, renameSync, readdirSync, existsSync, copyFileSync } from 'node:fs';
import { join } from 'node:path';

const root = '../../share/public/';
const modules = [
    'admin/users/index', 'expanded/form', 'expanded/index', 'literatures/form', 'literatures/main',
    'photos/init', 'records/main', 'records/create/main', 'records/create/edit', 'specimen/index',
    ...['taxon','family','species','journal','municipality','landmark'].map(name => 'masters/'+name),
].map(name => 'js/components/'+name+'.js');
const styles = ['default', 'simple'].flatMap(theme =>
    readdirSync(root+'themes/'+theme+'/css').filter(name => name.endsWith('.css') && name !== 'bootstrap-icons.min.css')
        .map(name => 'themes/'+theme+'/css/'+name));
const auth = ['resources/css/app.css', 'resources/js/app.js'];
export const inputs = [...auth, ...[...modules, ...styles].map(name => root+name)];

// Classic scripts expose globals or run synchronously. Preserve their execution model.
const files = [
    'js/bootstrap.bundle.min.js', 'js/highlight.min.js', 'js/nextPageLoader.js', 'js/paginationMessage.js',
    'js/components/registration-tabs.js', 'js/components/records/pagination.js', 'js/components/photos/admin.js',
    'js/components/admin/history.js', 'js/components/admin/statistics.js', 'fonts/Anton/Anton-Regular.ttf',
    ...readdirSync(root+'themes/default/assets').filter(name => /\.(svg|ico)$/.test(name)).map(name => 'themes/default/assets/'+name),
];
const digest = data => createHash('sha256').update(data).digest('hex');

export function distribution() {
    const refs = new Map();
    return {
        name: 'kaikon-distribution', apply: 'build',
        buildStart() {
            for (const name of files) {
                this.addWatchFile(root+name);
                refs.set(name, this.emitFile({type:'asset', name:name.split('/').pop(), source:readFileSync(root+name)}));
            }
        },
        writeBundle: {order:'post', handler({dir}, bundle) {
            const manifest = readFileSync(join(dir, 'manifest.json'));
            const vite = JSON.parse(manifest);
            const entries = {};
            for (const name of inputs) entries[name.replace(root,'')] = vite[name].file;
            for (const [name, ref] of refs) entries[name] = this.getFileName(ref);
            const hashes = {};
            for (const file of Object.keys(bundle).sort()) {
                if (file.startsWith('assets/')) hashes[file] = digest(readFileSync(join(dir, file)));
            }
            const payload = JSON.stringify({entries, hashes, viteHash:digest(manifest)});
            const index = JSON.stringify({id:digest(payload), payload, built:new Date().toISOString()});
            writeFileSync(join(dir, 'distribution.tmp'), index);
            const current = join(dir, 'distribution.json');
            if (existsSync(current) && JSON.parse(readFileSync(current)).id !== digest(payload)) {
                copyFileSync(current, join(dir, 'previous.json'));
            }
            renameSync(join(dir, 'distribution.tmp'), join(dir, 'distribution.json'));
        }},
    };
}
