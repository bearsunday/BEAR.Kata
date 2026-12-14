# ToDo

## Description

Keep to-dos in separate lists, give each a due date and a priority, and mark them done when finished.

## Setup

Requires PHP 8.5 or later and Composer.

```bash
cd examples/apps/todo
composer install
composer sqlite:up
```

## Usage

```bash
composer serve
```

Open http://127.0.0.1:8080/lists in a browser.

```bash
composer tests
composer run-script --list
```

## Documentation

- [User stories](stories.md) — what the app does (Japanese)
- [ALPS profile](alps.json) and its [state diagram](https://bearsunday.github.io/BEAR.Kata/apps/todo/alps.html) — vocabulary and transitions
- [Story Docs](https://bearsunday.github.io/BEAR.Kata/apps/todo/stories/) — every story run against the app, with screenshots (generated)
- [Kata map](kata.md) — the Kata used for each transition (Japanese)
- [Tutorial](tutorial/README.md) — building this app from the stories, step by step (Japanese)

## Links

- [BEAR.Sunday](https://bearsunday.github.io/)
- [BEAR.Kata](../../../README.md) — the implementation patterns this app uses
