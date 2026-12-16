import { PhpCgiNode } from 'php-cgi-wasm/PhpCgiNode';
import phar from 'php-wasm-phar';
import sqlite from 'php-wasm-sqlite';
import mbstring from 'php-wasm-mbstring';
import intl from 'php-wasm-intl';
import { readFileSync, rmSync, writeFileSync } from 'node:fs';

rmSync('persist', { recursive: true, force: true });

const php = new PhpCgiNode({
    version: '8.5',
    docroot: '/',
    prefix: '/',
    sharedLibs: [phar, sqlite, mbstring, intl],
    ini: 'sys_temp_dir=/tmp\ndisplay_errors=0\n',
});

const app = new Uint8Array(readFileSync(new URL('../app.phar', import.meta.url)));

async function loadApp() {
    if (!(await php.analyzePath('/index.php')).exists) {
        await php.writeFile('/index.php', app);
    }
}

const origin = process.env.ORIGIN ?? 'http://localhost:8767';
const host = new URL(origin).host;
let cookies = {};

async function request(method, path, body, contentType = 'application/x-www-form-urlencoded') {
    const headers = { host, origin, 'sec-fetch-site': 'same-origin' };
    const jar = Object.entries(cookies).map(([k, v]) => `${k}=${v}`).join('; ');
    if (jar) headers.cookie = jar;
    if (body !== undefined) headers['Content-Type'] = contentType;
    await loadApp();
    const response = await php.request({ url: path, method, headers, body: body === undefined ? undefined : new Response(body).body });
    for (const c of response.headers.getSetCookie?.() ?? []) {
        const [kv] = c.split(';');
        const i = kv.indexOf('=');
        const k = kv.slice(0, i), v = kv.slice(i + 1);
        if (v === '' || /expires=Thu, 01 Jan 1970/i.test(c)) delete cookies[k]; else cookies[k] = v;
    }
    const html = await response.text();
    const location = response.headers.get('location');
    console.log(`${method} ${path} -> ${response.status} ${location ?? ''}`);
    if (response.status >= 500) {
        console.log(html.slice(0, 600));
    }
    return { status: response.status, location, html };
}

const post = (path, fields) => request('POST', path, new URLSearchParams(fields).toString());
export { request, post };

function expect(ok, message) {
    if (!ok) throw new Error(message);
}

function hidden(html, scope = html) {
    const out = {};
    for (const m of scope.matchAll(/<input[^>]*type="hidden"[^>]*>/g)) {
        const n = m[0].match(/name="([^"]+)"/), v = m[0].match(/value="([^"]*)"/);
        if (n) out[n[1]] = v ? v[1].replaceAll('&amp;', '&').replaceAll('&quot;', '"') : '';
    }
    return out;
}
const results = [];
async function step(name, fn) {
    try { await fn(); results.push([name, 'OK']); console.log('STEP OK', name); }
    catch (e) { results.push([name, 'NG ' + e.message]); console.log('STEP NG', name, e.message); }
}

if (process.argv[2] !== 'lib') await import('./smoke-flow.mjs').then(m => m.run({ request, post, expect, hidden, step, results, origin }));
