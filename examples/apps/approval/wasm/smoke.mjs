import { PhpCgiNode } from 'php-cgi-wasm/PhpCgiNode';
import phar from 'php-wasm-phar';
import sqlite from 'php-wasm-sqlite';
import mbstring from 'php-wasm-mbstring';
import { readFileSync, rmSync } from 'node:fs';

// PhpCgiNode keeps /persist in ./persist; start from the seed database every run.
rmSync('persist', { recursive: true, force: true });

const php = new PhpCgiNode({
    version: '8.5',
    docroot: '/',
    prefix: '/',
    sharedLibs: [phar, sqlite, mbstring],
    ini: 'sys_temp_dir=/tmp\ndisplay_errors=0\n',
});

const app = new Uint8Array(readFileSync(new URL('../app.phar', import.meta.url)));

// Same as sw.js: a PHP instance refreshed after a non-zero exit has lost the phar.
async function loadApp() {
    if (!(await php.analyzePath('/index.php')).exists) {
        await php.writeFile('/index.php', app);
    }
}

const origin = 'http://localhost';

async function request(method, path, body, contentType = 'application/x-www-form-urlencoded') {
    const headers = { host: 'localhost', origin, 'sec-fetch-site': 'same-origin' };
    if (body !== undefined) {
        headers['Content-Type'] = contentType;
    }
    await loadApp();
    const response = await php.request({ url: path, method, headers, body: body === undefined ? undefined : new Response(body).body });
    const html = await response.text();
    const location = response.headers.get('location');
    console.log(`${method} ${path} -> ${response.status} ${location ?? ''}`);
    if (response.status >= 500) {
        console.log(html.slice(0, 2000));
    }

    return { status: response.status, location, html, disposition: response.headers.get('content-disposition') };
}

const post = (path, fields) => request('POST', path, new URLSearchParams(fields).toString());

function expect(ok, message) {
    if (!ok) {
        throw new Error(message);
    }
}

function csrf(html) {
    const field = html.match(/<input[^>]*type="hidden"[^>]*name="([^"]+)"[^>]*value="([^"]+)"/);
    expect(field !== null, 'the page has no CSRF field');

    return { [field[1]]: field[2] };
}

async function signInAs(approver) {
    let r = await request('GET', '/login');
    expect(r.status === 303 && r.location?.startsWith('/dev-sign-in'), 'login does not go to the dev sign-in');
    r = await request('GET', r.location);
    expect(r.status === 200, 'the dev sign-in page does not open');
    const links = [...r.html.matchAll(/href="(\/login-callback\?[^"]+)"[^>]*>([^<]+)</g)];
    const link = links.find(([, , name]) => name.includes('（承認者）') === approver);
    expect(link !== undefined, `no ${approver ? 'approver' : 'applicant'} to sign in as`);
    r = await request('GET', link[1].replaceAll('&amp;', '&'));
    expect(r.status === 303, 'the sign-in callback does not redirect');

    return link[2];
}

async function signOut() {
    const page = await request('GET', '/requests');
    const r = await post('/logout', csrf(page.html));
    expect(r.status === 303, 'logout does not redirect');
}

let r = await request('GET', '/');
expect(r.status === 303, 'the start page does not redirect');

console.log('signed in as', await signInAs(false));
r = await request('GET', '/requests');
expect(r.status === 200 && r.html.includes('doCreateDraft'), 'the requests page has no draft form');

const form = csrf(r.html);
r = await post('/requests', { ...form, title: 'Smoke zero', amount: '0', description: '' });
console.log('400 body:', r.html.replace(/<[^>]+>/g, ' ').replace(/\s+/g, ' ').slice(0, 400));
expect(r.status === 400, 'the request_create.json schema does not reject amount 0');

r = await post('/requests', { ...form, title: 'Smoke laptop', amount: '120000', description: 'From the wasm smoke test' });
expect(r.status === 303 && r.location?.startsWith('/request?requestId='), 'drafting does not redirect to the request');
const requestPage = r.location;
const requestId = new URL(requestPage, origin).searchParams.get('requestId');

r = await request('GET', requestPage);
expect(r.status === 200 && r.html.includes('Smoke laptop'), 'the draft does not show its title');

const [[tokenName, token]] = Object.entries(csrf(r.html));
const boundary = '----smoke';
const png = Buffer.from('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==', 'base64');
const part = (headers, content) => [Buffer.from(`--${boundary}\r\n${headers}\r\n\r\n`), Buffer.from(content), Buffer.from('\r\n')];
const multipart = Buffer.concat([
    ...part(`Content-Disposition: form-data; name="${tokenName}"`, token),
    ...part('Content-Disposition: form-data; name="requestId"', requestId),
    ...part('Content-Disposition: form-data; name="file"; filename="quote.png"\r\nContent-Type: image/png', png),
    Buffer.from(`--${boundary}--\r\n`),
]);
r = await request('POST', '/request-attachments', multipart, `multipart/form-data; boundary=${boundary}`);
expect(r.status === 303, 'attaching a file does not redirect');

r = await request('GET', requestPage);
expect(r.html.includes('quote.png'), 'the attachment is not listed');
const attachment = r.html.match(/href="(\/request-attachment\?attachmentId=[^"]+)"/);
expect(attachment !== null, 'the attachment has no link');
r = await request('GET', attachment[1].replaceAll('&amp;', '&'));
expect(r.status === 200 && r.disposition?.includes('quote.png') && r.html.slice(1, 4) === 'PNG', 'the attachment does not download');

r = await request('GET', requestPage);
r = await post('/request-submit', { ...csrf(r.html), requestId });
expect(r.status === 303, 'submitting does not redirect');
await signOut();

console.log('signed in as', await signInAs(true));
r = await request('GET', '/approvals');
expect(r.status === 200 && r.html.includes('Smoke laptop'), 'the approver does not see the submitted request');
r = await request('GET', requestPage);
r = await post('/request-approve', { ...csrf(r.html), requestId, comment: 'OK' });
expect(r.status === 303, 'approving does not redirect');
r = await request('GET', requestPage);
expect(r.status === 200, 'the approved request does not open');

console.log('smoke test passed');
