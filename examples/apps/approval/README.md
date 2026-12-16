# Approval

## Description

Requesters draft a request and submit it. Approvers approve, reject or send it back, and the history records who decided what and when. One level of approval; the amount (yen) is only recorded.

## Setup

Requires PHP 8.4 or later and Composer.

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

## Documentation

- [User stories](stories.md) — what the app does (Japanese)
- [ALPS profile](alps.json) — vocabulary and transitions
- [Kata map](kata.md) — the Kata used for each transition (Japanese)
- Story Docs — every story run against the app; generate with `./vendor/bin/story-docs --alps=.` into `docs/stories`

## Links

- [BEAR.Sunday](https://bearsunday.github.io/)
- [BEAR.Kata](../../../README.md) — the implementation patterns this app uses
