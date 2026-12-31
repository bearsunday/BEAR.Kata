# mock

Wireframes of the app, made from [`alps.json`](../alps.json) in steps 4 and 5 of the [story-driven guide](../../../../docs/ja/story-driven.md#step-4). The app does not read this directory.

- `html/` — one page per state and per case (an empty list, a full event, a draft), with the sample data of `var/fake`. Open a page in a browser: `eventlist.html` for attendees, `organizereventlist.html` for organizers. Every `class` is an ALPS descriptor id.
- `css/` — `level1.css` (plain), `level2.css` (the wireframe: everything on the page with its ALPS id, most important first), `level3.css` (the finished look). `./mock-switch <1|2|3>` switches the pages.
- `mock-check` — counts whether the pages show everything `alps.json` has: `mock/mock-check alps.json mock/html/*.html`.
- `api/` — HAL+JSON samples of the ALPS shape.
- `i18n/labels.json` — the labels of the pages.
