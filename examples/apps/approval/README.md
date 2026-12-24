# Approval

## Description

Requesters draft a request and submit it. Approvers approve, reject or send it back, and the history records who decided what and when. One level of approval; the amount (yen) is only recorded.

## Setup

Requires PHP 8.4 or later and Composer. `composer doc` (the API docs in `docs/`) also needs [asd](https://github.com/alps-asd/app-state-diagram) on `PATH`.

```bash
cd examples/apps/approval
composer install
composer sqlite:up
```

## Sign-in

Sign-in goes through `IdentityProviderInterface`. Until a company sign-in service is bound, `/login` answers that sign-in is not configured.

To try the app, start it with `APPROVAL_DEV_SIGN_IN=1`. `/login` then lists the users of the `users` table and signs in as the one you pick. It has no password, so never enable it where others can reach the app.

Session-cookie hardening (secure, SameSite, lifetime) is left to the deployment.

| Environment variable | Purpose |
|---|---|
| `APPROVAL_DB_DSN` | PDO DSN of the database |
| `APPROVAL_DEV_SIGN_IN` | `1` turns on the trial sign-in described above |
| `APPROVAL_ALLOWED_ORIGIN` | Origin allowed to post forms, such as `https://approval.example.com`. When empty, the same-origin check is off |

## Usage

```bash
APPROVAL_DEV_SIGN_IN=1 composer serve
```

Open http://127.0.0.1:8080/ in a browser and pick a user.

```bash
composer tests
composer run-script --list
```

### In the browser

[Try it](https://bearsunday.github.io/BEAR.Kata/apps/approval/play/): PHP compiled to WebAssembly runs the app in a service worker, and the browser keeps the data. Sign-in is the trial one: pick a user. [Reset](https://bearsunday.github.io/BEAR.Kata/apps/approval/play/?reset) puts the sample data back. [Wireframe](https://bearsunday.github.io/BEAR.Kata/apps/approval/play/?level=2) and [finished](https://bearsunday.github.io/BEAR.Kata/apps/approval/play/?level=3) switch the look; the wireframe labels each part of the page with its ALPS name. To build it, with Node.js 24.5 or later:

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
- [Kata map](kata.md) — the Kata used for each transition (Japanese)
- [Story Docs](https://bearsunday.github.io/BEAR.Kata/apps/approval/stories/) — every story run against the app, with screenshots (generated)

## Links

- [BEAR.Sunday](https://bearsunday.github.io/)
- [BEAR.Kata](../../../README.md) — the implementation patterns this app uses
