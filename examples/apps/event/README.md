# Event Announcements and Applications

## Description

Announce an event, and people apply for a seat without signing in. Seats never fill beyond the capacity, however many apply at the same time. The answer to an application is a link: whoever holds it can see the application and cancel it, until the event starts. Organizers draft, publish, close and cancel events, and take the list of applicants as a CSV file.

The app is HTML pages over a HAL+JSON API, with no JavaScript. Organizers sign in with Google; nobody signs in over the API alone, so there the resources of organizers answer 401.

## Setup

Requires PHP 8.5 or later and Composer. `composer doc` (the API docs in `docs/`) also needs [asd](https://github.com/alps-asd/app-state-diagram) on `PATH`.

```bash
cd examples/apps/event
composer install
composer sqlite:up
```

## Usage

```bash
composer serve
```

Open <http://127.0.0.1:8080/>. Organizers go in from the link at the bottom of the page. `composer serve` runs the `dev-html-app` context, where you pick an organizer instead of signing in with Google; no setting turns that on in another context. `composer serve:fake` needs no database and keeps no changes.

```bash
composer serve:api
```

```bash
curl http://127.0.0.1:8081/events
curl -i http://127.0.0.1:8081/applications \
  -d eventId=e0000000-0000-4000-8000-000000000001 \
  --data-urlencode attendeeName=新井みどり \
  -d email=midori@example.com
```

`Location` of the second answer is the link to the application. An address may apply 10 times an hour.

| Environment variable | Purpose |
|---|---|
| `EVENT_TOKEN_KEY` | Key that signs the links to applications: a random string of at least 32 bytes, such as `openssl rand -hex 32`. Without it nobody can apply. Changing it ends every link given out. `composer serve` sets one for trials |
| `EVENT_ALLOWED_ORIGIN` | Origin the pages are opened at, such as `https://event.example.com`. Forms sent from anywhere else are refused; with `https` the session cookie is `Secure`. The pages need it |
| `EVENT_GOOGLE_CLIENT_ID` `EVENT_GOOGLE_CLIENT_SECRET` | OAuth client of Google, with the redirect URI `EVENT_ALLOWED_ORIGIN` + `/login-callback`. Without them nobody can sign in; the pages of attendees work |
| `BEAR_CONTEXT` | `prod-html-app` (the default outside the built-in server) or `prod-hal-api-app` |
| `EVENT_DB_DSN` | PDO DSN of the database (`EVENT_DB_USER`, `EVENT_DB_PASSWORD` for a server) |

Only the people in the table `organizers` can sign in. Put in `name` and `email`, in lower case, and leave `provider` and `subject` empty: the first sign-in with that email fills them, and from then on only that Google account is the organizer. Delete the row to take the organizer off: that also signs them out. The email must be one Google vouches for: a Gmail address, or an address of a Google Workspace domain.

Behind a reverse proxy, have the web server put the client's address in `REMOTE_ADDR`; otherwise all attendees share the 10 applications an hour.

```bash
composer tests
composer sa
composer run-script --list
```

`composer tests` runs on SQLite. To run the tests on MySQL, give them an empty database; they make and drop databases beside it, named after it:

```bash
export EVENT_TEST_DSN='mysql:host=127.0.0.1;dbname=event_test;charset=utf8mb4' EVENT_DB_USER=root EVENT_DB_PASSWORD=
composer mysql:test
vendor/bin/phpunit
```

### In the browser

[Try it](https://bearsunday.github.io/BEAR.Kata/apps/event/play/): PHP compiled to WebAssembly runs the app in a service worker, and the browser keeps the data. [Reset](https://bearsunday.github.io/BEAR.Kata/apps/event/play/?reset) puts the sample data back. [Wireframe](https://bearsunday.github.io/BEAR.Kata/apps/event/play/?level=2) and [finished](https://bearsunday.github.io/BEAR.Kata/apps/event/play/?level=3) switch the look; the wireframe labels each part of the page with its ALPS name.

The demo differs from the app on a server in three ways:

- You pick an organizer instead of signing in with Google, as under `composer serve`. The demo runs a context of its own, `prod-demo-html-app`.
- The first visit and a reset date the sample events from that day, so there are always events to apply for.
- The link to an application opens only in the browser you applied in, which holds the data.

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
- [Flows](tags.html) — the goal of each story (Japanese)
- [ALPS profile](alps.json) and its [state diagram](https://bearsunday.github.io/BEAR.Kata/apps/event/alps.html) — vocabulary and transitions
- [Kata map](kata.md) — the Kata used for each transition and the decisions made before coding (Japanese)
- [Story Docs](https://bearsunday.github.io/BEAR.Kata/apps/event/stories/) — every story run against the app, with screenshots (generated)

## Links

- [BEAR.Sunday](https://bearsunday.github.io/)
- [BEAR.Kata](../../../README.md) — the implementation patterns this app uses
- [Building an app from user stories](../../../docs/ja/story-driven.md) — the guide this app was built with (Japanese)
