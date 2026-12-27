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

async function request(method, path, form) {
    await loadApp();
    const response = await php.request({
        url: path,
        method,
        headers: { host: 'localhost', 'content-type': 'application/x-www-form-urlencoded' },
        body: form ? new Response(new URLSearchParams(form).toString()).body : undefined,
    });
    const html = await response.text();
    console.log(`${method} ${path} -> ${response.status} ${response.headers.get('location') ?? ''}`);

    return { status: response.status, location: response.headers.get('location'), html };
}

function expect(ok, message) {
    if (!ok) {
        throw new Error(message);
    }
}

let r = await request('GET', '/lists');
expect(r.status === 200 && r.html.includes('<form'), 'the lists page has no form');
expect(r.html.includes('/css/level3.css'), 'the app does not start with the production look');

// The rest runs with the wireframe look.
r = await request('GET', '/?level=2');
expect(r.status === 303 && r.location === '/lists', 'choosing a look does not go to the lists');
r = await request('GET', '/lists');
expect(r.html.includes('/css/level2.css') && !r.html.includes('/css/level3.css'), 'the chosen look is not used');
r = await request('GET', '/?ref=x');
expect(r.status === 303 && r.location === '/lists', 'the start page with a query does not go to the lists');

// The look swaps the stylesheet only, not a name that reads like it.
const listName = 'Smoke /css/level3.css';
r = await request('POST', '/lists', { listName });
expect(r.status === 303 && r.location?.startsWith('/todos?listId='), 'creating a list does not redirect to its todos');

const todos = r.location;
r = await request('POST', '/todos', { listId: new URL(todos, 'http://localhost').searchParams.get('listId'), title: 'Buy milk' });
expect(r.status === 303, 'creating a todo does not redirect');

r = await request('GET', todos);
expect(r.html.includes('Buy milk'), 'the new todo is not listed');
expect(r.html.includes(listName), 'the list name is not shown as written');

// The todo page is stored without expiry; a write must make the next GET show the new state.
const todoId = /<span class="todoId" hidden>([^<]+)</.exec(r.html)?.[1];
expect(todoId, 'the new todo has no id on its list');
const todoPath = `/todo?todoId=${todoId}`;
r = await request('GET', todoPath);
expect(r.html.includes('>open<'), 'the new todo is not open');
r = await request('GET', todoPath);
expect(r.html.includes('>open<'), 'the stored todo page differs from the first');
await request('POST', '/todo-complete', { todoId });
r = await request('GET', todoPath);
expect(r.html.includes('>done<'), 'the todo page is stale after completing the todo');
await request('POST', '/todo-reopen', { todoId });
r = await request('GET', todoPath);
expect(r.html.includes('>open<'), 'the todo page is stale after reopening the todo');

// An error page ends PHP with a non-zero exit; the next request must still find the app and the data.
r = await request('GET', '/no-such-page');
expect(r.status === 404, 'an unknown page is not 404');

r = await request('GET', todos);
expect(r.status === 200 && r.html.includes('Buy milk'), 'the todo is gone after an error page');
expect(r.html.includes('/css/level2.css'), 'the chosen look is lost after an error page');

r = await request('GET', todoPath);
expect(r.status === 200, 'the todo page does not open before a reset');
r = await request('GET', '/?reset');
expect(r.status === 200 && r.html.includes('The demo data has been reset.'), 'a reset does not say so');
r = await request('GET', '/lists');
expect(r.status === 200 && !r.html.includes('Smoke'), 'the new list is still there after a reset');
r = await request('GET', todoPath);
expect(r.status === 404, 'the stored todo page is still there after a reset');

// A reset recovers a broken database.
writeFileSync('persist/todo.sqlite3', '');
r = await request('GET', '/lists');
expect(r.status >= 500, 'an empty database does not fail');
await request('GET', '/?reset');
r = await request('GET', '/lists');
expect(r.status === 200, 'a reset does not bring the lists back');

console.log('smoke test passed');
