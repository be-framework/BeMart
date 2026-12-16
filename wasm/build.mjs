import { build } from 'esbuild';
import { cpSync, mkdirSync, readFileSync, rmSync } from 'node:fs';
import { dirname, join } from 'node:path';
import { fileURLToPath } from 'node:url';

const here = dirname(fileURLToPath(import.meta.url));
const app = join(here, '..');
const dist = join(here, 'dist');
const modules = join(here, 'node_modules');

rmSync(dist, { recursive: true, force: true });
mkdirSync(dist, { recursive: true });

await build({
    entryPoints: [join(here, 'sw.js')],
    bundle: true,
    format: 'esm',
    outfile: join(dist, 'sw.js'),
    target: ['es2022'],
});

// The runtime names its wasm by content hash.
const worker = readFileSync(join(modules, 'php-cgi-wasm/php8.5-cgi-worker.mjs'), 'utf8');
const wasm = worker.match(/[a-f0-9]{40}\.wasm/)[0];

const copies = [
    [join(here, 'index.html'), 'index.html'],
    [join(app, 'app.phar'), 'app.phar'],
    [join(app, 'public/assets'), 'assets'],
    [join(app, 'public/bundle'), 'bundle'],
    [join(app, 'public/template'), 'template'],
    [join(here, 'stage/idea-store'), 'assets/idea-store'],
    [join(modules, 'php-cgi-wasm', wasm), wasm],
    [join(modules, 'php-wasm-phar/php8.5-phar.so'), 'php8.5-phar.so'],
    [join(modules, 'php-wasm-sqlite/php8.5-sqlite.so'), 'php8.5-sqlite.so'],
    [join(modules, 'php-wasm-sqlite/php8.5-pdo-sqlite.so'), 'php8.5-pdo-sqlite.so'],
    [join(modules, 'php-wasm-sqlite/libsqlite3.so'), 'libsqlite3.so'],
    [join(modules, 'php-wasm-mbstring/php8.5-mbstring.so'), 'php8.5-mbstring.so'],
    [join(modules, 'php-wasm-mbstring/libonig.so'), 'libonig.so'],
    [join(modules, 'php-wasm-intl/php8.5-intl.so'), 'php8.5-intl.so'],
    [join(modules, 'php-wasm-intl/libicuuc.so'), 'libicuuc.so'],
    [join(modules, 'php-wasm-intl/libicutu.so'), 'libicutu.so'],
    [join(modules, 'php-wasm-intl/libicutest.so'), 'libicutest.so'],
    [join(modules, 'php-wasm-intl/libicuio.so'), 'libicuio.so'],
    [join(modules, 'php-wasm-intl/libicui18n.so'), 'libicui18n.so'],
    [join(modules, 'php-wasm-intl/libicudata.so'), 'libicudata.so'],
    [join(modules, 'php-wasm-intl/icudt72l.dat'), 'icudt72l.dat'],
];

for (const [from, to] of copies) {
    cpSync(from, join(dist, to), { recursive: true });
}

console.log('built dist/');
