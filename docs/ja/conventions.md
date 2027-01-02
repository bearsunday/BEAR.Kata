# 規約

[English](../conventions.md)

「このコードベースでどうコードを書くか」の cross-cutting なルールです。
アーキテクチャやパターンの説明は [architecture.md](architecture.md) にあります。
このファイルは、構築中に下した *決定事項* を成文化する companion です
(元の議論ログは [../journal/decisions-to-consult.md](../journal/decisions-to-consult.md)
にあります)。

迷ったときはここに従ってください。新しい規約はまずここに着地し、それから
コードや他のドキュメントが追従します。

## 目次

1. [コード構造](#1-コード構造) — namespace、ディレクトリ配置、Read/Write 分離
2. [Contexts](#2-contexts) — `hal-api-app` / `cli-` / `fake-` / `test-` の構成
3. [命名](#3-命名) — class、URI、query メソッド、resource property、SQL ファイル名、JSON Schema ファイル名、ALPS、HAL rel
4. [Resource パターン](#4-resource-パターン) — body 構築、status code、INSERT 後の id、ページネーション、**input shape & validation**、例外、named arguments、メソッド順序、**キャッシュ**、**Reachability（Page は App を読む）**
5. [Read/Write SQL contract](#5-readwrite-sql-contract) — カラム順、fetch mode、書き込み id 検出
6. [ファイル / データ配置](#6-ファイルデータ配置) — `var/` の成果物配置
7. [テスト](#7-テスト) — context wiring、hermetic な fake、ハイパーメディアのワークフローテスト
8. [プロセス](#8-プロセス) — 規約の採用、deprecate された規約の引退

---

## 1. コード構造

| What | Convention |
|------|-----------|
| Namespace root | `BEAR\Kata` |
| `src/` の直下 | 閉じた一覧です。`Bootstrap.php`、`Injector.php`、`Types.php`（Psalm の型の別名）と、`Resource`、`Entity`、`Result`、`Input`、`Query`、`Service`、`Module`、`Provider`、`Factory`、`Attribute`、`Interceptor`、`Provide`、`Exception` のディレクトリだけを置きます。振る舞いを持つものは `Service/` に、BEAR の拡張点の実装は `Provide/<役割>`（`Error`、`Representation`、`Router`、`Transfer`、`DataLoader`）に置きます。どこに入るかを決める問いは [`src-layout`](../../kata/src-layout.md) にあります |
| アプリ直下と `var/` | [手順書](story-driven.md)の手順 1〜4 で作るファイル（`stories.md`、`tags.html`、`alps.json`、`kata.md`、`mock/`）はアプリの直下に置きます。手順 5 から作る材料（`var/fake/`、`var/json_schema/`、`var/json_validate/`、`var/db/sql/`、`var/db/migrations/`）は `var/` に置きます |
| Fake の配置 | `tests/Fake/` — `composer.json` は `BEAR\Kata\` を `src/` と `tests/` の両方にマッピング (autoload + autoload-dev) しているので、`fake-hal-api-app` (dev) と `test-hal-api-app` (test) のどちらでも `BEAR\Kata\Fake\*` を解決できます。Production (`composer install --no-dev`) では `tests/` をロードしないので、prod 成果物に fake binding が混入しません |
| Module 構成 | `FakeModule` が binding を提供し、`TestModule` が `FakeModule` を *install* します。prod / cli / fake / test の各 context が異なる構成を取れるよう二段階にしています。`examples/apps/` のアプリはテストだけの束縛が要らないので、`FakeModule` だけを持ちます。Fake で流すテスト（row・ルール）は `fake-hal-api-app` で動かし、実 DB のテストは使いません |
| Resource 配置 | `src/Resource/App/<Class>.php` — すべての URI が class です。"/" entry-point に意味がない限り `App/Index.php` は作りません |
| Read/Write 分離 | entity ごとに必ず 2 つの interface を作ります: `<Entity>QueryInterface` (Read) と `<Entity>CommandInterface` (Write)。両方とも `src/Query/` に置き、interface 名の suffix で Read/Write の区別を担うことで、`MediaQuerySqlModule` が単一ディレクトリをスキャンできます。Read と Write を同じ interface に混在させてはいけません |
| MediaQuery result 配置 | `src/Result/*` は `src/Query/*Interface` method から返される型付き Ray.MediaQuery result object の置き場です。これは domain entity ではなく、query execution context や DML metadata を包む object です。read query では query-local projection、つまり特定の `#[DbQuery]` 結果から組み立てる型付き read-side view として扱います。controller / service helper ではありません。このディレクトリは query result 専用に保ち、`src/Query` と `src/Result` が読みやすい対になるようにします |

### Variation resources

`src/Resource/App/Variations/` には、比較目的のみの Article GET 実装が ちょうど 3 つ
入っています。これらは ALPS profile に登録されておらず、canonical な
`src/Resource/App/Article.php` のパスを変更してはいけません。

| Variation | 軸 | 答える問い |
|---|---|---|
| [`Variations\ArticleAsArray`](../../src/Resource/App/Variations/ArticleAsArray.php) | データ表現 (entity vs array) | "entity class を作る価値はあるのか？" |
| [`Variations\ArticleSqlQuery`](../../src/Resource/App/Variations/ArticleSqlQuery.php) | 抽象レベル (declarative `#[DbQuery]` vs programmatic `SqlQuery` class) | "`#[DbQuery]` で済まないときはどうするか？" |
| [`Variations\ArticleRawPdo`](../../src/Resource/App/Variations/ArticleRawPdo.php) | フレームワークの有無 (MediaQuery vs raw `ExtendedPdoInterface`) | "MediaQuery は実際何をしてくれているのか？" |

Article の 4 つ目の variation を追加してはいけません。Article 以外の variation は、
上の 3 つでは示せない、フレームワークの別の軸を示すときだけ置けます。いまの例は
[`Variations\MediaStream`](../../src/Resource/App/Variations/MediaStream.php) です。
canonical な `Media::onGet()` を JSON の形に保ったまま、開いた file handle を
`$this->body` に入れ、`Content-Type`、`Content-Length`、`Content-Disposition` を明示して
`BEAR.Streamer` を示します。応答の body が JSON ではなくストリームなので、成功時の
経路に `#[JsonSchema]` はありません。

代替設計を比較したいときは
`composer demo:variations` を使い、`composer demo` はメインの golden path として
保ちます。短い読みガイドは
[`src/Resource/App/Variations/README.md`](../../src/Resource/App/Variations/README.md)
または
[`README.ja.md`](../../src/Resource/App/Variations/README.ja.md)
を参照してください。

## 2. Contexts

| Context | どこで動くか |
|---------|--------------|
| `hal-api-app` | Production HTTP |
| `cli-hal-api-app` | `bin/app.php`、`composer app`、`bin/cli/*` スクリプト |
| `fake-hal-api-app` | `FakeSqlQuery` に対する Dev runtime (DB なし) — 手動の動作確認など |
| `test-hal-api-app` | PHPUnit (`FakeModule` を構成) |
| `token-hal-app` | 外の発行者のアクセストークンで呼ぶ HTTP。`TokenModule` が session の利用者を差し替えます（[`bearer-token-auth`](../../kata/bearer-token-auth.md)） |

`fake-` と `test-` が canonical な prefix です。バリエーションを勝手に作らないでください。

## 3. 命名

### Class / interface
- Read interface: `<Entity>QueryInterface` (例: `ArticleQueryInterface`)
- Write interface: `<Entity>CommandInterface` (例: `ArticleCommandInterface`)
- Entity: public プロパティのみを持つ `final readonly class`
- Query / Command interface の `<Entity>` は表の名前の単数形で、SQL id もこれで
  始めます。クエリが返すクラスの名前は違っても構いません。approval の
  `UserQueryInterface` は `users` を読み（`user_by_email`）、`Member` を返します。

[`tests/Architecture/NamingTest.php`](../../tests/Architecture/NamingTest.php) が、
CMS と `examples/apps/` の全アプリでこの節を検査します。

### Resource のクラス名と URI

| 種類 | クラス名（App も Page も同じ） | URI |
|---|---|---|
| 1 件 | `<Entity>` | `/article` |
| 一覧 | 複数形 `<Entity>s`。`<Entity>List` にしない | `/articles`、`/categories` |
| 状態遷移・操作 | `<Entity><Verb>` | `/article-publish`、`/todo-complete` |

App リソースと、それを見せる Page は同じクラス名にします。クラス名は ALPS の id
ではなく URL に従います。状態 `ArticleList` のクラスは `Articles` で、
`#[Alps('ArticleList')]` が両者を結びます。

`<Entity><Verb>` の `<Entity>` は、書く先が別の表でも、利用者が操作する対象です。
稟議にファイルを添付する操作は `RequestAttach` で、書き込みは
`AttachmentCommandInterface::add()` です（次の節）。

### Query / Command メソッド名
**Read は名詞形 (queryable な名詞 + 修飾)、Write は動詞形 (命令形のアクション)
を使います。** 下にある SQL ファイル名と同じ語彙なので、
`#[DbQuery('article_item')] public function item(int $id)` は attribute と
signature の間で同じ言語を話します。

| 種類 | メソッドの形 | 例 |
|---|---|---|
| 主キーによる単行 read | `item` | `item(int $id)` |
| 自然キーによる単行 read | `by<NaturalKey>` | `bySlug`、`byEmail`、`byFilename`。複数の列からなるキーは、一意索引の列の順に並べる: `byProviderSubject`。キーが別の表にあるときは、その表が表すものの名前にする: `byIdentity` |
| 集合の中で最新の 1 行 | `last` | `last(string $requestId)` |
| 複数行 read | `list` (variant: `list<Variant>`) | `list()`、`listByArticle(int $articleId)`、`listPending()` |
| 単行 write | 命令形動詞 | `add`、`update`、`delete` |
| すでにある行の状態遷移 | ALPS の遷移の動詞。複数の遷移が共有する変化と、ALPS に無い内部の変化は、その変化を表す動詞 | `publish`、`submit`、`complete`。`decide`、`start` |
| 複数行 write | `<verb>By<Key>`、または集合を表す動詞 | `deleteByImport`、`clear`、`purgeFinished` |
| Link テーブルの write | 命令形動詞 | `clear`、`link` (例: `ArticleTagCommandInterface`) |

`item` (canonical な PK lookup) と `by<NaturalKey>` (代替アクセスパス) は意図的に
異なる形にしています: PK は技術的な identity ハンドル、自然キー
(`slug`、`email`、`filename`) はドメインで意味のある代替手段です。この非対称性
が両者の役割の違いをエンコードします。

書き込みは、書く表の `<Entity>CommandInterface` に置きます。遷移が別の表に行を足す・
消すときは、遷移の動詞ではなく `add`・`delete` にします。稟議の承認は
`DecisionCommandInterface::add()` も呼びます。

`item` ↔ `list` は語彙的なペアを成し、BEAR の resource shape をミラーします:
`Article` (item resource) ↔ `Articles` (collection resource);
`item($id)` ↔ `list(...)`。

INSERT のあと、新しい行は `lastInsertId` ではなく `by<NaturalKey>` で自然キー
経由で取得します。自然キーは client が渡したものなので、re-SELECT すれば
driver 依存の状態に頼らずに付与された id を返せます。自然キーの無い entity の id は
アプリが作ります（[INSERT 後の id](#insert-後の-id)）。

### Resource property 名

Resource は Query / Command interface への依存を保持します。Read は
**queryable な名詞**、Write は **アクションのツール** です — それに応じて命名
します:

| 依存 | property パターン | 例 |
|---|---|---|
| 主 entity の `<Entity>QueryInterface` | `$<entity>` | `private ArticleQueryInterface $article` |
| 主 entity の `<Entity>CommandInterface` | `$<entity>Cmd` | `private ArticleCommandInterface $articleCmd` |
| 補助 / link entity の interface | 同じ規則を entity の全名に当てる | `private ArticleTagCommandInterface $articleTagCmd` |

非対称な命名が情報を運びます:

- `$this->article->item($id)` は「article ソースの item を id で」と読めます —
  receiver が queryable な名詞で、メソッドが query を修飾します。Rails の
  `Article.find(id)` と syntax は違いますが役割としてはミラーしています。
- `$this->articleCmd->add(...)` は「article command、add せよ」と読めます —
  receiver はツール、メソッドはアクション名です。

単一 entity に焦点を当てた Resource (`Article`、`Author` 等) では、suffix なしの
property 名は read 役を主 entity に予約し、補助的な write-only リンクと区別します。

### SQL ファイル名
- パターン: `var/db/sql/` 配下の `<entity>_<method>.sql`。interface 名から
  `QueryInterface` / `CommandInterface` を除いたものとメソッド名を、どちらも
  snake_case にします
- 動詞は上のメソッド名と一致させます:
  - `item` ↔ `<entity>_item.sql`
  - `by_<key>` ↔ `<entity>_by_<key>.sql`
  - `list` ↔ `<entity>_list.sql`、`<entity>_list_by_<x>.sql`
  - `add` / `update` / `delete` ↔ 同じ
  - link テーブル動詞 ↔ `<link>_clear.sql`、`<link>_link.sql`
- 例: `article_item.sql`、`article_by_slug.sql`、
  `article_list.sql`、`article_add.sql`、`article_update.sql`、
  `article_delete.sql`、`article_tag_clear.sql`、`article_tag_link.sql`

### JSON Schema ファイル名
- 応答（`var/json_schema/`）: ALPS の状態を lowerCamelCase にした名前
  （`article.json`、`articleList.json`）。id だけを返す書き込みは
  `<entity>Ref.json`（`todoRef.json`）。
- 入力（`var/json_validate/`）は snake_case で、書く表ではなくリソースの名前に
  従います:
  - entity そのものを作る・変える: `<entity>_create.json`、`<entity>_update.json`
    （`article_create.json`。`ListRename` は `list_update.json`）
  - ほかの `<Entity><Verb>`: `<entity>_<verb>.json`（`request_approve.json`）
  - GET の引数: クラス名（`Month` は `month.json`）
  - 複数のメソッドで共有する、id だけの入力: `<entity>_id.json`（`import_id.json`）
  - この規則より古い名前: `auth_exchange.json`、`cache_article_tags_update.json`
- CMS には、これより古い snake_case の応答名（`write_response.json`、
  `auth_response.json` など）が残っています。`NamingTest` に列挙してあり、
  増やしません。

### ALPS Ontology
- Entity prefix を付けます: `articleId`、`articleSlug`、`articleTitle`、
  `categoryParentId`、`mediaAlt`。`id` / `slug` 単体ではいけません
  (entity 間で衝突するリスクがあります)。
- `#[Alps]`: App リソースのクラスに状態の id、メソッドに遷移の id を、メソッドの最初の属性として付けます。クラス名は ALPS の id ではなく URL に従います ([`alps-reference-integrity`](../../kata/alps-reference-integrity.md))。

### HAL rel 命名 — ALPS layer で分割する
これは決定的なルールです。ALPS には 2 つの層があり、HAL にも 2 つの collection
(`_links` と `_embedded`) があります。揃えてください:

| どこ | 元の layer | 例 |
|------|-----------|-----|
| `#[Link]` rel | ALPS **Choreography** (transition 動詞) | `goArticleList`、`goAuthor`、`doCreateArticle`、`doDeleteTag` |
| `#[Embed]` rel | ALPS **Taxonomy** (entity 名詞) | `author`、`category`、`tagList` |

混ぜないでください: `#[Embed(rel: 'goAuthor', ...)]` は誤りです — `go*` は
Choreography (client が follow できる遷移) ですが、embed は server が含める
taxonomy インスタンスだからです。名前空間を分けて保ってください。

## 4. Resource パターン

### Body 構築
`$this->body` は `ResourceObject` の唯一の出力 channel です。`Embed` interceptor
は `onGet` が走る *前* に `Request` オブジェクトを `$this->body[$rel]` に注入
します。したがって:

- **`#[Embed]` ありの `onGet`**: `+=` (no-overwrite union) を使います。これは
  embed が注入したスロットを保護し、意図を明示的にします
  (「自分のデータを足し、もとからあるものには触れない」):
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
- **embed のスロットを置き換える `onGet`** (埋め込まれた `Request` を
  テンプレート用の配列にする Page など): 値を先に変数へ取り出し、
  `$this->body = [...] + $this->body;` で 1 回だけ代入します。リテラルの
  キーがスロットを置き換え、`+ $this->body` が残りをそのまま足します。
  リテラルには shape だけが残り、`$this->body` を読むのは置き換える前だけに
  なります:
  ```php
  $author = $this->materialise($this->body['author']);
  $category = $this->materialise($this->body['category']);

  $this->body = [
      'author' => $author,
      'category' => $category,
      // ...
  ] + $this->body;
  ```
- **`#[Embed]` なしの `onGet`、`onPost`、`onPut`、`onDelete`、エラーパス**:
  リテラルの `$this->body = [...]`。shape が JSON として上から下まで読めます。
- **逐次的な `$this->body['k'] = $v;` は使いません。** これは多数の行に
  response shape を散らし、`+=` やリテラルに対して何の semantic 上の利点も
  ありません。

理由: `+` (「union」) は「上書きしない」であり、「左を優先で勝たせる」では
ありません。entity 自身のフィールドが embed rel と衝突しえないとき (§3 で
強制 — embed は taxonomy 名詞、body field は scalar)、`+=` は意味的に最も
精密な演算子になります。

### Page テンプレート not-found パターン

id で単一の primary entity をロードする Page resource は、404 を返すとき
`body = ['message' => '<X> not found']` をセットします。4xx でも Qiq
template は呼び出されるため、ガードなしで null entity のプロパティを参照
すると警告が出ます。テンプレート先頭で entity ごとのドメイン例外を投げる
ことで、フレームワークの `catch (Throwable)` 経路が `templates/Error.php`
にルーティングします。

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

例外は entity ごと (`ArticleNotFoundException`、`AuthorNotFoundException`
など) で、既存の `BEAR\Kata\Exception\*NotFoundException` 系列に揃えます。
ガードが必要なのは *primary* entity のみ。list 形式の変数は常に list
(空かもしれない) であり、null ではありません。
作成と編集を兼ねる form では、作成のときも entity が null なので、
どの form にもある `$values` でガードします。

該当する Page test には `testNotFoundRendersErrorTemplate` を必ず加え、
警告のリグレッションを検出します。

### Status code

この表は CMS のものです。ストーリーから作るアプリは、[手順書](story-driven.md#step-3)の
手順 3 に従います。作成ではない書き込みは 303 + `Location`、入力の誤りは 400 です。

| Method | 成功 | 見つからない | 検証失敗 (App 層) | 検証失敗 (Page 層) |
|--------|------|-------------|--------------------|--------------------|
| GET | 200 | 404 | n/a | n/a |
| POST (リソースを作成する) | 201 + `Location` ヘッダ | n/a | `ValidationException` を throw | 422 + form 再描画 |
| POST (アクション / 非作成) | 200 + body | n/a | `ValidationException` を throw | 422 + form 再描画 |
| PUT | 200 | 404 | `ValidationException` を throw | 422 + form 再描画 |
| DELETE | 204 | 404 | n/a | n/a |
| unique key・外部キーの違反 (例: 重複 `slug`) | — | — | `PDOException` を throw（`#[Transactional]` の中では `RollbackException`）。HTTP では 409 (`ExceptionStatusMapper`) | 409 (記事フォームは再描画) |
| POST (状態遷移、すでに目的状態) | — | — | 409 + `{message, id, status}` (例: `ArticlePublish` を public 済み article に対して) | — |

App リソースは検証失敗を `ValidationException` (`field => list<string>`
を保持) として throw します。422 body にはなりません — `app://` には
thrown error を HTTP status に変換する transfer layer が存在しないためです。
Page リソースは catch して 422 form を描画します。配線の詳細は
[validation-layer-design.md](../journal/validation-layer-design.md)
を参照してください。

**POST は常に作成ではありません。** `201 + Location` は POST が新しい
addressable resource を追加する場合に限ります (例: `Article::onPost` が
`/article?id=N` を作成)。新しい URI を作らない action 型 POST — 認証
code-for-session 交換、パスワードリセット確定、「このイベントを記録する」
endpoint — は結果 body と一緒に `200` を返し、`Location` ヘッダは付けません。
`#[JsonSchema(params:)]` の input 検証ルールはどちらの場合でも適用されます。

**状態遷移リソース** (例: `ArticlePublish`) はエンティティリソースの
メソッドではなく、別リソースとして並べます。URI が遷移を表現し、
エンティティリソースは verb-rich な CRUD に集中させます。詳細は
[`article-publish-flow-design.md`](../journal/article-publish-flow-design.md)
を参照してください。

### INSERT 後の id
`lastInsertId` を使ってはいけません (driver 依存で fake しにくい)。自然キーのある
entity は、client が渡した値 (slug / email / filename) を使い、`by<NaturalKey>` で
再 SELECT します。自然キーの無い entity（ToDo、稟議、会員）は、INSERT の前に
アプリが id を作って `add()` に渡します。テストで id を固定できるように
`IdGeneratorInterface` を注入します（`examples/apps/todo`）。canonical な Resource 向け `Command` 側は通常 `void` を返します。
ただし状態遷移 command では、resource が成功した遷移と concurrent conflict を
区別する必要がある場合に MediaQuery の `AffectedRows` を返して構いません。
`ArticleCommandInterface::publish()` がその標準例です。Resource 以外の caller が
DML metadata を必要とする場合は、明示的な sample/read-model command として
分けます。例は [MediaQuery サンプル](media-query-samples.md) を参照してください。

### ページネーション
Article collection read は Ray.MediaQuery の `#[Pager]` を使い、
`PagesInterface` を返します。Resource code は `$pages[$page]` を読み、返された
Page object の associative `data` rows を `ArticleFactory` に通し、`total`、
`hasNext`、`maxPerPage` を使います。DB なし fake は Pagerfanta の
`ArrayAdapter` で同じ contract を実装し、PDO-backed Pages がなくても同じ
pagination shape をテストします。

### Article visibility と status filter

App resource と Page resource は意図的に違う扱いにします:

- `app://self/articles` は API collection です。`status` query parameter は任意で、
  省略時はすべての lifecycle state を返します。`status=draft` と
  `status=published` は明示的な API filter です。
- Public `page://self/articles` は reader-facing HTML です。常に
  `status=published` で query し、caller が `status=draft` を送っても draft row を
  露出させてはいけません。詳細の `page://self/article` も同じ規則で、draft は
  404 です。
- `page://self/admin/articles` は editor-facing HTML です。認証済み author の
  ownership boundary 内に限って、all / draft / published を表示できます。

### Input shape & validation

このコードベースは意図的に 2 種類の入力 shape を混在させています — 一部の
endpoint は Resource 境界で DTO、別の endpoint は名前付き scalar parameter
を使います。endpoint ごとに **実際の signature shape が要求するもの** で
選び、画一的なルールでは選びません。パターンカタログがあえて短いのは、
教育的価値が「どのパターンが、どこで、なぜ適合するか」を見ることにあるから
です。

#### 現在の適用と理由

| Endpoint | Shape | Validation | 理由 |
|---|---|---|---|
| `Article::onPost` | `ArticleCreateInput` DTO | `#[JsonSchema(schema: 'write_response.json', params: 'article_create.json')]` | `tagIds` list を含む 9 フィールド — flat な signature では読めない。struct としてまとめる |
| `Article::onPut`  | `ArticleUpdateInput` DTO | `#[JsonSchema(schema: 'write_response.json', params: 'article_update.json')]` | tri-state `tagIds` を含む 7 フィールド (`null`/`[]`/list で replace semantics) — tri-state は型付きの carrier が必要 |
| `Auth::onPost`    | `AuthExchangeInput` DTO  | `#[JsonSchema(schema: 'auth_response.json', params: 'auth_exchange.json')]` | OAuth の `code`/`state` は意味のある struct で、無関係な 2 つの scalar ではない。フィールド数より読みやすさを優先 |
| `Author::onPost`  | scalar | `#[JsonSchema(params: 'author_create.json')]` | trivial な 3 フィールド。メソッド signature *が* contract |
| `Author::onPut`   | scalar | `#[JsonSchema(params: 'author_update.json')]` | 同上 |
| `Tag::onPost`     | scalar | `#[JsonSchema(params: 'tag_create.json')]`    | 2 フィールド |
| `Category::onPost`/`onPut` | scalar | `#[JsonSchema(params: 'category_*.json')]` | 4 フィールド、すべて独立した scalar |
| `Media::onPost`   | scalar | `#[JsonSchema(params: 'media_create.json')]`  | 6 フィールドだが、それぞれ独立したプロパティ。nest や tri-state はない — DTO 領域の境界線。「flat な list として読めるかどうか」の上限を見せるために意図的に scalar |

**DTO 形のメソッドは end-to-end で validate されます** — これは
[BEAR.Resource 1.31.1](https://github.com/bearsunday/BEAR.Resource/releases/tag/1.31.1)
([#356](https://github.com/bearsunday/BEAR.Resource/issues/356)) と
[BEAR.ApiDoc 1.9.1](https://github.com/bearsunday/BEAR.ApiDoc/releases/tag/1.9.1)
([#81](https://github.com/bearsunday/BEAR.ApiDoc/issues/81)) 以降の話です。
`JsonSchemaInterceptor` は `params:` schema で検証する前に `#[Input]` DTO の引数
を unpack するようになり、`var/json_validate/<entity>_<verb>.json` の制約
(slug 正規表現、status enum、長さ上限など) が resource 境界で強制されます。
`OpenApiGenerator` は対応する `requestBody` schema を出力し、openapi の contract
が同じ shape を反映します。診断の経緯は
[`../journal/decisions-to-consult.md`](../journal/decisions-to-consult.md) P8-#45
を参照してください。

#### Native array DTO input

BEAR.Resource 1.x-dev (Ray.InputQuery 1.1 経由) は Resource 境界の
`#[Input]` DTO で native な `array` / `array|null` constructor parameter
を扱えます。collection field には実際の型を使います:
`ArticleCreateInput::tagIds` は `array $tagIds = []`、tri-state update の
`ArticleUpdateInput::tagIds` は `array|null $tagIds = null` です。非 array の
不正な shape は Ray.InputQuery が拒否し、BEAR.Resource が
`ParameterException` (400 系) として wrap するため、DTO constructor には
到達しません。DTO 側は妥当な配列を `array_values()` で正規化するだけです。
`items` や `minimum` のような element ごとの制約は引き続き JSON Schema が
担当します。

`Auth::onPost` は共有の `write_response.json` (整数 DB id) ではなく専用の
`auth_response.json` (OAuth provider 由来の string subject id) を使います —
response schema は endpoint が実際に何を返すかで選び、テンプレートで選ばないでください。

#### 判断ルール (fit-driven)

新しい endpoint を設計するときは、パターン網羅を求めず、*shape* の必要に
基づいて判断します:

- **scalar に留める** — parameter list が短く flat で trivial、フィールド名が
  JSON Schema property と 1:1 にマップでき、nest や tri-state 構造がない場合。
  `#[JsonSchema(params: '<entity>_<verb>.json')]` が名前付き引数を validate し、
  メソッド signature *が* contract です。これがデフォルト。
- **Input DTO を使う** — 以下のいずれかが当てはまる場合:
  - parameter 数が読みやすさの閾値を超える (~7+ フィールド)
  - tri-state や部分更新 semantics を持つフィールドがある (例: `null` / `[]` /
    non-empty list で省略 ≠ 明示的な空)
  - フィールド群が、resource を超えて意味を持つ名前付き struct としてまとまる
    (例: OAuth callback ペア)

  `BEAR\Kata\Input\<Action>Input` を `final readonly class` として定義し、
  各 constructor 引数に `#[Input]` を付け、resource 引数の型を
  `#[Input] <Dto>` にすると、BEAR.Resource の `InputParam`
  (`Ray\InputQuery\InputQueryInterface` 経由) が flat な request 配列から
  メソッド実行前にオブジェクトをマテリアライズします。Module install は不要 —
  `BEAR\Resource\Module\ResourceClientModule` で bind されます。

このコードベースの例: `src/Input/ArticleCreateInput.php`、
`ArticleUpdateInput.php`、`AuthExchangeInput.php`。それぞれ
`Article::onPost`、`Article::onPut`、`Auth::onPost` で消費されています。

#### Page リソースは scalar のままにする（暫定）

Page リソースは、7 フィールドの閾値を超えても、フォームの入力が tri-state でも
(例: `Page/Admin/Article::onPost`)、いまは引数を scalar のままにします。フォームの
受け手としては、技術的には DTO の方が合います。派生フィールド (`birthdate → age`) を
持てて、HTML フォームの形 (`""` → `null`、mixed → `list<int>` など) を吸収する、
型付きの `unsafe → safe` 境界になるからです。妨げているのはドキュメントです。ApiDoc は
phpdoc の input-param 展開 (`docs/001-input-param-expansion.md` を参照) をまだ
読まないので、Page の Input DTO はいまのドキュメントに現れません。

ApiDoc が input-param に対応したら移行します。そのとき Page リソースは
`#[Input] <Dto>` のフォーム入力に移り、いまリソースのヘルパー
(例: `Page/Admin/Article::normaliseValues`) にあるフォームの正規化は DTO の
constructor に移ります。

App 層の Input DTO (`ArticleCreateInput` など) は影響を受けません。Page が
`app://self/<resource>` を通して POST する先の、すでに検証され文書化された入口です。

#### なぜ DTO を Command interface に通さないのか

Ray.MediaQuery は `#[DbQuery]` interface で Input DTO を native にサポート
しています (`vendor/ray/media-query/src/ParamConverter.php::expandInputObjects()`
で確認可能。公式マニュアルにも記載:
https://bearsunday.github.io/manuals/1.0/ja/database_media.html#rayinputqueryとの連携)。
ここではあえて使いません。

理由 — Command を呼ぶ層は passthrough ではないからです。`ArticleWriter::create()` /
`update()` は Command 境界で DTO を scalar 引数に unpack します。`ArticleWriter` は
`syncTags()` も実行し、`bySlug` の round-trip もし、write/read の順序を入れ替える
こともあるためです。その作業を 1 回の DTO pass に隠すと、`ArticleWriter` が何をして
いるかを誤って表現してしまいます。unpack ステップ (~8 行) は、どのフィールドが
SQL に届き、どのフィールドが別の orchestration を駆動するか
(例: `tagIds` → `syncTags`、決して `article_update.sql` には bind しない)
を文書化する役割を担っています。

これは本コードベース固有の理由で Command 境界を scalar に保つ判断です。
Ray.MediaQuery の DTO サポートは、Resource-to-Command 境界が本当に passthrough
であるコードベースにとっては正しい選択肢として残ります。

`<Entity>CommandInterface` を per-resource な `Input` shape と結合させると、
§1 の Read/Write 層分離も消えてしまいます。call site での positional unpacking
は §4 の名前付き引数ルール (動詞-then-fields の明確な順序、リテラル bool なし、
途中スキップなし) と整合します。

### 例外
- 汎用の `LogicException` / `RuntimeException` は使いません。`src/` 由来で
  throw する例外は `BEAR\Kata\Exception\<DomainName>Exception` を定義します。
- Read のエラー (見つからない) は throw せず、`$this->code` 経由で 404 を返します。
- リクエスト検証失敗は `BEAR\Kata\Exception\ValidationException`
  (フレームワークの `JsonSchemaRequestException` ではない) を throw し、
  `field => list<string>` の map を保持します。
  `JsonSchemaRequestExceptionHandler` は BEAR.Resource の構造化された
  request schema error を field ごとに束ね、Page リソースが catch して
  422 form 再描画として surface します。Response schema の失敗は
  `JsonSchemaResponseException` (5xx 系) のままで、ユーザー入力エラーには
  変換しません。詳細は
  [validation-layer-design.md](../journal/validation-layer-design.md)
  を参照してください。

#### JSON Schema の `errorMessage` キー (ajv-errors 慣習)

`var/json_validate/*.json` の schema は constraint の隣に
`errorMessage` キーワードを置けます。constraint そのものは残ります —
`pattern: "^[a-z]+$"` は引き続き検証を行い、`errorMessage.pattern` は
ワイヤー上のコピーだけを所有します。

```json
"slug": {
  "type": "string",
  "pattern": "^[a-z0-9][a-z0-9-]*$",
  "errorMessage": {
    "pattern": "Slug must contain only lowercase letters, digits and hyphens."
  }
}
```

required フィールドのコピーは親側で
`errorMessage.required.<field>` に置きます。`errorMessage` は
プレーン文字列でも書けて、その場合はそのプロパティの任意の失敗に対する
fallback になります。

BEAR.Resource は validator row を `JsonSchemaError` に変換する時点で
これらの `errorMessage` template を解決します。このアプリ側の handler は
すでに描画済みの `$error->message` を使い、field ごとに group するだけです。

`errorMessage` は default validator メッセージが不自然な場合や、
管理画面の語彙に合わせる必要があるときにだけ追加してください — override
がない schema もそのまま動き、validator の default メッセージに
fall through します。

### 呼び出し側での名前付き引数
**positional がデフォルトです。** positional だと読み手が呼び出しを decode
できなくなる場合に限って named を使います。PHP 8.0 RFC は named arguments を
正確に 2 つの状況のために導入しました。私たちはその 2 つだけを採用し、それ以上
は採りません。

named を使う条件:

1. **リテラルの `true` / `false` を渡すとき。** `execute($sql, true, false)`
   は型や順序からは decode できません — signature を開かないと分かりません。
   これが RFC の旗艦事例です (Popov: "three booleans")。
   ```php
   // bad
   $query->execute($sql, true, false);
   // good
   $query->execute($sql, cache: true, strict: false);
   ```
   bool が *変数* 経由で渡される場合 (`$query->execute($sql, $useCache)`)、
   意味は変数名が運ぶので positional で構いません。

2. **途中の optional 引数をスキップするとき。** 欲しいものに到達するために
   default を埋めると、call の意図が消えてしまいます。
   ```php
   // bad
   htmlspecialchars($s, ENT_COMPAT | ENT_HTML401, 'UTF-8', false);
   // good
   htmlspecialchars($s, double_encode: false);
   ```

それ以外は positional のままで — 引数が多くても — 型と動詞の順序で call が
decode できる限り構いません:

```php
new Point($x, $y);
new Range($min, $max);
$fs->move($src, $dst);                    // direction-verb
$cache->remember($key, $ttl, $callback);
$client->request($method, $url, $options);
$command->add($slug, $title, $body, $excerpt, $status,
              $publishedAt, $authorId, $categoryId);
```

引数の数だけを理由に named を使ってはいけません。引数が多すぎて読みにくい
call は **signature の設計問題** であって call 側の問題ではありません。
設計を直してください。

呼び出し側での判断順:
1. リテラル `true`/`false` → named
2. 途中 optional をスキップ → named
3. それ以外 → positional

named がじわじわ増えてくるなら、signature が smell です:
- **Value object に集約する。** 引数の多い command は 1 つの DTO を取ります。
  「struct object」(Larry Garfield の用語) のコンストラクタは named の自然な
  居場所です。
- **`bool` parameter を捨てる。** `save()` / `forceSave()` に分けるか
  `enum SaveMode` を使います。PHPMD `BooleanArgumentFlag` も同じ理由で
  これをフラグします。
- **メソッドを分ける。** 「`true` / `false` で挙動が切り替わる」は SRP 違反
  の変装です。

スコープ: この規約は内部 interface (Read/Write 境界、Resource 層 call) を対象
とします。public ライブラリ API は範囲外です — そこではパラメータ名が BC
契約の一部になるので、代わりに `@no-named-arguments` (PHPStan / Psalm /
PHP-CS-Fixer) を検討してください。

明示的に **採用しない** ルール:
- 「3+ 引数 → named」 — `cache->remember($key, $ttl, $callback)` のような
  健全な call まで巻き込み、positional をデフォルトとする立場が崩れます。
- 「5+ 引数 → named」 — 数の閾値は設計問題を call site の syntax で隠します。
- 「同型 2+ → named」 — `Point(x, y)` や direction-verb の `move(src, dst)` まで
  巻き込んでしまいます。
- 「nullable parameter → named」 — `?string` 自体は swap バグを起こしません。
  *デフォルトをスキップする* ケースはルール 2 で既にカバーされています。
- 「`bool` parameter → named」 — 変数経由の `$force` は self-explaining です。
  問題はリテラルの `true`/`false` に固有です。

参考:
- PHP 8.0 named arguments RFC (Popov)
- PHP Internals News Ep. 59 — Popov が `true, true, false` を canonical な
  ケースとしてフレームしている
- Larry Garfield, "PHP 8.0 named arguments" — named は struct-object
  construction に *targeted* なツール
- PHPMD `BooleanArgumentFlag` — `bool` parameter は SRP smell
- PHPStan / Psalm / PHP-CS-Fixer の `@no-named-arguments` — ライブラリ境界の
  BC 用、内部スタイル用ではない

### Resource 内部のメソッド順序
1. `__construct`
2. public な `on*` ハンドラ。HTTP 動詞順 (`onGet`、`onPost`、`onPut`、`onDelete`)
3. `private` ヘルパ。すべての public メソッドの後

上から下に読むと、まず public な surface、最後に実装ディテールが来るように
します。ハンドラより上にヘルパがあると、読み手は entry point に到達する前に
内部 plumbing をスキップする必要が出てきます。

### キャッシュ — `#[Cacheable]` とリソースをまたぐ無効化

QueryRepository のキャッシュの実例は `src/Resource/App/Cache/*` にあり、
`composer demo:cache` で動かせます。このコードベースが正規形とするパターンを示します。
ほかの形は使いません。

#### 既定 — leaf はキャッシュのコードを書かない

ほかのリソースを集約しない読み取りリソースに要るのは `#[Cacheable]` だけです。
フレームワークが保存時に自分の URI タグを書き、`#[Cacheable]` が自動で登録する
`RefreshSameCommand` が、同じ URI への `PUT` / `POST` / `PATCH` / `DELETE` で
そのタグを purge します。**`Header::SURROGATE_KEY` に触らず、`UriTagInterface` を
注入せず、`DonutRepositoryInterface::invalidateTags()` を呼びません。** どれも
フレームワークがすでにしていることの重複で、同じ応答に手動と自動の Surrogate-Key を
混ぜることを禁じる `CacheDependency::depends()` の assertion を破ります。

標準例は `Cache\Author` と `Cache\Tag` です。reflection テスト
`AuthorCacheTest::testSourceContainsNoCachePrimitives` がこの不変条件を固定して
いるので、手動のキャッシュコードを戻すとテストが落ちます。

#### リソースをまたぐ依存 — 2 つの形

親の無効化が **ほかのリソースの URI** に依存するとき、形は 2 つあります。依存の集合を
宣言の時点で静的に書けるかどうかで選びます。

**形 A — `#[Embed]` だけ（自動）。** 依存する子をそのまま `#[Embed]` で合成する親には、
手動のキャッシュコードは要りません。`QueryRepository::setCacheDependency` が HAL の
描画の前に body をたどり、各 `AbstractRequest` を実体化し、Cacheable な子の
Surrogate-Key を親へ自動で合わせます。標準例は `Cache\AuthorProfile` で、
`#[Embed(rel: 'author', src: 'app://self/cache/author')]` が契約のすべてです。
reflection テスト `AuthorProfileCacheTest::testSourceHasNoManualCacheCode` が固定して
いて、子が 1 つの親に `fromAssoc()` や `Header::SURROGATE_KEY` を戻すと落ちます。

**形 B — 明示の `fromAssoc`（動的・body 由来）。** 依存の集合が **数や引数が DB から
決まる N 個の URI** のときは、`#[Embed]` で静的に書けません。親は行を読み、
`UriTagInterface::fromAssoc('<template>', $assocList)` に通した結果を
`Header::SURROGATE_KEY` に入れます。標準例は `Cache\ArticleTags` で、N 件のタグの行を
`$this->uriTag->fromAssoc('app://self/cache/tag{?id}', $items)` で写します。
`$items === []` のときはヘッダを付けません。`fromAssoc([])` は `''` を返し、Symfony の
tag-aware cache adapter は空のタグを拒みます。ちょうど 1 行という不変条件は
`ArticleTagsCacheTest::testSourceHasExactlyOneFromAssocCall` が固定しています。

依存の集合を `#[Embed]` で書けるなら必ず A を選びます。B は、依存の数や引数が
body から決まるときだけ使います。

**形 C — 明示の `#[DonutCache]`（scalar の HAL プレビュー）。** 依存の形ではなく、
`#[DonutCache]` の実例です（`Cache\ArticlePreview`）。この HAL API では scalar だけに
保ちます。donut の穴の placeholder は `DonutRequest::__toString()` による文字列の描画に
頼りますが、HAL のオブジェクト描画は、描画前の request placeholder をオブジェクトとして
直列化するからです。HAL の embed 依存を示すには `#[Embed]` + `#[Cacheable]` を使い、
ここでの明示の `#[DonutCache]` は、ETag の無い donut の view cache を示すためだけに
使います。

#### query string 違いの無効化

`#[Purge(uri: 'app://self/articles')]` が対象にするのは、意図して、正規の記事一覧の
URI だけです。`app://self/articles?categoryId=3` のような query string 違いは別の
キャッシュ項目です。

それらの絞り込みのキャッシュを要る CMS の具体的な作業が現れるまで、アプリ固有の
無効化処理を足しません。独自の purge サービスは本番のアプリでは正しいこともありますが、
再利用できる BEAR.Sunday の部品を教えません。そのため実行できる例は、`#[Purge]`、
`#[Embed]` の依存伝播、明示の `fromAssoc()`、明示の `#[DonutCache]` に限ります。

#### アンチパターン

- 自分の URI を `Header::SURROGATE_KEY` に書く。フレームワークの
  `SurrogateKeys::setSurrogateHeader` がすでに書いています。
- `onPut` / `onDelete` から `DonutRepositoryInterface::invalidateTags()` を呼ぶ。
  `#[Cacheable]` なリソースへの書き込みでは、`CommandInterceptor` +
  `RefreshSameCommand` がすでに自分の URI タグを purge しています。
- 同じ応答に `#[Embed]` と `fromAssoc()` を混ぜる。`Header::SURROGATE_KEY` を手で
  入れると、body をたどる自動の合成が止まります（`setCacheDependency` はヘッダが
  あると早期に return します）。`fromAssoc` の一覧に自分で入れない限り、embed の子の
  タグは黙って落ちます。1 リソースにつき A か B のどちらかだけにします。
- リソースをまたぐ依存が無いのに `fromAssoc()` を使う。`#[Cacheable]` だけの leaf が
  正しい形です。
- このプロジェクトで、明示の `#[DonutCache]` と HAL の `#[Embed]` を組み合わせる。
  キャッシュの意味ではなく、renderer の食い違いを教えることになります。

### `#[InputFile]` によるファイルアップロード

ファイルアップロードの標準例は `MediaUpload` です。2 つの引数の形を並べて見せるため、
`Media::onPost` は scalar のメタデータのままにします。

- `#[InputFile] FileUpload|ErrorFileUpload $file` を使います。
- サイズ・型・拡張子の検査は、attribute だけでなくリソースにも置きます。テストは
  組み立て済みの `FileUpload` を query 配列で渡せて、そのときは意図して
  `FileUploadFactory` の検証を通りません。
- 受け取ったファイルを App リソースに渡す Page は、自分の `#[InputFile]` にも同じ
  制限を書きます。factory がファイルの中身を調べるのは、ファイルが届いた場所だけです。
  App リソースは組み立て済みの `FileUpload` を受け取り、ブラウザが申告した型しか
  見ません（`Page/Admin/MediaUpload`）。
- 実行時のファイルは `CMS_UPLOAD_DIR`（既定 `var/tmp/uploads`）に書き、git で管理する
  fixture のディレクトリには書きません。
- ファイルを保存したら、`MediaCommandInterface` で Media のメタデータを作り、
  `byFilename()` で新しい行を読み直します。

### Reachability — Page は App を読む

情報をどこに置くかを決める設計上の結論です。問いは 1 つで、それを繰り返し当てます。
**この情報は App の面にあるべきか。** はい → App リソース（`app://`）。いいえ → Page。

#### 原則

Page が App リソースを読むのは、その情報が *App の文脈で操作できる* 必要があるからです。
App の面に属するドメインの情報は App リソースとして定義し、Page はそれを **参照** します。
**所有** はしません。

App リソースであるとは、その情報に HAL API、CLI（`#[Cli]`）、`#[Embed]`、`#[Link]`、
`#[Cacheable]`、JSON Schema、ALPS の *すべて* から **到達できる** ということです。Page に
置いた情報は HTML の島に閉じ込められ、これらのどの面からも見えません。

文脈の関係は **一方向** です。`Page → App` は参照でき、`App → Page` は存在しません。
そのため、1:1 に対応するときでも Page は App を読みます。重複を避けるためではなく、
情報を *App の文脈に住まわせておく* ためです。

失敗は 2 種類あり、重さが違います:

| 失敗 | 重さ | 失うもの |
|---|---|---|
| **対応する `app://` の無い** 情報を Page が組み立てる | **重い — 禁止** | 到達性の *穴*。API / CLI / Embed から見えない |
| App にすでにある情報を Page が **組み立て直す** | 軽い | DRY を損なうが、到達性は保つ |

参照する側に寄せます。重複は smell で、穴は欠陥です。

**例外は、純粋に表示のための派生物だけ** です。API の面で意味を持たないもの、つまり
`bodyHtml`、CSRF トークン、フォームの表示状態、空の一覧の文言、ログイン表示の切り替え、
not-found の guard です。これらは Page が所有してかまいません。

#### App は状態を持ち、文脈が表現を束縛する

App リソースが持つのは **状態だけ** です。表現は *外側の文脈* が外から束縛します。
App は、自分がどう描画されるかに関知しません:

- `hal-api-app` では `HalRenderer` が JSON を出します。
- `html-hal-app` では、App リソース *も* `templates/App/*` に HTML テンプレートを持ち、
  `CmsQiqRenderer` が描画します。

標準例: `src/Resource/App/Authors.php`（`app://self/authors`、`#[Cacheable]`）が著者の
一覧を body の状態として持ちます。`templates/App/Authors.php` はその HTML の表現
（`<ul>` の断片）で、`html-hal-app` でだけ使います。`src/Resource/Page/Authors.php` は
`#[Embed(rel: 'authorList', src: 'app://self/authors')]` で参照し、
`templates/Page/Authors.php` は `<?= $authorList ?>` で並べるだけです。

`CmsQiqRenderer` は、ページのテンプレートが走る *前* に、埋め込まれた子の `Request` を
文字列に解決します。Qiq の block の状態が壊れる（clone が共有する header のバグ）のを
避けるためです。

#### embed の種類を選ぶ

**表現** を誰が所有するかは、embed の種類で決まります。**normal embed → App が所有、
self embed → Page が所有。**

- **子の表現をそのまま見せる → NORMAL embed**（基本の形）。子は `{rel}` の名前空間の
  下に入るので、`{child.name}` が body・テンプレート・HAL の出力を通して、DTO のような
  意味の単位を保ちます。表示に使う HTML テンプレートは App が持ちます。上の Page の
  `Authors` が標準例です。
- **複数の子のデータを、Page が自分で並べる 1 つの統合 view に融合する → SELF embed**
  （`rel: '_self'`）。子の body を親の最上位に平らに入れ、子の表現は捨てます。

self embed には制約が 2 つあります:

1. `_self` で埋め込むリソースは `#[Cacheable]`（value cache）を **使わなければ
   なりません**。`#[CacheableResponse]` / `#[DonutCache]` は、cache hit で *view* だけを
   戻し *body* を戻さないので、body を読む `linkSelf` が壊れます。フレームワークが
   ドメイン例外で強制します。
2. self embed の平らな合成は、子が複数あると **衝突** し（`user.name` と `contact.name`
   がどちらも `name` になる）、出どころも失います。名前空間のある normal embed の方が
   安全な既定です。

#### キャッシュと表現

測って分かった細則です:

- App 層のキャッシュが持つのは **表現に依存しない状態だけ** です（`#[Cacheable]` の
  `type=value`。body を保存し、`view=null`）。
- 表現を持つキャッシュ（`type=view` / `#[CacheableResponse]`）には **文脈ごとの pool の
  分離** が要ります。キャッシュの鍵 `getUriKey` は URI だけで、描画の文脈を区別しない
  ので、pool を共有すると HTML の view が HAL の応答に混ざることがあります。
- App は、描画の失敗を自分の状態（`code`）に反映 **しません**。

### 処理は継承ではなく注入で共有する

BEAR のクラスは、親クラスのメソッドを子クラスから呼びません。アプリケーションの
クラスにも同じ原則を当てはめます。リソースが呼ぶメソッドを持つ基底クラスや trait
（`$this->show(…)`、`parent::…()`）を作りません。共有したい処理ができたら、
クラスにして注入します
（[コーディングガイド](https://bearsunday.github.io/manuals/1.0/ja/coding-guide.html)）。

- App を見せるだけの GET の Page は、`#[Embed(rel: '_self', src: 'app://self/…')]`
  で宣言します。App の body と status code は Embed が Page に写すので、ヘルパーは
  要りません。
- POST の Page は、App の結果から 303 と `Location` を自分で書きます。数行なので、
  1 か所にまとめずに各 Page に書きます。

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

App が 201 を返すときは、Page が同じ `Location` への 303 に変えます
（`examples/apps/todo/src/Resource/Page/Lists.php`）。

フレームワークが拡張点として用意した基底クラスと trait は対象外です。Ray.Di の
`AbstractModule`（`$this->bind()`）、Qiq の `HtmlHelpers`、bear/streamer の
`StreamTransferInject`、例外の `parent::__construct()`。テストも対象外です。
テストケースは基底のテストケースを継承し、`AbstractWorkflowTestCase` の
`follow()` のようなヘルパーを呼んでかまいません。

## 5. Read/Write SQL contract

- `SELECT` のカラム順は entity の `__construct` の positional 引数順と
  **必ず** 一致させます (Ray.MediaQuery の `FetchNewInstance` 経由の
  PDO::FETCH_FUNC contract)。カラムを足すときは両方のファイルを lock-step で
  更新します。
- `DbQueryInterceptor` は、すべての `#[DbQuery]` 呼び出しを return type に
  基づいて `getRow` / `getRowList` 経由でルーティングします。Write (`void`
  返却) も同じパスを通ります — `exec()` を直接呼ぶのは **やめてください**。

## 6. ファイル/データ配置

| 種類 | 場所 |
|------|------|
| Read/Write SQL | `var/db/sql/<entity>_<verb>.sql` |
| Doctrine migration | `var/db/migrations/Version<timestamp>.php` |
| Response JSON Schema | `var/json_schema/<state>.json` (フラット、サブディレクトリなし。[§3](#json-schema-ファイル名)) |
| Input JSON Schema | `var/json_validate/<entity>_<verb>.json` |
| Fake data | 表は `var/fake/<entity>.jsonl`（1 行 1 行データ）、応答の見本は `var/fake/<state>.json`（決定論的、`mt_srand(42)`） |
| ALPS profile | `alps.json` (semantics の single source of truth) |
| 生成された apidoc | `docs/api.html`、`docs/alps.html`、`docs/alps.svg`、`docs/openapi.json`、`docs/llms.txt`、`docs/terms.html`、`docs/terms.md`、`docs/audit.md`、`docs/examples/*`、`docs/schemas/*` |

## 7. テスト

- ユニットテスト (DB なし): default の suite。`vendor/bin/phpunit` で実行されます。
- 統合テスト (real DB): MySQL に対して走らせます (SQLite ではありません)。
  MySQL に到達できなければ自動 skip されます。
- mock は使いません。外部サービスは Docker を、内部依存は `tests/Fake/` 配下の
  Fake クラスを使います。

### 7.1 ハイパーメディアのワークフローテスト

`tests/Hypermedia/` のワークフローテストは、**小さなステップを `#[Depends]` で
つないで語るユーザーストーリー** です。あるステップが返した `ResourceObject` を
入力にして、次のステップが rel をたどります。**1 ストーリーにつき 1 ファイル** で、
クラス名がストーリーの題、メソッド名がステップになり、PHPUnit の testdox の出力が
上から下へユーザーストーリーとして読めます:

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

各ステップの本体は 1 行です（`return $this->follow($prev, $rel, $vars)`）。物語は、
クラス名、メソッド名、`#[Depends]` の鎖にあり、本体にはありません。
`tests/Resource/` のリソースごとの smoke テストとは目的が違います。あちらは
エンドポイントを 1 つずつ確かめ、ワークフローテストは、リソースが ALPS の言うとおりに
*つながっている* ことを確かめます。

規則:

1. **1 ストーリーにつき 1 ファイル。** ストーリーごとに、
   `Hypermedia\AbstractWorkflowTestCase` を継承する `<Actor><Verb>Test` クラスを
   作ります。actor はクラス名が持つ（`ReaderBrowsesByTag`、`EditorManagesArticle`）ので、
   ステップのメソッドでは省きます（`testReaderOpensTagList` ではなく
   `testOpensTagList`）。HAL envelope の形などの契約の固定は、ストーリーとは別の
   `*ContractTest` クラスに置きます。
2. **URI を直に書くのは 1 ストーリーに 1 つ、入口だけ。** 以降の遷移はすべて
   `ResourceInterface::href($rel, $vars, $ro)` を通します。これは元のリソースの
   `#[Link]` を読んで URI Template を展開します。rel の改名、つまり ALPS の
   Choreography の遷移の改名は、鎖を切り、ここに現れます。
3. **`#[Depends]` でつないだテストメソッド 1 つにつき 1 ステップ。** 最初のテストが入口の
   GET（または POST）をして `ResourceObject` を返し、続くテストは
   `#[Depends('previousStep')]` を宣言して、それを第 1 引数で受け取ります。メソッド名は
   三人称現在の叙述にし、testdox の報告がユーザーストーリーとして読めるようにします。
4. **Link の template に body のフィールド名を書き、vars なしでたどる。** template は、
   client が見る `_links` でも `follow($ro, 'goAuthor')` でも、元の body から展開
   されます。どのリソースも自分の主キーを `id` として出すので、`{?id}` はいつも元の
   リソース自身の id を意味します。別の entity へのリンクには外部キーの名前を書きます:
   `app://self/author?id={authorId}`。`app://self/author{?id}` と書くと、記事の id と同じ
   番号の著者を要求し、たいてい別の著者が 200 で返ります。vars を渡すのは、一覧から
   たどるリンクで、選んだ項目から id が来るときだけです:
   `follow($articles, 'goArticle', ['id' => $articles->body['items'][0]['id']])`。
5. **ステップごとの形の検証は `#[JsonSchema]` の役目で、ワークフローテストの役目では
   ない。** ワークフローテストが assert するのは、status code、rel の鎖、業務の不変条件
   （編集が次の読み取りに見える、など）です。フィールド単位の検査は重ねません。
   「遷移が成功した」の検査は `AbstractWorkflowTestCase` の `follow()` に集め、ステップの
   本体を 1 行に保ちます。
6. **正規のライフサイクルは create → read → edit → read → delete → 404。** 書き込みの
   できるリソースの最小の範囲で、`EditorManagesArticleTest` の背骨です
   （`testCreatesAnArticle` → … → `testRetiresTheArticle`）。
7. **`_embedded` と `_links` の区別は、ストーリーではなく契約テストで固定する。**
   Taxonomy の名詞（`author`、`category`、`tagList`）は `_embedded` に、Choreography の
   動詞（`goAuthor`、`doCreateArticle`）は `_links` に出ます。HAL envelope の契約は
   `HalEnvelopeContractTest` で assert するので、どちらかがずれても、物語を汚さずに独立した
   テストが 1 つ落ちます（[§3 HAL rel 命名](#hal-rel-命名--alps-layer-で分割する)）。
8. **`POST` のあとの `Location` が、次に進む手がかり。** ハイパーメディアの client は、
   作ったばかりのリソースの URL を推測できません。`onPost` は `Location: /<noun>?id=<id>` を
   返し、ワークフローテストはブラウザと同じようにそれをたどります。PUT と DELETE は HTTP
   メソッドで直に呼ぶ unsafe な遷移で、意図して `_links` の rel として出しません。

鎖の途中で `app://self/article` を直に書く、JsonSchema の形のフィールドを assert する、
ストーリー全体を 1 つのメソッドに詰める。このどれかをするテストは、名前だけの
ワークフローテストです。その検査は `tests/Resource/` の適切なテストへ移すか、schema の
attribute に任せるか、`#[Depends]` でつないだステップに分けて専用の `<Actor><Verb>Test`
ファイルに置きます。

## 8. プロセス

| What | Convention |
|------|-----------|
| Commit メッセージ | 英語。trivial でない変更は multi-paragraph も可 |
| Commit 粒度 | 論理的な phase 1 つにつき 1 commit |
| 失敗系 / 試行錯誤の commit | 履歴として残し、squash しない |
| `Co-Authored-By` 行 | 使わない (Claude のみによる貢献は必要に応じて commit メッセージ本文で言及) |
| `CLAUDE.md` をリポジトリに置く | 置く — 将来の AI セッションへのプロジェクト固有の gotcha |
| main (`1.x`) からの分岐 | 必ず feature branch を作る。`1.x` に直接 commit しない |

---

## See also

- [architecture.md](architecture.md) — BDR pattern、contexts、
  意図的に作らなかったものの一覧
- [alps.md](alps.md) — ALPS profile からコードへの流れ
- [resources.md](resources.md) — リソースごとの HAL response shape
- [../journal/decisions-to-consult.md](../journal/decisions-to-consult.md) —
  元の議論ログ。そこの「OK」結論が上に成文化されています
