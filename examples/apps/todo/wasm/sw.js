import { PhpCgiWebBase } from 'php-cgi-wasm/PhpCgiWebBase.mjs';
import Php85CgiWorker from 'php-cgi-wasm/php8.5-cgi-worker.mjs';
import mbstring from 'php-wasm-mbstring';
import phar from 'php-wasm-phar';
import sqlite from 'php-wasm-sqlite';

// PhpCgiWorker would bundle the runtimes of every PHP version.
class PhpCgiWorker85 extends PhpCgiWebBase {
    constructor(args = {}) {
        super(Promise.resolve({ default: Php85CgiWorker }), { version: '8.5', ...args });
    }
}

// The app links to root paths such as /lists. The site serves it below a base path,
// which the worker takes off each request and puts back on each link and redirect.
const base = self.location.pathname.replace(/\/sw\.js$/, '');
const rootPathAttribute = /(\s(?:href|action|src)=")\/(?!\/)/g;
const fileName = /\.\w+$/;

const php = new PhpCgiWorker85({
    docroot: '/',
    prefix: '/',
    sharedLibs: [phar, sqlite, mbstring],
    ini: 'sys_temp_dir=/tmp\ndisplay_errors=0\n',
});

// A new worker and a PHP instance refreshed after a non-zero exit both start with an
// empty filesystem. The files option does not help: its download is not awaited.
async function loadApp() {
    if ((await php.analyzePath('/index.php')).exists) {
        return;
    }
    const response = await fetch('app.phar');
    if (!response.ok) {
        throw new Error(`app.phar: HTTP ${response.status}`);
    }
    await php.writeFile('/index.php', new Uint8Array(await response.arrayBuffer()));
}

async function serve(request, path) {
    await loadApp();
    const init = { method: request.method, headers: request.headers };
    if (request.method !== 'GET' && request.method !== 'HEAD') {
        init.body = await request.arrayBuffer();
    }
    const response = await php.request(new Request(self.location.origin + path, init));
    if (!(response instanceof Response)) {
        return new Response(String(response ?? 'Not Found'), { status: 404 });
    }

    return withBase(response);
}

async function withBase(response) {
    const headers = new Headers(response.headers);
    headers.delete('Content-Length');
    const location = headers.get('Location');
    if (location?.startsWith('/') && !location.startsWith('//')) {
        headers.set('Location', base + location);
    }
    const init = { status: response.status, statusText: response.statusText, headers };
    if (!headers.get('Content-Type')?.startsWith('text/html')) {
        return new Response(response.body, init);
    }
    const html = (await response.text()).replace(rootPathAttribute, `$1${base}/`);

    return new Response(html, init);
}

self.addEventListener('install', event => event.waitUntil(self.skipWaiting()));
self.addEventListener('activate', event => event.waitUntil(self.clients.claim()));
self.addEventListener('fetch', event => {
    const url = new URL(event.request.url);
    if (url.origin !== self.location.origin || !url.pathname.startsWith(base + '/')) {
        return;
    }
    const path = url.pathname.slice(base.length);
    // The start page and the files the site serves: sw.js, app.phar, the runtime, CSS.
    // bin/wasm.php answers / with a query, such as /?reset.
    if ((path === '/' && url.search === '') || fileName.test(path)) {
        return;
    }
    event.respondWith(serve(event.request, path + url.search));
});
self.addEventListener('message', event => php.handleMessageEvent(event));
