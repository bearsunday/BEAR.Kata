import { PhpCgiNode } from 'php-cgi-wasm/PhpCgiNode';
import phar from 'php-wasm-phar';
import sqlite from 'php-wasm-sqlite';
import mbstring from 'php-wasm-mbstring';
import { readFileSync, rmSync, writeFileSync } from 'node:fs';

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

const decode = (value) => value.replaceAll('&amp;', '&').replaceAll('&quot;', '"').replaceAll('&#039;', "'");

// The hidden fields of the form with the given class, as the browser would send them.
function formFields(html, className) {
    const form = html.match(new RegExp(`<form[^>]*class="${className}"[\\s\\S]*?</form>`));
    expect(form !== null, `the page has no ${className} form`);
    const fields = {};
    for (const [, name, value] of form[0].matchAll(/<input[^>]*type="hidden"[^>]*name="([^"]+)"[^>]*value="([^"]*)"/g)) {
        fields[name] = decode(value);
    }

    return fields;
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
expect(r.status === 303 && r.location === '/requests', 'the start page does not go to the list');
r = await request('GET', '/requests');
expect(r.status === 303 && r.location === '/login', 'a visitor is not sent to sign in');

console.log('signed in as', await signInAs(false));
r = await request('GET', '/requests');
expect(r.status === 200 && r.html.includes('doCreateRequest'), 'the requests page has no create form');
expect(r.html.includes('/css/level2.css'), 'the app does not start with the wireframe look');

// The rest runs with the production look, through an attachment download and an error page.
r = await request('GET', '/?level=3');
expect(r.status === 303 && r.location === '/', 'choosing a look does not go to the start page');
r = await request('GET', '/requests');
expect(r.html.includes('/css/level3.css') && !r.html.includes('/css/level2.css'), 'the chosen look is not used');

const form = csrf(r.html);
r = await post('/requests', { ...form, title: '', body: 'x', amount: '1' });
expect(r.status === 400 && r.html.includes('題名を入れてください'), 'a blank title is not refused in one sentence');

r = await post('/requests', { ...form, title: 'Smoke zero', body: 'Free of charge', amount: '0' });
expect(r.status === 303, 'amount 0 does not draft');

r = await post('/requests', { ...form, title: 'Smoke laptop', body: 'From the wasm smoke test', amount: '120000' });
expect(r.status === 303 && r.location?.startsWith('/request?requestId='), 'drafting does not redirect to the request');
const requestPage = r.location;
const requestId = new URL(requestPage, origin).searchParams.get('requestId');

r = await request('GET', requestPage);
expect(r.status === 200 && r.html.includes('Smoke laptop'), 'the draft does not show its title');

// The look swaps the stylesheet only, not a title that reads like it.
const editedTitle = 'Smoke laptop /css/level2.css';
r = await post('/request-edit', { ...formFields(r.html, 'doUpdateRequest'), title: editedTitle });
expect(r.status === 303, 'editing does not redirect');
r = await request('GET', requestPage);
expect(r.html.includes(editedTitle), 'the edited title is not shown as written');

const [[tokenName, token]] = Object.entries(csrf(r.html));
const boundary = '----smoke';
const png = Buffer.from('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==', 'base64');
const part = (headers, content) => [Buffer.from(`--${boundary}\r\n${headers}\r\n\r\n`), Buffer.from(content), Buffer.from('\r\n')];
const multipart = Buffer.concat([
    ...part(`Content-Disposition: form-data; name="${tokenName}"`, token),
    ...part('Content-Disposition: form-data; name="requestId"', requestId),
    ...part('Content-Disposition: form-data; name="attachment"; filename="quote.png"\r\nContent-Type: image/png', png),
    Buffer.from(`--${boundary}--\r\n`),
]);
r = await request('POST', '/request-attach', multipart, `multipart/form-data; boundary=${boundary}`);
expect(r.status === 303, 'attaching a file does not redirect');

r = await request('GET', requestPage);
expect(r.html.includes('quote.png'), 'the attachment is not listed');
const attachment = r.html.match(/href="(\/attachment\?attachmentId=[^"]+)"/);
expect(attachment !== null, 'the attachment has no link');
r = await request('GET', decode(attachment[1]));
expect(r.status === 200 && r.disposition?.includes('quote.png') && r.html.slice(1, 4) === 'PNG', 'the attachment does not download');

r = await post('/request-submit', formFields(await request('GET', requestPage).then((p) => p.html), 'doSubmitRequest'));
expect(r.status === 303, 'submitting does not redirect');
await signOut();

console.log('signed in as', await signInAs(true));
r = await request('GET', '/inbox?page=99');
expect(r.status === 200 && r.html.includes(editedTitle), 'the approver does not see the submitted request');
r = await request('GET', `/review?requestId=${requestId}`);
expect(r.status === 200, 'the review does not open');
const confirmFields = formFields(r.html, 'goApproveConfirm');
r = await request('GET', `/approve-confirm?${new URLSearchParams(confirmFields)}`);
expect(r.status === 200, 'the confirmation does not open');
r = await post('/request-approve', { ...formFields(r.html, 'doApproveRequest'), comment: 'OK' });
expect(r.status === 303, 'approving does not redirect');
r = await request('GET', '/inbox?page=99');
expect(!r.html.includes(editedTitle), 'the approved request is still in the inbox');
r = await request('GET', `/request?requestId=${requestId}`);
expect(r.status === 404, 'the approver can still read the request after deciding');
await signOut();

console.log('signed in as', await signInAs(false));
r = await request('GET', `/request-history?requestId=${requestId}`);
expect(r.status === 200 && r.html.includes('OK'), 'the applicant does not see the decision');
r = await request('GET', '/no-such-page');
expect(r.status === 404 && r.html.includes('href="/requests"'), 'the not-found page has no way back');
r = await request('GET', '/requests');
expect(r.html.includes('/css/level3.css'), 'the chosen look is lost after an error page');

r = await request('GET', '/?reset');
expect(r.status === 200 && r.html.includes('リセットされました'), 'a reset does not say so');
r = await request('GET', '/requests');
expect(r.status === 303 && r.location === '/login', 'a reset does not sign the visitor out');
await signInAs(false);
r = await request('GET', `/request?requestId=${requestId}`);
expect(r.status === 404, 'the new request is still there after a reset');

// A reset recovers a broken database.
writeFileSync('persist/approval.sqlite3', '');
r = await request('GET', '/requests');
expect(r.status >= 500, 'an empty database does not fail');
await request('GET', '/?reset');
await signInAs(false);
r = await request('GET', '/requests');
expect(r.status === 200, 'a reset does not bring the requests back');

console.log('smoke test passed');
