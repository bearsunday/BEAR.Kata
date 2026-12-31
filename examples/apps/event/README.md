# Event Announcements and Applications

## Description

Announce an event, and people apply for a seat without signing in. Seats never fill beyond the capacity, however many apply at the same time. The answer to an application is a link: whoever holds it can see the application and cancel it, until the event starts. Organizers draft, publish, close and cancel events, and take the list of applicants as a CSV file.

This is the HAL+JSON API. Signing in is not here yet, so over HTTP the resources of organizers answer 401; `composer sqlite:up` puts in events in every status.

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

```bash
curl http://127.0.0.1:8080/events
curl -i http://127.0.0.1:8080/applications \
  -d eventId=e0000000-0000-4000-8000-000000000001 \
  --data-urlencode attendeeName=新井みどり \
  -d email=midori@example.com
```

`Location` of the second answer is the link to the application. An address may apply 10 times an hour.

| Environment variable | Purpose |
|---|---|
| `EVENT_TOKEN_KEY` | Key that signs the links to applications: a random string of at least 32 bytes, such as `openssl rand -hex 32`. Without it nobody can apply. Changing it ends every link given out. `composer serve` sets one for trials |
| `EVENT_DB_DSN` | PDO DSN of the database (`EVENT_DB_USER`, `EVENT_DB_PASSWORD` for a server) |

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

## Documentation

- [User stories](stories.md) — what the app does (Japanese)
- [Flows](tags.html) — the goal of each story (Japanese)
- [ALPS profile](alps.json) — vocabulary and transitions
- [Kata map](kata.md) — the Kata used for each transition and the decisions made before coding (Japanese)

## Links

- [BEAR.Sunday](https://bearsunday.github.io/)
- [BEAR.Kata](../../../README.md) — the implementation patterns this app uses
- [Building an app from user stories](../../../docs/ja/story-driven.md) — the guide this app was built with (Japanese)
