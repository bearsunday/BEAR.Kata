# ToDo

## Description

Keep to-dos in separate lists, give each a due date and a priority, and mark them done when finished.

## Setup

Requires PHP 8.5 or later and Composer. `composer doc` (the API docs in `docs/`) also needs [asd](https://github.com/alps-asd/app-state-diagram) on `PATH`.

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

`composer serve:fake` serves the same screens at http://127.0.0.1:8082/lists on the sample data in `var/fake`, with no database (`composer sqlite:up` is not needed). It can run alongside `composer serve`. Changes are not kept.

```bash
composer tests
composer run-script --list
```

### In the browser

[Try it](https://bearsunday.github.io/BEAR.Kata/apps/todo/play/): PHP compiled to WebAssembly runs the app in a service worker, and the browser keeps the data. [Reset](https://bearsunday.github.io/BEAR.Kata/apps/todo/play/?reset) puts the sample data back. [Wireframe](https://bearsunday.github.io/BEAR.Kata/apps/todo/play/?level=2) and [finished](https://bearsunday.github.io/BEAR.Kata/apps/todo/play/?level=3) switch the look; the wireframe labels each part of the page with its ALPS name. To build it, with Node.js 24.5 or later:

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
- [Flows](tags.html) — the goal and the evidence of each story
- [ALPS profile](alps.json) and its [state diagram](https://bearsunday.github.io/BEAR.Kata/apps/todo/alps.html) — vocabulary and transitions
- [Kata map](kata.md) — the Kata used for each transition (Japanese)
- [Story Docs](https://bearsunday.github.io/BEAR.Kata/apps/todo/stories/) — every story run against the app, with screenshots (generated)
- [Tutorial](tutorial/README.md) — building this app from the stories, step by step (Japanese)

## Links

- [BEAR.Sunday](https://bearsunday.github.io/)
- [BEAR.Kata](../../../README.md) — the implementation patterns this app uses
