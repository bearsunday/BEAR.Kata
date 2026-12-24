# Shop Sales Import

## Description

Upload the sales CSV your register writes out, every day, instead of typing the sales in. The file is imported a few minutes later, and a mail tells you when it is done and which rows could not be imported, so you can fix them and upload again. Each sales line counts once, even when the same file goes up twice. See the sales of each month by product to decide what to buy, and cancel an import you uploaded by mistake.

## Setup

Requires PHP 8.5 or later and Composer. `composer doc` (the API docs in `docs/`) also needs [asd](https://github.com/alps-asd/app-state-diagram) on `PATH`.

```bash
cd examples/apps/sales-import
composer install
composer sqlite:up
```

## Usage

```bash
composer serve
```

Open http://127.0.0.1:8080/ in a browser and upload a CSV. The uploaded files wait until the next run of the imports, which cron starts every 5 minutes:

```bash
*/5 * * * * cd /path/to/app && composer run-imports
```

To run them once by hand:

```bash
composer run-imports
```

Without `MAILER_DSN`, the notice of each finished import goes to `notice.log` under `var/log/`. To mail it, set `MAILER_DSN` (a [Symfony Mailer DSN](https://symfony.com/doc/current/mailer.html#transport-setup)), `SALES_NOTICE_FROM`, `SALES_NOTICE_TO` and `SALES_APP_URL`, the address the link in the mail opens.

A run whose notice mail cannot be sent exits with 1 although its imports have finished, so cron monitoring sees it as a failed run.

| Environment variable | Purpose |
|---|---|
| `SALES_DB_DSN` | PDO DSN of the database (`SALES_DB_USER`, `SALES_DB_PASSWORD` for a server) |
| `SALES_ALLOWED_ORIGIN` | Origin allowed to post forms, such as `https://sales.example.com`. When empty, the same-origin check is off |
| `MAILER_DSN` | Mail server of the notices; without it they go to `notice.log` |
| `SALES_NOTICE_FROM`, `SALES_NOTICE_TO` | Sender and recipient of the notices |
| `SALES_APP_URL` | Address the link in a notice opens |

```bash
composer tests
composer sa
composer run-script --list
```

### In the browser

[Try it](https://bearsunday.github.io/BEAR.Kata/apps/sales-import/play/): PHP compiled to WebAssembly runs the app in a service worker, and the browser keeps the data. [Reset](https://bearsunday.github.io/BEAR.Kata/apps/sales-import/play/?reset) puts the sample data back. [Wireframe](https://bearsunday.github.io/BEAR.Kata/apps/sales-import/play/?level=2) and [finished](https://bearsunday.github.io/BEAR.Kata/apps/sales-import/play/?level=3) switch the look; the wireframe labels each part of the page with its ALPS name.

The demo differs from the app on a server in two ways:

- The browser has no cron. The upload is saved first, as on a server; then, once its response is written, the waiting imports run from the saved files. The result page you are taken to already shows the finished import.
- No mail is sent. The demo is compiled without `MAILER_DSN`, so the notices go to `notice.log`.

To build it, with Node.js 24.5 or later:

```bash
composer sqlite:wasm
composer install --no-dev
composer compile
cd wasm
npm ci
npm run smoke
npm run build
```

`wasm/dist/` is the site; serve it from any path.

## Documentation

- [User stories](stories.md) — what the app does (Japanese)
- [Flows](tags.html) — the goal and the evidence of each story (Japanese)
- [ALPS profile](alps.json) — vocabulary and transitions
- [Kata map](kata.md) — the Kata used for each transition and the decisions made before coding (Japanese)
- [Story Docs](https://bearsunday.github.io/BEAR.Kata/apps/sales-import/stories/) — every story run against the app, with screenshots (generated)
- [Wireframes](mock/README.md) — the pages approved before coding

## Links

- [BEAR.Sunday](https://bearsunday.github.io/)
- [BEAR.Kata](../../../README.md) — the implementation patterns this app uses
- [Building an app from user stories](../../../docs/ja/story-driven.md) — the guide this app was built with (Japanese)
