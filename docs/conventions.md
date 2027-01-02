# Conventions

[日本語](ja/conventions.md)

Cross-cutting "how to write code in this codebase" rules. Architecture
and pattern explanations live in [architecture.md](architecture.md);
this file is the companion that codifies the *decisions* made during
construction (see [journal/decisions-to-consult.md](journal/decisions-to-consult.md)
for the original discussion log).

When in doubt, follow what's here. New conventions land here first,
then the code/docs follow.

## Contents

1. [Code structure](#1-code-structure) — namespaces, directory layout, Read/Write split
2. [Contexts](#2-contexts) — `hal-api-app` / `cli-` / `fake-` / `test-` composition
3. [Naming](#3-naming) — class, URI, query method, resource property, SQL filename, JSON Schema filename, ALPS, HAL rel
4. [Resource patterns](#4-resource-patterns) — body construction, status codes, after-INSERT id, pagination, **input shape & validation**, exceptions, named arguments, method order, **cache**, **reachability (Page reads App)**
5. [Read/Write SQL contract](#5-readwrite-sql-contract) — column order, fetch mode, write-id detection
6. [File / data layout](#6-filedata-layout) — `var/` artefact placement
7. [Tests](#7-tests) — context wiring, hermetic fakes, hypermedia workflow tests
8. [Process](#8-process) — adopting a convention, retiring a deprecated one

---

## 1. Code structure

| What | Convention |
|------|-----------|
| Namespace root | `BEAR\Kata` |
| Top of `src/` | A closed list: `Bootstrap.php`, `Injector.php`, `Types.php` (Psalm type aliases), and the directories `Resource`, `Entity`, `Result`, `Input`, `Query`, `Service`, `Module`, `Provider`, `Factory`, `Attribute`, `Interceptor`, `Provide`, `Exception`. Anything with behaviour goes in `Service/`; implementations of BEAR's extension points go in `Provide/<role>` (`Error`, `Representation`, `Router`, `Transfer`, `DataLoader`). The question that decides each is in [`src-layout`](../kata/src-layout.md) (Japanese) |
| App root and `var/` | The files made in steps 1–4 of the [guide](ja/story-driven.md) (`stories.md`, `tags.html`, `alps.json`, `kata.md`, `mock/`) sit at the app root. The material made from step 5 on (`var/fake/`, `var/json_schema/`, `var/json_validate/`, `var/db/sql/`, `var/db/migrations/`) sits in `var/` |
| Fake placement | `tests/Fake/` — `composer.json` maps `BEAR\Kata\` to both `src/` and `tests/` (autoload + autoload-dev), so `fake-hal-api-app` (dev) and `test-hal-api-app` (test) both resolve `BEAR\Kata\Fake\*`. Production (`composer install --no-dev`) does not load `tests/`, keeping the prod artefact free of fake bindings |
| Module composition | `FakeModule` provides the binding; `TestModule` *installs* `FakeModule`. Two-stage so prod/cli/fake/test contexts can compose differently. The apps in `examples/apps/` need no test-only bindings, so they have `FakeModule` only. Their Fake-backed tests (rows, rules) run in `fake-hal-api-app`; the real-DB tests do not |
| Resource placement | `src/Resource/App/<Class>.php` — every URI is a class. No `App/Index.php` unless a "/" entry-point is meaningful |
| Read/Write split | Always two interfaces per entity: `<Entity>QueryInterface` (Read) and `<Entity>CommandInterface` (Write). Both live in `src/Query/` — the interface name suffix carries the Read/Write distinction so `MediaQuerySqlModule` can scan a single directory. Never mix Read and Write methods on the same interface |
| MediaQuery result placement | `src/Result/*` contains typed Ray.MediaQuery result objects returned from `src/Query/*Interface` methods. These are not domain entities; they wrap query execution context or DML metadata. For read queries, treat them as query-local projections: typed read-side views assembled from a specific `#[DbQuery]` result, not controller/service helpers. Keep the directory dedicated to query results so `src/Query` and `src/Result` stay a readable pair |

### Variation resources

`src/Resource/App/Variations/` contains comparison-only resources. The Article
set is fixed at exactly three GET implementations. They are not registered in
the ALPS profile and must not change the canonical
`src/Resource/App/Article.php` path.

| Variation | Axis | Question it answers |
|---|---|---|
| [`Variations\ArticleAsArray`](../src/Resource/App/Variations/ArticleAsArray.php) | data shape (entity vs array) | "Is the entity class worth the ceremony?" |
| [`Variations\ArticleSqlQuery`](../src/Resource/App/Variations/ArticleSqlQuery.php) | abstraction level (declarative `#[DbQuery]` vs programmatic `SqlQuery` class) | "What if `#[DbQuery]` isn't enough?" |
| [`Variations\ArticleRawPdo`](../src/Resource/App/Variations/ArticleRawPdo.php) | framework presence (MediaQuery vs raw `ExtendedPdoInterface`) | "What is MediaQuery actually doing for me?" |

Do not add a fourth Article variation. A non-Article variation is allowed only
when it demonstrates a different framework axis that cannot be shown by the
three Article reads. The current example is
[`Variations\MediaStream`](../src/Resource/App/Variations/MediaStream.php),
which keeps canonical `Media::onGet()` JSON-shaped and demonstrates
`BEAR.Streamer` by assigning an open file handle to `$this->body` with explicit
`Content-Type`, `Content-Length`, and `Content-Disposition` headers. It has no
`#[JsonSchema]` on the success path because the response body is a stream, not a
JSON document.

Use `composer demo:variations` when the goal is to compare these alternatives;
keep `composer demo` as the main golden path. See
[`src/Resource/App/Variations/README.md`](../src/Resource/App/Variations/README.md)
or
[`README.ja.md`](../src/Resource/App/Variations/README.ja.md)
for the short reading guide.

## 2. Contexts

| Context | Where it runs |
|---------|--------------|
| `hal-api-app` | Production HTTP |
| `cli-hal-api-app` | `bin/app.php`, `composer app`, `bin/cli/*` scripts |
| `fake-hal-api-app` | Dev runtime against `FakeSqlQuery` (no DB) — manual exploration |
| `test-hal-api-app` | PHPUnit (composes `FakeModule`) |
| `token-hal-app` | HTTP callers with an external issuer's access token; `TokenModule` replaces the session user ([`bearer-token-auth`](../kata/bearer-token-auth.md), Japanese) |

`fake-` and `test-` are the canonical prefixes; do not invent variants.

## 3. Naming

### Class / interface
- Read interface: `<Entity>QueryInterface` (e.g. `ArticleQueryInterface`)
- Write interface: `<Entity>CommandInterface` (e.g. `ArticleCommandInterface`)
- Entity: `final readonly class` with public properties only
- `<Entity>` in a Query/Command interface is the singular of the table name,
  and the SQL ids start with it. The class a query returns may have another
  name: approval's `UserQueryInterface` reads `users` (`user_by_email`) and
  returns `Member`.

[`tests/Architecture/NamingTest.php`](../tests/Architecture/NamingTest.php)
checks this section in the CMS and in every app under `examples/apps/`.

### Resource class and URI

| Kind | Class (App and Page alike) | URI |
|---|---|---|
| One item | `<Entity>` | `/article` |
| Collection | plural `<Entity>s`, never `<Entity>List` | `/articles`, `/categories` |
| State transition or operation | `<Entity><Verb>` | `/article-publish`, `/todo-complete` |

An App resource and the Page that shows it have the same class name. The
class follows the URL, not the ALPS id: the state `ArticleList` is the class
`Articles`, linked by `#[Alps('ArticleList')]`.

In `<Entity><Verb>`, `<Entity>` is what the user acts on, even when the row
is written to another table: attaching a file to a request is `RequestAttach`,
and its write is `AttachmentCommandInterface::add()` (next section).

### Query / Command method names
**Reads use noun-form (queryable noun + qualifier); writes use verb-form
(imperative action).** Same vocabulary as the SQL filenames below, so
that `#[DbQuery('article_item')] public function item(int $id)` speaks
one language across attribute and signature.

| Kind | Method shape | Examples |
|---|---|---|
| Single-row read by primary key | `item` | `item(int $id)` |
| Single-row read by natural key | `by<NaturalKey>` | `bySlug`, `byEmail`, `byFilename`; for a key of several columns, the names in the order of the unique index: `byProviderSubject`; for a key held by another table, what that table identifies: `byIdentity` |
| Newest row of a set | `last` | `last(string $requestId)` |
| Multi-row read | `list` (variants: `list<Variant>`) | `list()`, `listByArticle(int $articleId)`, `listPending()` |
| Single-row write | imperative verb | `add`, `update`, `delete` |
| State transition of an existing row | the verb of the ALPS transition; a verb for the change itself when several transitions share it or ALPS has none | `publish`, `submit`, `complete`; `decide`, `start` |
| Multi-row write | `<verb>By<Key>`, or a verb that names the set | `deleteByImport`, `clear`, `purgeFinished` |
| Link-table write | imperative verb | `clear`, `link` (e.g. `ArticleTagCommandInterface`) |

`item` (canonical PK lookup) and `by<NaturalKey>` (alternate access
path) are intentionally distinct shapes: PK is the technical identity
handle, natural keys (`slug`, `email`, `filename`) are domain-meaningful
alternates. The asymmetry encodes that real distinction.

A write belongs to the `<Entity>CommandInterface` of the table it writes. A
transition that inserts or deletes a row of another table uses `add` or
`delete` there, not its own verb: approving a request also calls
`DecisionCommandInterface::add()`.

`item` ↔ `list` form a lexical pair that mirrors BEAR's resource
shapes: `Article` (item resource) ↔ `Articles` (collection resource);
`item($id)` ↔ `list(...)`.

After INSERT, fetch the new row by natural key via `by<NaturalKey>`,
not `lastInsertId`. The natural key is what the client supplied;
re-SELECT gives back the assigned id without driver-dependent state.
An entity without a natural key gets its id from the application; see
[After-INSERT id](#after-insert-id).

### Resource property names

Resources hold dependencies on Query/Command interfaces. Reads are
**queryable nouns**, writes are **action tools** — name them
accordingly:

| Dependency | Property pattern | Example |
|---|---|---|
| Primary entity's `<Entity>QueryInterface` | `$<entity>` | `private ArticleQueryInterface $article` |
| Primary entity's `<Entity>CommandInterface` | `$<entity>Cmd` | `private ArticleCommandInterface $articleCmd` |
| Auxiliary / link-entity's interface | the same rule, with the full entity name | `private ArticleTagCommandInterface $articleTagCmd` |

The asymmetric naming carries information:

- `$this->article->item($id)` reads as "the article-source's item by
  id" — receiver is a queryable noun, method qualifies the query.
  Mirrors Rails `Article.find(id)` in role even though syntax differs.
- `$this->articleCmd->add(...)` reads as "the article command, add" —
  receiver is a tool, method names the action.

In a Resource focused on a single entity (`Article`, `Author`, etc.),
the unsuffixed property name reserves the read role for the primary
entity, distinguishing it from auxiliary write-only links.

### SQL filenames
- Pattern: `<entity>_<method>.sql` in `var/db/sql/`: the interface name without
  `QueryInterface` / `CommandInterface`, then the method, both in snake_case
- Verbs match the method names above:
  - `item` ↔ `<entity>_item.sql`
  - `by_<key>` ↔ `<entity>_by_<key>.sql`
  - `list` ↔ `<entity>_list.sql`, `<entity>_list_by_<x>.sql`
  - `add` / `update` / `delete` ↔ same
  - link-table verbs ↔ `<link>_clear.sql`, `<link>_link.sql`
- Examples: `article_item.sql`, `article_by_slug.sql`,
  `article_list.sql`, `article_add.sql`, `article_update.sql`,
  `article_delete.sql`, `article_tag_clear.sql`, `article_tag_link.sql`

### JSON Schema filenames
- Response (`var/json_schema/`): the ALPS state in lowerCamelCase
  (`article.json`, `articleList.json`). A write that returns only ids uses
  `<entity>Ref.json` (`todoRef.json`).
- Input (`var/json_validate/`), in snake_case, named after the resource and not
  the table it writes:
  - creating or changing the entity itself: `<entity>_create.json`,
    `<entity>_update.json` (`article_create.json`; `ListRename` uses
    `list_update.json`)
  - any other `<Entity><Verb>`: `<entity>_<verb>.json` (`request_approve.json`)
  - the parameters of a GET: the class name (`Month` uses `month.json`)
  - only an id, shared by several methods: `<entity>_id.json` (`import_id.json`)
  - older names that do not follow this: `auth_exchange.json`,
    `cache_article_tags_update.json`
- The CMS keeps a few older snake_case response names (`write_response.json`,
  `auth_response.json`, …). `NamingTest` lists them; do not add to them.

### ALPS Ontology
- Flat, schema.org-anchored: the descriptor id is the plain field name
  (`title`, `status`, `slug`, `publishedAt`), with `def` pointing to
  schema.org where a match exists (`title` → `https://schema.org/headline`,
  `body` → `https://schema.org/articleBody`). Shared vocabulary is
  deliberate: `name` is a single descriptor reused by author, category,
  and tag — the meaning is anchored by `def`, not by an entity prefix.
- Cross-entity references keep their prefix (`authorId`, `categoryId`,
  `tagId`, `articleId`, `parentId`) because they name another entity's
  identity, not a field of the owning entity.
- SSOT is `alps.json`; this section describes it, not the
  other way around.

### HAL rel naming — split by ALPS layer
This is the critical rule. ALPS has two distinct layers and HAL has
two distinct collections (`_links` and `_embedded`); align them:

| Where | Source layer | Examples |
|-------|--------------|----------|
| `#[Link]` rel | ALPS **Choreography** (transition verbs) | `goArticleList`, `goAuthor`, `doCreateArticle`, `doDeleteTag` |
| `#[Embed]` rel | ALPS **Taxonomy** (entity nouns) | `author`, `category`, `tagList` |

Do not mix: `#[Embed(rel: 'goAuthor', ...)]` is wrong because `go*` is a
Choreography (client-followable transition), while embed is a
server-included taxonomy instance. Keep the namespaces separate.

This split is also enforced from the test side — see
[§7.1 Hypermedia workflow tests](#71-hypermedia-workflow-tests).

## 4. Resource patterns

### Body construction
`$this->body` is the single output channel of a `ResourceObject`. The
`Embed` interceptor injects `Request` objects into `$this->body[$rel]`
*before* `onGet` runs. Therefore:

- **`onGet` with `#[Embed]`**: use `+=` (no-overwrite union). This
  protects the embed-injected slots and makes the intent explicit
  ("add own data, do not touch what was already there"):
  ```php
  $this->body['author']->addQuery(['id' => $article->authorId]);
  $this->body['category']->addQuery(['id' => $article->categoryId]);
  $this->body['tagList']->addQuery(['articleId' => $article->id]);

  $this->body += [
      'id' => $article->id,
      'slug' => $article->slug,
      // ...
  ];
  ```
- **`onGet` that replaces embed slots** (a Page that turns the embedded
  `Request`s into arrays for its template): compute each value into a
  variable first, then assign once with `$this->body = [...] + $this->body;`.
  The keys of the literal replace the slots and `+ $this->body` adds the
  rest unchanged. The literal shows only the shape, and `$this->body` is
  read only before it is replaced:
  ```php
  $author = $this->materialise($this->body['author']);
  $category = $this->materialise($this->body['category']);

  $this->body = [
      'author' => $author,
      'category' => $category,
      // ...
  ] + $this->body;
  ```
- **`onGet` without `#[Embed]`, `onPost`, `onPut`, `onDelete`, error
  paths**: literal `$this->body = [...]`. The shape is readable
  top-to-bottom as JSON.
- **Sequential `$this->body['k'] = $v;` is not used.** It hides the
  response shape across many lines and provides no semantic over `+=`
  or literal.

Reasoning: `+` ("union") is "do not overwrite", not "left wins by
priority". When the entity's own fields can never collide with embed
rels (which is enforced by §3 — embeds use taxonomy nouns, body fields
are scalar), `+=` is the most semantically precise operator.

### Page template not-found pattern

Page resources that load a single primary entity by id return 404 with
`body = ['message' => '<X> not found']`. The Qiq template still gets
invoked on 4xx, so without a guard it warns when reading properties on
the null entity. Throw a per-entity domain exception at the top of the
template; the framework's `catch (Throwable)` path routes to
`templates/Error.php`.

```php
<?php
/**
 * @var \BEAR\Kata\Entity\Article|null $article
 */
if (! isset($article) || $article === null) {
    throw new \BEAR\Kata\Exception\ArticleNotFoundException();
}
?>
```

The exception is per-entity (`ArticleNotFoundException`,
`AuthorNotFoundException`, …), not shared, mirroring the existing
`BEAR\Kata\Exception\*NotFoundException` family. Only the *primary*
entity needs the guard; list-shaped vars are always lists (possibly
empty), not null. In a form that both creates and edits, the entity is null
on create too, so guard `$values`, which every form has.

Every Page test for such a resource includes
`testNotFoundRendersErrorTemplate` so the warning regression is caught.

### Status codes

This table is for the CMS. An app built from stories follows step 3 of the
[story guide](ja/story-driven.md#step-3) (Japanese) instead: a write other than creation
answers 303 + `Location`, and invalid input is 400.

| Method | Success | Not found | Validation fail (App layer) | Validation fail (Page layer) |
|--------|---------|-----------|-----------------------------|-------------------------------|
| GET | 200 | 404 | n/a | n/a |
| POST (creates a resource) | 201 + `Location` header | n/a | `ValidationException` thrown | 422 + form re-render |
| POST (action / non-creating) | 200 + body | n/a | `ValidationException` thrown | 422 + form re-render |
| PUT | 200 | 404 | `ValidationException` thrown | 422 + form re-render |
| DELETE | 204 | 404 | n/a | n/a |
| Unique key or foreign key violation (e.g. duplicate `slug`) | — | — | `PDOException` thrown (inside `#[Transactional]`: `RollbackException`); 409 over HTTP (`ExceptionStatusMapper`) | 409 (article form: re-render) |
| POST (state transition, already in target state) | — | — | 409 + `{message, id, status}` (e.g. `ArticlePublish` on an already-published article) | — |

App resources surface validation failure as a thrown
`ValidationException` (carrying `field => list<string>`), not a 422
body — there is no `app://` transfer layer to convert thrown errors
to HTTP status codes. Page resources catch and render the 422 form.
See [validation-layer-design.md](journal/validation-layer-design.md)
for the wiring.

**POST is not always creation.** `201 + Location` only applies when the
POST adds a new addressable resource (e.g. `Article::onPost` creates
`/article?id=N`). Action-style POSTs that don't create a new URI —
auth code-for-session exchange, password reset confirm, "log this
event" endpoints — return `200` with the result body and no `Location`
header. The `#[JsonSchema(params:)]` input-validation rule still
applies.

**State-transition resources** (e.g. `ArticlePublish`) live alongside
the entity resource rather than as a method on it. The URI carries
the transition; the entity resource keeps verb-rich CRUD. See
[`article-publish-flow-design.md`](journal/article-publish-flow-design.md).

### After-INSERT id
Never `lastInsertId` (driver-dependent, awkward to fake). When the entity has
a natural key, re-SELECT via `by<NaturalKey>` using the value the client
supplied (slug / email / filename). When it has none (a todo, a request, a
member), the application makes the id before the INSERT and passes it to
`add()`: inject `IdGeneratorInterface` (`examples/apps/todo`) so that a test
can fix the id. The canonical Resource-facing
`Command` side usually returns `void`. State-transition commands may return
MediaQuery's `AffectedRows` when the resource must distinguish a successful
move from a concurrent conflict; `ArticleCommandInterface::publish()` is the
canonical example. If a non-Resource caller needs DML metadata, keep that as
an explicit sample/read-model command; see
[MediaQuery samples](media-query-samples.md).

### Pagination
Article collection reads use Ray.MediaQuery's `#[Pager]` and return
`PagesInterface`. Resource code reads `$pages[$page]`, maps the returned
Page object's associative `data` rows through `ArticleFactory`, and uses
`total`, `hasNext`, and `maxPerPage` fields. The DB-free fake implements
the same contract with Pagerfanta's `ArrayAdapter`, so tests exercise the
same pagination shape without requiring PDO-backed pages.

### Article visibility and status filters

Keep the App resource and Page resources deliberately different:

- `app://self/articles` is an API collection. Its `status` query parameter is
  optional; omitting it returns all lifecycle states, while `status=draft` and
  `status=published` are explicit API filters.
- Public `page://self/articles` is reader-facing HTML. It always queries
  with `status=published`; caller-supplied `status=draft` must not expose draft
  rows. The detail page `page://self/article` follows the same rule: a draft
  is a 404.
- `page://self/admin/articles` is editor-facing HTML. It may expose all,
  draft, or published rows, but only within the authenticated author's ownership
  boundary.

### Input shape & validation

The codebase deliberately mixes two input shapes — DTO at the Resource
boundary for some endpoints, named scalar parameters for others —
chosen per endpoint by **what the actual signature shape calls for**,
not by uniform rule. The pattern catalog is short on purpose; the
educational value is in seeing each pattern *applied where it fits*.

#### Current applications and rationale

| Endpoint | Shape | Validation | Rationale |
|---|---|---|---|
| `Article::onPost` | `ArticleCreateInput` DTO | `#[JsonSchema(schema: 'write_response.json', params: 'article_create.json')]` | 9 fields including `tagIds` list — flat signature would be unreadable; cohere as a struct |
| `Article::onPut`  | `ArticleUpdateInput` DTO | `#[JsonSchema(schema: 'write_response.json', params: 'article_update.json')]` | 7 fields including tri-state `tagIds` (`null`/`[]`/list with replace semantics) — tri-state needs typed carrier |
| `Auth::onPost`    | `AuthExchangeInput` DTO  | `#[JsonSchema(schema: 'auth_response.json', params: 'auth_exchange.json')]` | OAuth `code`/`state` is a meaningful struct, not two unrelated scalars; readability over field count |
| `Author::onPost`  | scalar | `#[JsonSchema(params: 'author_create.json')]` | 3 trivial fields; method signature *is* the contract |
| `Author::onPut`   | scalar | `#[JsonSchema(params: 'author_update.json')]` | same |
| `Tag::onPost`     | scalar | `#[JsonSchema(params: 'tag_create.json')]`    | 2 fields |
| `Category::onPost`/`onPut` | scalar | `#[JsonSchema(params: 'category_*.json')]` | 4 fields, all independent scalars |
| `Media::onPost`   | scalar | `#[JsonSchema(params: 'media_create.json')]`  | 6 fields but each is an independent property; no nesting or tri-state — borderline DTO territory, intentionally scalar to show the upper bound of "still readable as a flat list" |

**DTO-shaped methods are validated end-to-end** as of
[BEAR.Resource 1.31.1](https://github.com/bearsunday/BEAR.Resource/releases/tag/1.31.1)
([#356](https://github.com/bearsunday/BEAR.Resource/issues/356)) and
[BEAR.ApiDoc 1.9.1](https://github.com/bearsunday/BEAR.ApiDoc/releases/tag/1.9.1)
([#81](https://github.com/bearsunday/BEAR.ApiDoc/issues/81)).
`JsonSchemaInterceptor` now unpacks `#[Input]` DTO arguments before
validating against the `params:` schema, so `var/json_validate/<entity>_<verb>.json`
constraints (slug regex, status enum, length limits, …) are enforced
at the resource boundary. `OpenApiGenerator` emits the matching
`requestBody` schema, so the openapi contract reflects the same
shape. See
[`docs/journal/decisions-to-consult.md`](journal/decisions-to-consult.md)
P8-#45 for the diagnosis history.

#### Native array DTO inputs

BEAR.Resource 1.x-dev (via Ray.InputQuery 1.1) supports native
`array` and `array|null` constructor parameters for `#[Input]` DTOs at
the resource boundary. Use the real type on collection fields:
`ArticleCreateInput::tagIds` is `array $tagIds = []`, and
`ArticleUpdateInput::tagIds` is `array|null $tagIds = null` for the
tri-state update contract. Malformed non-array shapes are rejected by
Ray.InputQuery and wrapped by BEAR.Resource as `ParameterException`
(400-class) before the DTO constructor runs; the DTO only normalises
valid arrays with `array_values()`. JSON Schema still owns per-element
constraints such as `items` and `minimum`.

`Auth::onPost` uses a dedicated `auth_response.json` (string subject
id from the OAuth provider) rather than the shared
`write_response.json` (integer DB id) — pick the response schema by
what the endpoint actually returns, not by template.

#### Decision rule (fit-driven)

When designing a new endpoint, decide by the *shape's* needs, not by
seeking pattern coverage:

- **Stay scalar** when the parameter list is a short, flat list of
  trivial fields whose names map 1:1 to JSON Schema properties, with
  no nested or tri-state structure. `#[JsonSchema(params: '<entity>_<verb>.json')]`
  validates the named arguments and the method signature *is* the
  contract. This is the default.
- **Use an Input DTO** when any of:
  - parameter count crosses the readability threshold (~7+ fields)
  - any field has tri-state or partial-update semantics (e.g.
    `null` / `[]` / non-empty list, where omitted ≠ explicit empty)
  - the fields cohere as a named struct that's meaningful beyond
    the resource (e.g. an OAuth callback pair)

  Define `BEAR\Kata\Input\<Action>Input` as `final readonly class`
  with `#[Input]` on each constructor parameter, type the resource
  argument as `#[Input] <Dto>`, and BEAR.Resource's `InputParam` (via
  `Ray\InputQuery\InputQueryInterface`) materialises the object from
  the flat request array before the method runs. No module install —
  bound by `BEAR\Resource\Module\ResourceClientModule`.

Examples in this codebase: `src/Input/ArticleCreateInput.php`,
`ArticleUpdateInput.php`, `AuthExchangeInput.php`, consumed by
`Article::onPost`, `Article::onPut`, `Auth::onPost`.

#### Page resources stay scalar (provisional)

Even when a Page resource crosses the 7-field threshold or has
tri-state form input (e.g. `Page/Admin/Article::onPost`), keep the
parameter list scalar for now. A DTO is technically the better fit
for form receivers — it can host derived fields (`birthdate → age`)
and acts as a typed `unsafe → safe` boundary that absorbs HTML form
shape (`""` → `null`, mixed → `list<int>`, …). The blocker is
documentation: ApiDoc does not yet consume the phpdoc input-param
expansion (see `docs/001-input-param-expansion.md`), so a Page Input
DTO would not surface in the documentation today.

Treat ApiDoc gaining input-param support as the migration trigger.
When that lands, Page resources move to `#[Input] <Dto>` form input,
and the form-normalisation logic that currently lives in resource
helpers (e.g. `Page/Admin/Article::normaliseValues`) moves into the
DTO constructor.

App-layer Input DTOs (`ArticleCreateInput`, etc.) are unaffected —
those are already the validated/documented surface that Page
resources POST into via `app://self/<resource>`.

#### Why DTOs are not pushed through the Command interface

Ray.MediaQuery natively supports Input DTOs in `#[DbQuery]` interfaces
(verified via `vendor/ray/media-query/src/ParamConverter.php::expandInputObjects()`;
documented in the official manual:
https://bearsunday.github.io/manuals/1.0/ja/database_media.html#rayinputqueryとの連携).
We deliberately do **not** use it.

Reason — the layer that calls the Command is not a passthrough.
`ArticleWriter::create()` / `update()` unpacks the DTO into scalar args
at the Command boundary because it also runs `syncTags()`, performs a
`bySlug` round-trip, and may rearrange write/read sequencing. Hiding
that work behind a single DTO pass would misrepresent what it does. The unpack step (~8 lines) reads
as documentation of which fields hit SQL versus which fields drive
separate orchestration (e.g. `tagIds` → `syncTags`, never bound into
`article_update.sql`).

This is the per-codebase reason to keep the Command boundary scalar;
Ray.MediaQuery's DTO support remains the right choice for codebases
where the Resource-to-Command boundary is genuinely a passthrough.

Coupling `<Entity>CommandInterface` to a per-resource `Input` shape
would also erase the §1 Read/Write layer split. Positional unpacking
at the call site is consistent with the §4 named-arguments rule
below — clear verb-then-fields order, no literal bool, no skipped
middle.

### Exceptions
- No generic `LogicException` / `RuntimeException`. Define
  `BEAR\Kata\Exception\<DomainName>Exception` for any thrown
  exception originating in `src/`.
- Read errors (not found) return 404 via `$this->code` — do not throw.
- Request-validation failure throws
  `BEAR\Kata\Exception\ValidationException` (not the framework's
  `JsonSchemaRequestException`) carrying a `field => list<string>` map.
  `JsonSchemaRequestExceptionHandler` groups BEAR.Resource's structured
  request-schema errors; Page resources catch and surface it as a 422 form
  re-render. Response-schema failures remain framework
  `JsonSchemaResponseException` failures (5xx-class), not user input errors.
  See
  [validation-layer-design.md](journal/validation-layer-design.md).

#### `errorMessage` keys in JSON Schema (ajv-errors convention)

Schemas under `var/json_validate/*.json` may carry an
`errorMessage` keyword next to the constraint it overrides. The
constraint itself stays — `pattern: "^[a-z]+$"` still does the
validating; `errorMessage.pattern` only owns the wire copy.

```json
"slug": {
  "type": "string",
  "pattern": "^[a-z0-9][a-z0-9-]*$",
  "errorMessage": {
    "pattern": "Slug must contain only lowercase letters, digits and hyphens."
  }
}
```

Required-field copy lives at the parent under
`errorMessage.required.<field>`. `errorMessage` can also be a plain
string, used as a fallback for any failure on the property.

BEAR.Resource resolves these `errorMessage` templates while mapping validator
rows into `JsonSchemaError` objects, before this app's request handler sees
them. The app handler should therefore use `$error->message` as already
rendered and only group messages by field.

Add `errorMessage` only when the default validator message reads
awkwardly or the admin vocabulary needs to land — schemas without
overrides still work, falling through to the validator's default.

### Named arguments at call sites
**Positional is the default.** Use named arguments only where
positional breaks the reader's ability to decode the call. The PHP
8.0 RFC introduced named arguments for exactly two situations; we
adopt those two, and nothing more.

Use named when:

1. **A literal `true` / `false` is passed.** `execute($sql, true,
   false)` cannot be decoded from type or order; the signature has to
   be opened. This is the RFC's flagship example (Popov: "three
   booleans").
   ```php
   // bad
   $query->execute($sql, true, false);
   // good
   $query->execute($sql, cache: true, strict: false);
   ```
   Bool passed via a *variable* (`$query->execute($sql, $useCache)`)
   carries meaning in the variable name; positional is fine.

2. **A middle optional argument is skipped.** Filling defaults just
   to reach the one you wanted erases the call's intent.
   ```php
   // bad
   htmlspecialchars($s, ENT_COMPAT | ENT_HTML401, 'UTF-8', false);
   // good
   htmlspecialchars($s, double_encode: false);
   ```

Stay positional otherwise — even for many-arg calls — when type and
verb order make the call decodable:

```php
new Point($x, $y);
new Range($min, $max);
$fs->move($src, $dst);                    // direction-verb
$cache->remember($key, $ttl, $callback);
$client->request($method, $url, $options);
$command->add($slug, $title, $body, $excerpt, $status,
              $publishedAt, $authorId, $categoryId);
```

Argument count alone is **not** a reason to use named arguments. A
call that's hard to read because there are too many arguments is a
*signature-design* problem, not a call-site problem; fix the design.

Decision order at the call site:
1. Literal `true`/`false` → named
2. Skipping a middle optional → named
3. Otherwise → positional

When named keeps creeping in, the signature is the smell:
- **Aggregate into a value object.** Many-arg commands take one DTO.
  Constructors of "struct objects" (Larry Garfield's term) are the
  natural place for named.
- **Drop `bool` parameters.** Split `save()` / `forceSave()`, or use
  `enum SaveMode`. PHPMD `BooleanArgumentFlag` flags this for the
  same reason.
- **Split the method.** "`true` / `false` switches behavior" is an
  SRP violation in disguise.

Scope: this convention covers internal interfaces (Read/Write
boundaries, Resource-layer calls). Public library APIs are
out-of-scope — there, parameter names become part of the BC
contract; consider `@no-named-arguments` (PHPStan / Psalm /
PHP-CS-Fixer) instead.

Explicitly **not** adopted:
- "3+ arguments → named" — pulls in healthy calls like
  `cache->remember($key, $ttl, $callback)` and erodes positional as
  the default.
- "5+ arguments → named" — count thresholds hide design problems
  behind call-site syntax.
- "Same-typed 2+ → named" — sweeps in `Point(x, y)` and
  direction-verbs `move(src, dst)`.
- "Any nullable parameter → named" — `?string` itself doesn't cause
  swap bugs; the *skip-the-default* case is already covered by rule 2.
- "Any `bool` parameter → named" — `$force` via a variable is
  self-explaining. The breakage is specifically literal `true`/`false`.

References:
- PHP 8.0 named arguments RFC (Popov)
- PHP Internals News Ep. 59 — Popov frames `true, true, false` as
  the canonical case
- Larry Garfield, "PHP 8.0 named arguments" — named as a *targeted*
  tool for struct-object construction
- PHPMD `BooleanArgumentFlag` — `bool` parameter as SRP smell
- `@no-named-arguments` in PHPStan / Psalm / PHP-CS-Fixer — for
  library-boundary BC, not internal style

### Method order inside a Resource
1. `__construct`
2. Public `on*` handlers in HTTP-verb order (`onGet`, `onPost`, `onPut`,
   `onDelete`)
3. `private` helpers, after every public method

Reading top-to-bottom should mirror the public surface first, the
implementation detail last. Helpers above the handlers force the reader
to skim past internal plumbing before reaching the entry point.

### Cache — `#[Cacheable]` and cross-resource invalidation

The QueryRepository cache showcase lives at `src/Resource/App/Cache/*`
and is exercised by `composer demo:cache`. It demonstrates the two
patterns the codebase canonicalizes — nothing else is allowed.

#### Default — leaves are user-zero-code

A read resource that does not aggregate other resources needs only
`#[Cacheable]`. The framework writes the self URI tag at save time, and
`RefreshSameCommand` (auto-registered by `#[Cacheable]`) purges that
tag on `PUT` / `POST` / `PATCH` / `DELETE` to the same URI. **Do not
touch `Header::SURROGATE_KEY`, do not inject `UriTagInterface`, do not
call `DonutRepositoryInterface::invalidateTags()`.** Each of those
duplicates what the framework already does and breaks the
`CacheDependency::depends()` assertion that forbids mixing manual and
automatic Surrogate-Key writes on the same response.

Canonical example: `Cache\Author`, `Cache\Tag`. The reflection tests
`AuthorCacheTest::testSourceContainsNoCachePrimitives` pin the
user-zero-code invariant — refactors that re-introduce manual cache
code will fail the test.

#### Cross-resource dependency — two shapes

When a parent's invalidation depends on **another resource's URI**,
the codebase recognises two shapes. Pick by whether the dependency
set is statically expressible at declaration time.

**Shape A — `#[Embed]` alone (automatic).** When the parent composes
exactly the children it depends on via `#[Embed]`, no manual cache
code is required. `QueryRepository::setCacheDependency` walks the
body before HAL renders, materializes each `AbstractRequest`, and
merges every Cacheable child's Surrogate-Key into the parent
automatically. `Cache\AuthorProfile` is the canonical example:
`#[Embed(rel: 'author', src: 'app://self/cache/author')]` is the
whole contract. The reflection test
`AuthorProfileCacheTest::testSourceHasNoManualCacheCode` pins this —
re-introducing `fromAssoc()` or `Header::SURROGATE_KEY` to a single-
child parent will fail it.

**Shape B — explicit `fromAssoc` (dynamic / body-derived).** When
the dependency set is **N URIs whose count or parameters come from
the database**, `#[Embed]` cannot statically express it. The parent
reads its rows and maps them through
`UriTagInterface::fromAssoc('<template>', $assocList)`, assigning
the result to `Header::SURROGATE_KEY`. `Cache\ArticleTags` is the
canonical example: it reads N tag rows and maps them via
`$this->uriTag->fromAssoc('app://self/cache/tag{?id}', $items)`.
When `$items === []`, leave the header unset — `fromAssoc([])`
returns `''` and Symfony's tag-aware cache adapter rejects empty
tags. The exactly-one-line invariant is pinned by
`ArticleTagsCacheTest::testSourceHasExactlyOneFromAssocCall`.

Pick A whenever the dependency set is `#[Embed]`-expressible. Reach
for B only when the dependency count or parameters are
body-derived.

**Shape C — explicit `#[DonutCache]` (scalar HAL preview).**
`Cache\ArticlePreview` is the explicit `#[DonutCache]` example. Keep it
scalar-only in this HAL API: donut-hole placeholders rely on string rendering
through `DonutRequest::__toString()`, while HAL object rendering serializes
unrendered request placeholders as objects. Use `#[Embed]` + `#[Cacheable]`
for HAL embed dependency teaching, and use explicit `#[DonutCache]` here only
to show the no-ETag donut view cache path.

#### Query-string variant invalidation

`#[Purge(uri: 'app://self/articles')]` intentionally covers only the canonical
article list URI. Query-string variants such as
`app://self/articles?categoryId=3` are distinct cache entries.

Do not add an application-specific invalidator until a concrete CMS workflow
needs those cached filter variants. A custom purge service can be correct in a
production application, but it does not teach a reusable BEAR.Sunday primitive.
This catalog therefore keeps the executable examples on `#[Purge]`, `#[Embed]`
dependency propagation, explicit `fromAssoc()`, and explicit `#[DonutCache]`.

#### Anti-patterns

- Writing the self URI into `Header::SURROGATE_KEY` — the framework's
  `SurrogateKeys::setSurrogateHeader` already does this.
- Calling `DonutRepositoryInterface::invalidateTags()` from `onPut` /
  `onDelete` — `CommandInterceptor` + `RefreshSameCommand` already
  purge the self URI tag on writes to `#[Cacheable]` resources.
- Mixing `#[Embed]` and `fromAssoc()` on the same response. Assigning
  `Header::SURROGATE_KEY` manually short-circuits the body-walk
  auto-merge (`setCacheDependency` early-returns when the header is
  already set), so the embed's child tags are silently dropped unless
  you include them in your `fromAssoc` list yourself. Pick one shape
  per resource — A or B, never both.
- Reaching for `fromAssoc()` when there is no cross-resource
  dependency at all — the default `#[Cacheable]`-only leaf is the
  correct shape.
- Combining explicit `#[DonutCache]` with HAL `#[Embed]` in this project.
  It teaches a renderer mismatch instead of cache semantics.

### File upload with `#[InputFile]`

`MediaUpload` is the canonical file-upload example. Keep `Media::onPost`
as scalar metadata so the project shows both parameter styles side by side.

- Use `#[InputFile] FileUpload|ErrorFileUpload $file`.
- Keep size/type/extension checks in the resource as well as the attribute:
  tests can pass pre-built `FileUpload` objects through the query array, which
  intentionally bypasses `FileUploadFactory` validation.
- A Page that passes an upload on to the App resource declares the same limits in
  its own `#[InputFile]`. The factory looks into the bytes only where the file
  arrives; the App resource receives a ready-made `FileUpload` and sees only the
  type the browser claimed (`Page/Admin/MediaUpload`).
- Write runtime files to `CMS_UPLOAD_DIR` (default `var/tmp/uploads`), not to
  tracked fixture directories.
- After storing the file, create Media metadata through `MediaCommandInterface`
  and recover the new row with `byFilename()`.

### Reachability — Page reads App

This is the design conclusion that decides where a piece of information
lives. It is one question asked repeatedly: **should this information
exist on the App surface?** Yes → App resource (`app://`). No → Page.

#### The principle

A Page reads an App resource because the information has to be
*operable in the App context*. Domain information that belongs on the
App surface is defined as an App resource; the Page **references** it,
it does not **own** it.

Being an App resource means the information is **reachable** from *all*
of: the HAL API, the CLI (`#[Cli]`), `#[Embed]`, `#[Link]`,
`#[Cacheable]`, JSON Schema, and ALPS. Information placed in a Page is
trapped on the HTML island — invisible from every one of those
surfaces.

The context relation is **one-directional**: `Page → App` may
reference; `App → Page` does not exist. So even at a 1:1 mapping the
Page reads the App — not to avoid duplication, but to keep the
information *resident in the App context*.

Two kinds of failure, asymmetric in severity:

| Failure | Severity | What it costs |
|---|---|---|
| The Page assembles information that has **no corresponding `app://`** | **severe — forbidden** | a reachability *hole*: invisible from API / CLI / Embed |
| The Page **re-assembles** information that already exists in App | minor | hurts DRY but preserves reachability |

Lean toward referencing. A duplication is a smell; a hole is a defect.

**The only exception is pure presentation derivatives** — things with
no meaning on the API surface: `bodyHtml`, the CSRF token, form display
state, empty-list messages, auth toggles, not-found guards. These may
be owned by the Page.

#### App holds state; context binds the representation

An App resource holds **state only**; its representation is bound from
the outside by the *outer context*. The App is indifferent to how it is
rendered:

- under `hal-api-app`, `HalRenderer` emits JSON;
- under `html-hal-app`, the App resource *also* has an HTML template in
  `templates/App/*`, rendered by `CmsQiqRenderer`.

Canonical example: `src/Resource/App/Authors.php`
(`app://self/authors`, `#[Cacheable]`) holds the author collection as
body state; `templates/App/Authors.php` is its HTML representation (a
`<ul>` fragment) used only under `html-hal-app`.
`src/Resource/Page/Authors.php` references it via
`#[Embed(rel: 'authorList', src: 'app://self/authors')]`, and
`templates/Page/Authors.php` only lays it out with `<?= $authorList ?>`.

`CmsQiqRenderer` pre-resolves each embedded child `Request` to a string
*before* the page template runs, to avoid Qiq block-state clobbering
(the shared-clone header bug).

#### Choosing the embed kind

Ownership of the **representation** is decided by embed kind: **normal
embed → App owns it; self embed → Page owns it.**

- **Show the child representation as-is → NORMAL embed** (the base
  form). The child enters under the `{rel}` namespace, so
  `{child.name}` keeps a DTO-like unit of meaning consistent across
  body, template, and HAL output. The App holds the HTML template used
  in the display. `Authors` above is the canonical example.
- **Fuse several children's data into one integrated view the Page
  lays out itself → SELF embed** (`rel: '_self'`): flatten the child
  body into the parent's top level and discard the child
  representation.

Two constraints on self-embed:

1. A resource embedded as `_self` **must** use `#[Cacheable]` (value
   cache). `#[CacheableResponse]` / `#[DonutCache]` restore only the
   *view* on a cache hit, not the *body*, so `linkSelf` (which reads
   the body) breaks. The framework enforces this with a domain
   exception.
2. Self-embed's flat merge **collides** on multiple children
   (`user.name` and `contact.name` both become `name`) and loses
   provenance. The namespaced normal embed is the safer default.

#### Cache and representation

Refinements from measurement:

- App-layer cache holds **representation-independent state only**
  (`#[Cacheable]` `type=value`: body saved, `view=null`).
- Representation-bearing cache (`type=view` / `#[CacheableResponse]`)
  requires **per-context pool separation**: the cache key `getUriKey`
  is URI-only and does not distinguish rendering context, so on a
  shared pool an HTML view can bleed into a HAL response.
- App does **not** reflect a render failure into its own state
  (`code`).

### Share code by injection, not inheritance

BEAR's own classes do not call methods a parent class provides, and an
application class follows the same rule. Do not write a base class or a
trait whose methods a resource calls (`$this->show(…)`,
`parent::…()`). When code needs sharing, make it a class and inject it
([coding guide](https://bearsunday.github.io/manuals/1.0/en/coding-guide.html)).

- A GET Page that only shows an App resource declares it with
  `#[Embed(rel: '_self', src: 'app://self/…')]`. The embed copies the
  App body and status code into the Page, so no helper is needed.
- A POST Page writes the 303 and its `Location` from the App result
  itself. It is a few lines; write them in each Page instead of
  gathering them in one place.

```php
public function onPost(string $todoId): static
{
    $app = $this->resource->put('app://self/todo-complete', ['todoId' => $todoId]);
    $this->code = $app->code;
    $this->body = $app->body;
    if ($app->code === Code::SEE_OTHER) {
        $this->headers['Location'] = $app->headers['Location'];
    }

    return $this;
}
```

When the App answers 201, the Page turns it into a 303 to the same
`Location` (`examples/apps/todo/src/Resource/Page/Lists.php`).

Base classes and traits a framework provides as an extension point
are out of scope: Ray.Di's `AbstractModule` (`$this->bind()`), Qiq's
`HtmlHelpers`, bear/streamer's `StreamTransferInject`, and
`parent::__construct()` in an exception. Tests are out of scope too: a
test case may extend a base test case and call its helpers, such as
`follow()` in `AbstractWorkflowTestCase`.

## 5. Read/Write SQL contract

- `SELECT` column order **must** match the Entity's `__construct`
  positional argument order (PDO::FETCH_FUNC contract via Ray.MediaQuery's
  `FetchNewInstance`). Adding a column means updating both files in
  lock-step.
- `DbQueryInterceptor` routes every `#[DbQuery]` call through
  `getRow` / `getRowList` based on the return type. Writes (`void`
  return) still go through the same path; do **not** call `exec()`
  directly.

## 6. File/data layout

| Kind | Location |
|------|----------|
| Read/Write SQL | `var/db/sql/<entity>_<verb>.sql` |
| Doctrine migrations | `var/db/migrations/Version<timestamp>.php` |
| Response JSON Schema | `var/json_schema/<state>.json` (flat, no subdirs; [§3](#json-schema-filenames)) |
| Input JSON Schema | `var/json_validate/<entity>_<verb>.json` |
| Fake data | `var/fake/<entity>.jsonl` for tables (one row per line), `var/fake/<state>.json` for response samples (deterministic, `mt_srand(42)`) |
| ALPS profile | `alps.json` (single source of truth for semantics) |
| Generated apidoc | `docs/api.html`, `docs/alps.html`, `docs/alps.svg`, `docs/openapi.json`, `docs/llms.txt`, `docs/terms.html`, `docs/terms.md`, `docs/audit.md`, `docs/examples/*`, `docs/schemas/*` |
| README spec | `docs/readme-spec.md` (shared top-level README shape) |

## 7. Tests

- Unit tests (no DB): default suite, run by `vendor/bin/phpunit`.
- Integration tests (real DB): run against MySQL (not SQLite). Auto-skip
  when MySQL is unreachable.
- No mocks. External services use Docker; internal dependencies use
  Fake classes from `tests/Fake/`.

### 7.1 Hypermedia workflow tests

A workflow test in `tests/Hypermedia/` is a **user story told by
linking small steps with `#[Depends]`** — the `ResourceObject`
returned by one step is the input the next step follows a rel from.
**One file per story**: the class name is the story title, the
method names are the steps, and PHPUnit's testdox output reads top
to bottom as the user story:

```text
Reader Browses By Tag (BEAR\Kata\Hypermedia\ReaderBrowsesByTag)
 ✔ Opens tag list
 ✔ Picks a tag
 ✔ Views articles under that tag
 ✔ Opens an article
 ✔ Looks up the author

Editor Manages Article (BEAR\Kata\Hypermedia\EditorManagesArticle)
 ✔ Creates an article
 ✔ Reads back the new article
 ✔ Revises the article
 ✔ Retires the article
```

Each step is one line in the body
(`return $this->follow($prev, $rel, $vars)`); the narrative is in
the class name, the method names, and the `#[Depends]` chain — not
in the body. Workflow tests are different in purpose from the
per-resource smoke tests in `tests/Resource/`: those validate one
endpoint at a time; workflow tests validate that the resources are
*connected* the way ALPS says they are.

Rules:

1. **One file per story.** Each story is its own
   `<Actor><Verb>Test` class extending
   `Hypermedia\AbstractWorkflowTestCase`. The class name carries
   the actor (`ReaderBrowsesByTag`, `EditorManagesArticle`), so
   step methods drop it (`testOpensTagList`, not
   `testReaderOpensTagList`). Contract pins (e.g. HAL envelope
   shape) live in their own `*ContractTest` class, separate from
   the stories.
2. **Only one hard-coded URI per story — the entry point.** Every
   subsequent transition goes through `ResourceInterface::href($rel,
   $vars, $ro)`, which reads the `#[Link]` annotation off the source
   resource and expands the URI Template. Renaming a rel — i.e.
   renaming an ALPS Choreography transition — will break the chain
   and surface here.
3. **One step per `#[Depends]`-linked test method.** The first test
   in a story performs the entry GET (or POST) and returns the
   `ResourceObject`; each follow-up declares
   `#[Depends('previousStep')]` and receives that object as its
   first parameter. Method names are third-person narrative present
   so the testdox report reads like the user story.
4. **Name the body field in the Link template; follow without vars.**
   The template is expanded from the source body, both for the
   `_links` a client sees and for `follow($ro, 'goAuthor')`. Every
   resource exposes its own primary key as `id`, so `{?id}` always
   means the source's own id. A link to another entity names the
   foreign key: `app://self/author?id={authorId}`. With
   `app://self/author{?id}` an article's id would request the author
   with the same number, usually a 200 for the wrong author. Pass
   vars only for a link followed from a collection, where the id
   comes from the chosen item:
   `follow($articles, 'goArticle', ['id' => $articles->body['items'][0]['id']])`.
5. **Per-step shape validation belongs to `#[JsonSchema]`, not
   workflow tests.** Workflow tests assert status codes, rel
   chains, and business invariants (e.g. an edit must be visible to
   the next read). They do not duplicate field-level checks. The
   `follow()` helper in `AbstractWorkflowTestCase` centralises the
   "transition succeeded" check so step bodies stay one-liners.
6. **Canonical lifecycle: create → read → edit → read → delete →
   404.** This is the minimum coverage for any write-capable
   resource and is the spine of `EditorManagesArticleTest`
   (`testCreatesAnArticle` → … → `testRetiresTheArticle`).
7. **`_embedded` vs `_links` are pinned in a contract test, not in
   stories.** Taxonomy nouns (`author`, `category`, `tagList`)
   appear under `_embedded`; Choreography verbs (`goAuthor`,
   `doCreateArticle`) appear under `_links`. The HAL envelope
   contract is asserted in `HalEnvelopeContractTest` so a slip on
   either side fails one isolated test instead of polluting a
   narrative (see
   [§3 HAL rel naming](#hal-rel-naming--split-by-alps-layer)).
8. **`Location` after `POST` is the navigation cue.** A hypermedia
   client cannot guess the URL of a just-created resource, so
   `onPost` returns `Location: /<noun>?id=<id>` and the workflow
   test follows it the same way a browser would. PUT and DELETE are
   unsafe transitions invoked directly by HTTP method — they are
   not advertised as `_links` rels by design.

A test that hard-codes `app://self/article` mid-chain, asserts
JsonSchema-shaped fields, or compresses an entire story into one
method body is a workflow test in name only. Move such checks to
the appropriate `tests/Resource/` test, rely on the schema
attribute, or split the narrative into `#[Depends]`-linked steps in
its own `<Actor><Verb>Test` file.

## 8. Process

| What | Convention |
|------|-----------|
| Commit message | English, multi-paragraph allowed for non-trivial change |
| Commit granularity | One logical phase per commit |
| Failed/exploratory commits | Kept as history, not squashed |
| `Co-Authored-By` line | Not used (Claude-only contribution acknowledged via commit message body if needed) |
| `CLAUDE.md` in repo | Yes — project-specific gotchas for future AI sessions |
| Branch from main (`1.x`) | Always create a feature branch; never commit to `1.x` directly |

---

## See also

- [architecture.md](architecture.md) — BDR pattern, contexts,
  intentionally-not-built list
- [alps.md](alps.md) — ALPS profile flow into code
- [readme-spec.md](readme-spec.md) — shared README shape for
  BEAR.Sunday-aligned reference projects
- [resources.md](resources.md) — HAL response shapes per resource
- [journal/decisions-to-consult.md](journal/decisions-to-consult.md) —
  original discussion log; the "OK" outcomes there are codified above
