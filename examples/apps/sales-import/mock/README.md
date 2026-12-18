# mock

Wireframes of the app, made from [`alps.json`](../alps.json) in steps 4 and 5 of the BEAR.Kata story-driven guide. The app does not read this directory.

- `html/` — one page per state, plus pages for an empty list, the second page and each import status. Open a page in a browser. Every `class` is an ALPS descriptor id.
- `css/` — `level1.css` (plain), `level2.css` (labels each part with its ALPS id), `level3.css` (the finished look). `./mock-switch <1|2|3>` switches the pages.
- `api/` — HAL+JSON samples of the ALPS shape.
- `i18n/labels.json` — the labels of the pages.
