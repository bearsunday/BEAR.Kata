# Library of a Residents' Association

## Description

Residents search the books of the association's library, see whether a book can be borrowed, and reserve one that is on loan. Staff lend and take back books at the counter: three books a person, 14 days, and a returned book is held for seven days for the next person in the queue. Two members of staff can work at the same time. Every copy of a title is a book of its own.

It serves HTML pages and a HAL+JSON API. The sample data has everything needed for a trial; there is no screen to register books or members.

## Setup

Requires PHP 8.5 or later with SQLite, and Composer. `composer doc` (the API docs in `docs/`) also needs [asd](https://github.com/alps-asd/app-state-diagram) on `PATH`.

```bash
cd examples/apps/library
composer install
composer sqlite:up
```

## Usage

```bash
composer serve
```

Open http://127.0.0.1:8081 and sign in. The password of every sample member is `library`.

| Number | Who |
|---|---|
| `1001` | Resident with one loan, a book being held and a place in a queue |
| `1003` | Resident who already has three books |
| `1004` | Resident with an overdue book |
| `1005` | Resident with no loans |
| `9001` `9002` | Staff |

The API takes a token instead of a session:

```bash
composer serve:api
```

```bash
curl http://127.0.0.1:8080/tokens -d memberId=9001 -d password=library
curl http://127.0.0.1:8080/overdue-loans -H 'Authorization: Bearer <token>'
curl -i -X PUT http://127.0.0.1:8080/book-lend -H 'Authorization: Bearer <token>' -d bookId=1 -d memberId=1005
```

`Location` of the last answer is the loan. A token lasts 12 hours; `DELETE /tokens` ends it.

| Environment variable | Purpose |
|---|---|
| `LIBRARY_ALLOWED_ORIGIN` | Origin of the site, such as `https://library.example.com`. Forms sent from elsewhere are refused. Production (`prod-html-app`, `prod-hal-api-app`) does not start without it |
| `LIBRARY_DB_DSN` | PDO DSN of the SQLite database. Default: `var/db/library.sqlite3` |
| `BEAR_CONTEXT` | `hal-api-app` or `prod-hal-api-app` serves the API instead of the pages |

Behind a reverse proxy, have the web server put the client's address in `REMOTE_ADDR`; otherwise everyone shares the limit of failed sign-ins.

```bash
composer tests
composer sa
composer run-script --list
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
