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

async function request(method, path, body) {
    const headers = { host: 'localhost' };
    if (body !== undefined) {
        headers['Content-Type'] = 'application/x-www-form-urlencoded';
    }
    await loadApp();
    const response = await php.request({ url: path, method, headers, body: body === undefined ? undefined : new Response(body).body });
    const html = await response.text();
    const location = response.headers.get('location');
    console.log(`${method} ${path} -> ${response.status} ${location ?? ''}`);
    if (response.status >= 500) {
        console.log(html.slice(0, 2000));
    }

    return { status: response.status, location, html, type: response.headers.get('content-type') };
}

const get = (path) => request('GET', path);
const post = (path, fields) => request('POST', path, new URLSearchParams(fields).toString());

function expect(ok, message) {
    if (!ok) {
        throw new Error(message);
    }
}

const decode = (value) => value.replaceAll('&quot;', '"').replaceAll('&#039;', "'").replaceAll('&amp;', '&');

// The hidden fields of the form that posts to the path, as the browser would send them.
function formFields(html, action) {
    const form = html.match(new RegExp(`<form[^>]*action="${action}"[\\s\\S]*?</form>`));
    expect(form !== null, `the page has no form to ${action}`);
    const fields = {};
    for (const [input] of form[0].matchAll(/<input[^>]*type="hidden"[^>]*>/g)) {
        fields[input.match(/name="([^"]+)"/)[1]] = decode(input.match(/value="([^"]*)"/)[1]);
    }

    return fields;
}

// The id of the event with the title, on the list of attendees.
async function eventId(title) {
    const r = await get('/events');
    expect(r.status === 200, 'the list of events does not open');
    const row = r.html.split('<li>').find((part) => part.includes(`<span class="title">${title}</span>`));
    expect(row !== undefined, `the list has no ${title}`);

    return row.match(/eventId=([0-9a-f-]+)/)[1];
}

const eventPage = (id) => `/event?eventId=${id}`;
const availability = (html) => html.match(/class="availability" value="(\w+)"/)?.[1];
const remainingSeats = (html) => Number(html.match(/class="remainingSeats">(\d+)</)?.[1]);

async function apply(id, attendeeName, email) {
    const page = await get(eventPage(id));

    return post('/applications', { ...formFields(page.html, '/applications'), attendeeName, email });
}

async function signIn() {
    let r = await get('/login');
    expect(r.status === 303 && r.location?.startsWith('/dev-sign-in?state='), 'login does not go to the choice of organizers');
    r = await get(r.location);
    const link = r.html.match(/href="(\/login-callback\?[^"]+)"[^>]*>森川恵</);
    expect(r.status === 200 && link !== null, 'there is no organizer to sign in as');
    r = await get(decode(link[1]));
    expect(r.status === 303 && r.location === '/organizer-events', 'the sign-in does not go to the list of organizers');
}

let r = await get('/');
expect(r.status === 303 && r.location === '/events', 'the start page does not go to the list');
r = await get('/events');
expect(r.status === 200 && r.html.includes('/css/level3.css'), 'the app does not start with the finished look');
expect(/class="availability" value="open"/.test(r.html), 'no event of the sample data is open today');

// The rest runs with the wireframe look, through an error page.
r = await get('/?level=2');
expect(r.status === 303 && r.location === '/', 'choosing a look does not go to the start page');
r = await get('/events');
expect(r.html.includes('/css/level2.css') && !r.html.includes('/css/level3.css'), 'the chosen look is not used');

// The last seat of the event, a full event, and the seat given back.
const kites = await eventId('親子で作る凧あげ大会');
r = await get(eventPage(kites));
expect(availability(r.html) === 'open' && remainingSeats(r.html) === 1, 'the event does not start with one seat left');
r = await post('/applications', { ...formFields(r.html, '/applications'), attendeeName: '', email: 'midori@example.com' });
expect(r.status === 400 && r.html.includes('名前を入れてください'), 'an empty name is not refused in one sentence');
const lateForm = formFields((await get(eventPage(kites))).html, '/applications');
r = await post('/applications', { ...lateForm, _csrf_token: 'wrong', attendeeName: '小川健太', email: 'kenta@example.com' });
expect(r.status === 403, 'an application with a wrong CSRF token is not refused');
r = await apply(kites, '新井みどり', 'midori@example.com');
expect(r.status === 303 && r.location?.startsWith('/application?applicationToken='), 'applying does not go to the application');
const application = r.location;
r = await get(application);
expect(r.status === 200 && r.html.includes('新井みどり') && r.html.includes('midori@example.com'), 'the link does not open the application');
r = await get(eventPage(kites));
expect(availability(r.html) === 'full' && remainingSeats(r.html) === 0, 'the last seat does not make the event full');
r = await post('/applications', { ...lateForm, attendeeName: '小川健太', email: 'kenta@example.com' });
expect(r.status === 409 && r.html.includes('満席'), 'a full event takes an application');
r = await get(`${application}x`);
expect(r.status === 404 && r.html.includes('このリンクは使えません'), 'a changed link opens an application');

r = await get(application);
r = await post('/application-cancel', formFields(r.html, '/application-cancel'));
expect(r.status === 303 && r.location === eventPage(kites), 'cancelling does not go to the event');
r = await get(eventPage(kites));
expect(availability(r.html) === 'open' && remainingSeats(r.html) === 1, 'cancelling does not give the seat back');
r = await get(application);
expect(r.status === 410 && r.html.includes('この申込は取り消されています'), 'the cancelled application is still there');
r = await apply(kites, '小川健太', 'kenta@example.com');
expect(r.status === 303, 'the seat given back cannot be taken');

// The organizers' side: nobody gets in without a sign-in.
r = await get('/organizer-events');
expect(r.status === 303 && r.location === '/login', 'a visitor is not sent to sign in');
await signIn();
r = await get(`/applicants?eventId=${kites}`);
expect(r.status === 200 && r.html.includes('小川健太') && !r.html.includes('新井みどり'), 'the applicants are not the people who hold a seat');
r = await get(`/applicants-csv?eventId=${kites}`);
expect(r.status === 200 && r.type?.startsWith('text/csv') && r.html.includes('"小川健太"'), 'the applicants do not download as CSV');

r = await get('/organizer-events');
expect(!r.html.includes('長長長'), 'the event for the tests is on the list of organizers');
const startsAt = new Date(Date.now() + 30 * 86400000).toISOString().slice(0, 10);
r = await post('/organizer-events', {
    ...formFields(r.html, '/organizer-events'),
    title: 'Smoke event',
    startsAt: `${startsAt}T10:00`,
    endsAt: `${startsAt}T11:00`,
    place: 'Smoke hall',
    capacity: '1',
    description: '**From** the wasm smoke test',
});
expect(r.status === 303 && r.location?.startsWith('/organizer-event?eventId='), 'drafting does not go to the event');
const draft = new URL(r.location, origin).searchParams.get('eventId');
expect((await get(eventPage(draft))).status === 404, 'attendees can open a draft');
r = await get(`/organizer-event?eventId=${draft}`);
r = await post('/event-publish', formFields(r.html, '/event-publish'));
expect(r.status === 303, 'publishing does not redirect');
expect(await eventId('Smoke event') === draft, 'the published event is not on the list of attendees');
r = await get(`/organizer-event?eventId=${draft}`);
r = await post('/logout', formFields(r.html, '/logout'));
expect(r.status === 303 && r.location === '/events', 'logout does not go to the list');
r = await get('/organizer-events');
expect(r.status === 303 && r.location === '/login', 'logout does not sign the organizer out');

r = await get('/no-such-page');
expect(r.status === 404 && r.html.includes('href="/events"'), 'the not-found page has no way back');
expect(await eventId('Smoke event') === draft, 'the published event is lost after an error page');
r = await get('/events');
expect(r.html.includes('/css/level2.css'), 'the chosen look is lost after an error page');

// Demos on the same origin share /persist: a reset leaves their files alone.
await signIn();
mkdirSync('persist/sessions', { recursive: true });
writeFileSync('persist/sessions/sess_other', 'other');
writeFileSync('persist/other.sqlite3', 'other');
r = await get('/?reset');
expect(r.status === 200 && r.html.includes('リセットされました'), 'a reset does not say so');
expect(existsSync('persist/sessions/sess_other') && existsSync('persist/other.sqlite3'), 'a reset removes the files of another demo');
r = await get('/organizer-events');
expect(r.status === 303 && r.location === '/login', 'a reset does not sign the organizer out');
expect((await get(eventPage(draft))).status === 404, 'the new event is still there after a reset');
expect(remainingSeats((await get(eventPage(kites))).html) === 1, 'a reset does not bring the seats back');

// A reset recovers a broken database.
writeFileSync('persist/event.sqlite3', '');
r = await get('/events');
expect(r.status >= 500, 'an empty database does not fail');
await get('/?reset');
expect(await eventId('親子で作る凧あげ大会') === kites, 'a reset does not bring the events back');

console.log('smoke test passed');
