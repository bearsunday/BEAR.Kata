import { PhpCgiNode } from 'php-cgi-wasm/PhpCgiNode';
import phar from 'php-wasm-phar';
import sqlite from 'php-wasm-sqlite';
import mbstring from 'php-wasm-mbstring';
import { existsSync, mkdirSync, readFileSync, rmSync, writeFileSync } from 'node:fs';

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

    return { status: response.status, location, html };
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

function upload(html, fileName, content) {
    const [[tokenName, token]] = Object.entries(csrf(html));
    const boundary = '----smoke';
    const part = (headers, value) => [Buffer.from(`--${boundary}\r\n${headers}\r\n\r\n`), Buffer.from(value), Buffer.from('\r\n')];
    const multipart = Buffer.concat([
        ...part(`Content-Disposition: form-data; name="${tokenName}"`, token),
        ...part(`Content-Disposition: form-data; name="salesFile"; filename="${fileName}"\r\nContent-Type: text/csv`, content),
        Buffer.from(`--${boundary}--\r\n`),
    ]);

    return request('POST', '/imports', multipart, `multipart/form-data; boundary=${boundary}`);
}

// The total of the month on the months list, in yen.
async function monthTotal(month) {
    const r = await request('GET', '/months');
    expect(r.status === 200, 'the months list does not open');
    const row = r.html.match(new RegExp(`<span class="month">${month}</span>[\\s\\S]*?<span class="monthTotal">([\\d,-]+) 円</span>`));
    expect(row !== null, `the months list has no ${month}`);

    return Number(row[1].replaceAll(',', ''));
}

let r = await request('GET', '/');
expect(r.status === 303 && r.location === '/imports', 'the start page does not go to the list');
r = await request('GET', '/imports');
expect(r.status === 200 && r.html.includes('doUploadSales'), 'the imports page has no upload form');
expect(r.html.includes('/css/level3.css'), 'the app does not start with the finished look');

// The rest runs with the wireframe look, through an error page.
r = await request('GET', '/?level=2');
expect(r.status === 303 && r.location === '/', 'choosing a look does not go to the start page');
r = await request('GET', '/imports');
expect(r.html.includes('/css/level2.css') && !r.html.includes('/css/level3.css'), 'the chosen look is not used');

r = await upload(r.html, 'notes.txt', 'not a csv');
expect(r.status === 400 && r.html.includes('CSV のファイルではありません。'), 'a file that is not a CSV is not refused in one sentence');

// No cron in the browser: the upload is saved, then the waiting imports run once its response is written.
const csv = readFileSync(new URL('../tests/fixtures/bad-rows.csv', import.meta.url));
r = await upload((await request('GET', '/imports')).html, 'bad-rows.csv', csv);
expect(r.status === 303 && r.location?.startsWith('/import?importId='), 'uploading does not go to the result');
const resultPage = r.location;
const importId = new URL(resultPage, origin).searchParams.get('importId');

r = await request('GET', resultPage);
expect(r.status === 200 && r.html.includes('bad-rows.csv'), 'the result does not show the file name');
expect(r.html.includes('<dd class="importStatus">終わった</dd>'), 'the import has not finished after the upload');
expect(r.html.includes('<dd class="importedCount">2</dd>') && r.html.includes('<dd class="failedCount">3</dd>'), 'the result does not count the rows');
for (const reason of ['数量が 0 です。', '列が 6 つではありません。', '同じファイルの中で、同じ明細が 2 回目に出ました。']) {
    expect(r.html.includes(reason), `the result does not show the failed row: ${reason}`);
}
r = await request('GET', '/imports');
expect(!/class="importStatus">(取り込み中|待っている)</.test(r.html), 'an import of the sample data is still waiting or running');

const imported = await monthTotal('2026-12');

r = await request('GET', resultPage);
r = await post('/import-cancel', { ...csrf(r.html), importId });
expect(r.status === 303 && r.location === '/imports', 'cancelling does not go to the list');
r = await request('GET', resultPage);
expect(r.status === 404 && r.html.includes('その取り込みは見つかりません。'), 'the cancelled import is still there');
expect(await monthTotal('2026-12') === imported - 880, 'cancelling does not take the sales out of the month');

r = await request('GET', '/month?month=2026-13');
expect(r.status === 400 && r.html.includes('href="/imports"'), 'a wrong month has no way back');
r = await request('GET', '/imports');
expect(r.html.includes('/css/level2.css'), 'the chosen look is lost after an error page');

// Demos on the same origin share /persist: a reset leaves their files alone.
mkdirSync('persist/sessions', { recursive: true });
writeFileSync('persist/sessions/sess_other', 'other');
writeFileSync('persist/other.sqlite3', 'other');
r = await request('GET', '/?reset');
expect(r.status === 200 && r.html.includes('リセットされました'), 'a reset does not say so');
expect(existsSync('persist/sessions/sess_other') && existsSync('persist/other.sqlite3'), 'a reset removes the files of another demo');
r = await request('GET', '/imports');
expect(r.html.includes('class="importStatus">取り込み中<') && r.html.includes('class="importStatus">待っている<'), 'a reset does not bring back the waiting imports');

// A reset recovers a broken database.
writeFileSync('persist/sales-import.sqlite3', '');
r = await request('GET', '/imports');
expect(r.status >= 500, 'an empty database does not fail');
await request('GET', '/?reset');
r = await request('GET', '/imports');
expect(r.status === 200 && r.html.includes('class="importStatus">待っている<'), 'a reset does not bring the imports back');

console.log('smoke test passed');
