# Agent Notes

## Environment

- This project requires PHP 8.5. Check `php -v` first; if it is older, put a PHP 8.5 on `PATH` (Homebrew: `/opt/homebrew/opt/php@8.5/bin`).
- The namespace root is `BEAR\Kata\`; Composer maps it to `src/` and maps the same namespace to `tests/` for dev/test fakes.
- The checkout may be detached. Create a feature branch from `1.x` before committing unless the user asks otherwise.

## Project Shape

- This is a BEAR.Sunday reference CMS: a HAL+JSON App resource API and Qiq/Page HTML. Public pages are read-only; `src/Resource/Page/Admin/*` has the article create/update/delete forms, behind the `UserInterface` / `AdminUserInterface` boundary and an OAuth login (`/admin/login` → `/admin/callback`). There is no JavaScript frontend.
- Pages reference App resources and own no domain state (`docs/conventions.md` §4 Reachability).
- Canonical implementation rules live in `docs/conventions.md`; read it before changing resource, query, SQL, schema, or fake-data behavior.
- To implement or transplant a pattern, start at `index.md` — the Kata (型) source index that maps an intent to canonical Source, Tests, the rules and questions to settle before writing, and a mastery checklist. Copy `canonical` Katas; `comparison-only` ones are for understanding. The `bear-kata` skill (`.claude/skills/bear-kata/SKILL.md`) routes intent → Kata.
- Useful orientation docs:
  - `README.md` for setup and the reading order.
  - `index.md` for the intent→source Kata index.
  - `docs/architecture.md` for the BDR layout and context composition.
  - `docs/resources.md` for URI and response shapes.
  - `alps.json` and `docs/alps.md` for semantic source-of-truth changes.
  - `tests/Fake/FakeSqlQuery.php` for how `#[DbQuery]` dispatch is faked.

## Runtime Contexts

- App contexts:
  - `hal-api-app` and `cli-hal-api-app` use the real database.
  - `fake-hal-api-app` uses `tests/Fake/FakeSqlQuery.php` and requires no DB; it binds a deterministic admin user.
  - `test-hal-api-app` is used by PHPUnit and composes the fake module.
  - `token-hal-app` installs `TokenModule`: the current user comes from an external issuer's access token, not the session (`kata/bearer-token-auth.md`).
- HTML (Page/Qiq) contexts:
  - `html-hal-app` and `cli-html-hal-app` install `HtmlModule` over the real database.
  - `html-test-hal-api-app` composes `TestModule` and `HtmlModule` so Page tests render against `FakeSqlQuery`. It defaults to `Visitor`; admin tests override the session.

## Development Commands

- Install dependencies: `composer install`
- Run the default no-DB test suite: `vendor/bin/phpunit`
- Run coding standards: `composer cs`
- Run static analysis: `composer sa`
- Run the full quality gate: `composer tests`
- Regenerate deterministic fake data and schemas: `composer semantic`
- Quick SQLite setup for real-DB trials: `composer sqlite:up`
- Serve Qiq/Page HTML: `composer serve` (`http://127.0.0.1:8081`)
- Serve the HAL JSON API: `composer serve:api` (`http://127.0.0.1:8080`)

## Coding Rules

- Keep the Read/Write split: `<Entity>QueryInterface` for reads and `<Entity>CommandInterface` for writes, both in `src/Query/`.
- Names are fixed in `docs/conventions.md` §3 and checked by `tests/Architecture/NamingTest.php`. Read §3 before naming a resource, a query method, a SQL file or a schema; when it has no rule for a case, add one there instead of inventing a name in the code.
- Entity classes are `final readonly` with public properties. `SELECT` column order must match the arguments of what the row becomes (`PDO::FETCH_FUNC`): the entity constructor, or the factory method with `#[DbQuery(factory: ...)]`.
- Never use `lastInsertId`. After an insert, read the row back by natural key (`bySlug`, `byEmail`, `byFilename`); with no natural key, make the id before the insert.
- `DbQueryInterceptor` sends `#[Pager]` methods to getPages/getCount, `PostQueryInterface` return types (`InsertedRow`/`AffectedRows`) to execPostQuery, and everything else, writes included, to getRow/getRowList by return type. It never calls `exec()`. `FakeSqlQuery` handles write SQL ids there.
- In resources with `#[Embed]`, preserve embedded request slots by adding scalar fields with `$this->body += [...]`. Without embeds, assign a literal `$this->body = [...]`.
- Use scalar resource parameters for short flat inputs. Use `src/Input/*Input.php` DTOs when the request has many fields, tri-state semantics, or a coherent named shape.
- `src/Resource/App/Variations/` has exactly three article resources; do not add a fourth. A variation of something else must show a framework axis they cannot (`MediaStream`).
- The top of `src/` is a closed list (`kata/src-layout.md`); do not add a top-level directory. Behaviour goes under `src/Service/` (sub-folders by feature), implementations of BEAR extension points under `src/Provide/<role>` (`Error`, `Representation`, `Router`, `Transfer`, `DataLoader`).
- Do not throw generic runtime exceptions from `src/`; add a domain exception under `src/Exception/` when a thrown exception is needed. Not-found reads should set 404 bodies instead of throwing.

## Generated And Data Files

- Fake data is in `var/fake/` and is deterministic: tables are `<entity>.jsonl` (one row per line), response samples are `<state>.json`.
- Response schemas live in `var/json_schema/*.json`; input validation schemas live in `var/json_validate/<entity>_<verb>.json`.
- ALPS changes should start from `alps.json`, then update generated docs/schemas as needed.
- API docs are generated by `composer doc`; CLI commands are regenerated by `composer cli`.

## Tests

- Default PHPUnit tests are hermetic and run without a database.
- Integration tests under `tests/Integration/` target MySQL and skip when MySQL is unavailable.
- Prefer internal fake classes from `tests/Fake/` over mocks.
- When changing resource behavior, add or update focused tests in `tests/Resource/`, `tests/Hypermedia/`, `tests/Entity/`, or `tests/Smoke/` to match the behavior touched.

## GitHub And Commit Notes

- Use English commit messages.
- Keep commits scoped to one logical phase.
- Add a sample app under `examples/apps/` in at least two PRs: first the app and its CI workflow, then Pages and the Kata docs (`docs/`, `kata/`, the apps tables). CodeRabbit on GitHub reviews at most 100 files per PR; if the app's PR still has more reviewable files, split the app further. The paths listed under `path_filters` in `.coderabbit.yaml` are outside its reviews; generated files under `docs/`, such as `docs/openapi.json`, count toward the limit.
- Do not add `codex`, `[codex]`, or other Codex branding to PR, issue, or commit titles.
