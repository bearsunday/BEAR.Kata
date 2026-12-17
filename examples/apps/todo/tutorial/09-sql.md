# 09. SQL と実 DB

Fake で通っている同じ row を、SQL と実 SQLite で流す。Fake が見逃す誤りは、ここで見つかる。

手順書では[手順 9 SQL と実 DB](../../../../docs/ja/story-driven.md#step-9)にあたる。

この章のコマンドは `examples/apps/todo` で実行する。

```bash
cd examples/apps/todo
```

## この章で作るもの

| ファイル | 役割 |
|---|---|
| [`migrations.php`](../migrations.php)・[`migrations-db.php`](../migrations-db.php) | doctrine/migrations の設定と接続 |
| [`var/db/migrations/Version20260115000001.php`](../var/db/migrations/Version20260115000001.php) | `lists` と `todos` のテーブル |
| [`bin/seed.php`](../bin/seed.php) | `var/fake/*.jsonl` をテーブルへ入れる（seed、初期データ） |
| [`var/db/sql/*.sql`](../var/db/sql/) | Query インターフェイスが呼ぶ SQL（14 本） |
| [`tests/Story/PersistedModule.php`](../tests/Story/PersistedModule.php) | Fake の SQL を外し、時計と ID は固定したままにする束縛 |
| [`tests/Story/PersistedStoryTest.php`](../tests/Story/PersistedStoryTest.php) | 同じ row を実 SQLite で流すテスト |
| [`tests/Http/index.php`](../tests/Http/index.php) | API の row が叩くサーバーの入口 |
| [`tests/Story/HttpStoryTest.php`](../tests/Story/HttpStoryTest.php) | 同じ row を HTTP の API で流すテスト |

マイグレーションの本体と SQL 14 本のうち、本文に全文があるのは一部である。全文がないものは、完成版をコピーして中身を読む。

動かした DB は SQLite だけである。MySQL ではこのアプリを一度も動かしていない。`ORDER BY completed_at IS NOT NULL, due_date IS NULL` のような式は、SQLite で実行して確かめたものである。

## 1. 日時は `DateTimeInterface` で渡す

SQL を書く前に、時刻の型を決める。`ClockInterface::now()` は `DateTimeImmutable` を返す。

```php
interface ClockInterface
{
    /** @return DateTimeImmutable The current time in UTC */
    public function now(): DateTimeImmutable;
}
```

[`src/Service/ClockInterface.php`](../src/Service/ClockInterface.php)

Command も `DateTimeInterface` を受ける。

```php
/** Affects no row when the todo is already completed. */
#[DbQuery('todo_complete')]
public function complete(string $todoId, DateTimeInterface $completedAt): void;
```

[`src/Query/TodoCommandInterface.php`](../src/Query/TodoCommandInterface.php)

`now()` の RFC 3339 の文字列（`2026-01-15T09:00:00Z`）をそのまま SQL に渡すと、seed の `Y-m-d H:i:s` と 1 つの列に 2 つの形が混ざる。SQLite は日時を文字列として比べるので、同じ日なら `T` を含む形がいつも後ろに並ぶ。MySQL 8 の `DATETIME` は、strict モードでは `…Z` の形をエラーで断る。

`DateTimeInterface` で渡すと、Ray.MediaQuery の `ParamConverter` が本物の `SqlQuery` の中で `Y-m-d H:i:s` にする。読み出すときは [`TodoFactory`](../src/Factory/TodoFactory.php) が RFC 3339 に戻す。文字列にするのは保存する側だけである。骨組み（[7 章 5 節](07-skeleton.md#5-時計と-id-を-interface-にする)）の時点でこう決めておけば、あとで直す必要はない。

## 2. migration

テーブルは doctrine/migrations で作る。

```bash
composer require --dev doctrine/migrations:^3.9
```

設定は 2 つある。

```php
return [
    'table_storage' => ['table_name' => 'doctrine_migration_versions'],
    'migrations_paths' => [
        'MyVendor\\Todo\\Migrations' => __DIR__ . '/var/db/migrations',
    ],
    'all_or_nothing' => true,
    'transactional' => true,
];
```

[`migrations.php`](../migrations.php)

[`migrations-db.php`](../migrations-db.php) は、`AppModule` と同じ `TODO_DB_DSN`・`TODO_DB_USER`・`TODO_DB_PASSWORD` を読んで DBAL の接続を返す。`TODO_DB_DSN` が無ければ `var/db/todo.sqlite3` を使う。アプリと migration が別の DB を見ることはない。

`Version20260115000001` が 2 つのテーブルを作る。

```php
$todos = $schema->createTable('todos');
$todos->addColumn('id', 'string', ['length' => 36]);
$todos->addColumn('list_id', 'integer');
// ...
$todos->setPrimaryKey(['id']);
$todos->addIndex(['list_id', 'completed_at', 'due_date'], 'idx_todos_list');
$todos->addForeignKeyConstraint('lists', ['list_id'], ['id'], [], 'fk_todos_list');
```

[`Version20260115000001.php`](../var/db/migrations/Version20260115000001.php)

`todos.id` は文字列である。ToDo の ID はアプリが INSERT の前に発行する UUID で、`lastInsertId` は使わない。`lists.name` には一意制約（`uq_lists_name`）がある。「リスト名は一意」という決めごとは、[3 章](03-alps.md)の kata 選定で決めて `kata.md` に残した。リスト名の一意は、リソースの 409（[8 章](08-stories.md)の row）と、DB のこの制約の両方で守る。

`done` と `open_count` の列は無い。`done` は `completed_at` が `NULL` でないこと、`openCount` は読むたびに数えた値である。

## 3. seed

Fake と実 DB が同じデータで始まるよう、`bin/seed.php` は [5 章](05-fake-data.md)で作った `var/fake/list.jsonl`・`todo.jsonl` をそのまま入れる。

```php
$conn->insert('todos', [
    'id' => $row['todoId'],
    'list_id' => $row['listId'],
    // ...
    'completed_at' => $row['completedAt'] === null
        ? null
        : (new DateTimeImmutable($row['completedAt']))->format('Y-m-d H:i:s'),
]);
```

[`bin/seed.php`](../bin/seed.php)

row は seed（初期データ）の ID と件数に頼っている（`app://self/todos?listId=6#link=...` など）。Fake を作り直すと row が壊れるのは、このためである。

## 4. composer スクリプト

```json
"sqlite:up": [
    "rm -f var/db/todo.sqlite3",
    "TODO_DB_DSN=sqlite:var/db/todo.sqlite3 ./vendor/bin/doctrine-migrations migrate --no-interaction",
    "TODO_DB_DSN=sqlite:var/db/todo.sqlite3 php bin/seed.php"
],
"sqlite:test": [
    "rm -f var/db/test.sqlite3",
    "TODO_DB_DSN=sqlite:var/db/test.sqlite3 ./vendor/bin/doctrine-migrations migrate --no-interaction",
    "TODO_DB_DSN=sqlite:var/db/test.sqlite3 php bin/seed.php"
],
"test": [
    "@sqlite:test",
    "./vendor/bin/phpunit"
],
```

[`composer.json`](../composer.json)

- `sqlite:up` は開発用の `var/db/todo.sqlite3` を作り直す。ブラウザで触る DB である。`TODO_DB_DSN` が設定されていても、消すファイルと migrate・seed の先を同じにするため、DSN を書いておく。
- `sqlite:test` はテスト用の `var/db/test.sqlite3` を作り直す。
- `test` は `sqlite:test` のあとに phpunit を走らせる。

テスト用の DB を開発用と分けるのは、row が seed の ID と件数に依るためである。ブラウザで触った DB でテストを走らせると落ちる。`composer test` は毎回作り直す。migrate と seed は 1 秒かからない。

`var/db/*.sqlite3` は [`.gitignore`](../.gitignore) に入っている。

## 5. SQL を書く

`var/db/sql/` に、Query インターフェイスの `#[DbQuery('...')]` の id と同じ名前で 14 本置く。

| ファイル | 用途 |
|---|---|
| `list_item` `list_by_name` `list_list` | リストを 1 件・名前で 1 件・一覧で読む |
| `list_add` `list_update` `list_delete` | リストの作成・改名・削除 |
| `todo_item` `todo_list` | ToDo を 1 件・一覧で読む |
| `todo_add` `todo_update` `todo_complete` `todo_reopen` `todo_delete` `todo_clear` | ToDo の書き込み |

リストの SQL は `list_*` である。`List` は PHP の予約語でクラス名にできないので、エンティティは `TodoList`、Query は `ListQueryInterface` にした。ToDo の一覧が `todo_list` なので、リストの SQL を `todo_list_*` にすると紛れる。

一覧の並び順は SQL が決める。

```sql
SELECT id, list_id, title, note, due_date, priority, completed_at
  FROM todos
 WHERE list_id = :listId
   AND (:done IS NULL OR (completed_at IS NOT NULL) = :done)
 ORDER BY completed_at IS NOT NULL, due_date IS NULL, due_date, id
```

[`var/db/sql/todo_list.sql`](../var/db/sql/todo_list.sql)

未完了が先、期日の近い順、期日なしは後、最後に `id` である。row `User sees the todos that are not done first, nearest due date first` がこの並びを見る。

書き込みの SQL は、WHERE が最終判断をする。

```sql
UPDATE todos SET completed_at = :completedAt WHERE id = :todoId AND completed_at IS NULL
```

[`var/db/sql/todo_complete.sql`](../var/db/sql/todo_complete.sql)

読み取りのあとに状態が変わっていても、完了日時は上書きされない。リソースは先に `item()` で読み、無ければ 404 を返す。あれば `complete()` を呼び、303 で `/todo` に戻る。完了済みなら SQL は何も更新しない。

## 6. 複数文の `.sql` は最後の文にも `;` を付ける

リストを消すと ToDo も消える。`list_delete.sql` は 2 文である。

```sql
DELETE FROM todos WHERE list_id = :listId;
DELETE FROM lists WHERE id = :listId;
```

[`var/db/sql/list_delete.sql`](../var/db/sql/list_delete.sql)

Ray.MediaQuery 1.2.0 の `SqlQuery` は、ファイルに `;` が 1 つでもあると、最後の `;` より後ろを黙って捨てる。2 文目の末尾の `;` を外すと、2 文目は実行されない。文が 1 つだけで `;` が無いファイルは、そのまま実行される。

末尾の `;` を外して `PersistedStoryTest` を流した結果を示す。

```text
There was 1 failure:

1) MyVendor\Todo\Story\PersistedStoryTest::testStory with data set "User deletes a list no longer needed" (...)
lists.5.listName
Failed asserting that two strings are identical.
--- Expected
+++ Actual
@@ @@
-'Someday'
+'Moving'
```

ToDo だけが消え、リストが残る。エラーは出ない。`doDeleteList` は 303 を返し、Fake の土台で流した row は通る。実 DB で `/lists` を読み戻して、初めて分かる。

## 7. 連鎖削除は FK ではなく 2 文で書く

`ON DELETE CASCADE` を使わない理由は 2 つある。

1 つ目は、SQLite が外部キーを既定で効かせないことである。接続ごとに `PRAGMA foreign_keys = ON` を出さないと効かない。PDO の接続を開いて確かめた。

```text
PRAGMA foreign_keys           → 0
DELETE FROM lists WHERE id=1  → 実行できる。リスト 1 の ToDo 24 件が残る
PRAGMA foreign_keys = ON のあと → 1
```

`CASCADE` を付けても、`PRAGMA` を出さない接続では ToDo が消えない。`ON DELETE` を付けずに `foreign_keys = ON` にすると、リストを先に消す SQL は `FOREIGN KEY constraint failed` で失敗する。そのため、2 文の順番は ToDo、リストの順になる。

2 つ目は、2 文なら DB を選ばず、何が消えるかが SQL に見えることである。

補足として、2 文は 1 つのトランザクションに入れていない。

## 8. 同じ row を実 SQLite で流す

Fake の土台で流した row は、実 DB の誤りを見つけられない。同じ row を実 SQLite でも流す。新しい row は書かず、既存の row を別の土台に載せる。

専用の `persisted()` プロバイダは作らなかった。書いて読み戻す row だけを選ぶより、すべての row を実 DB で流すほうが、選ぶ基準が要らず、見逃しも出にくい。`followable()` と `apiOnly()` の両方を読む。

### 8-1. Fake だけを外す束縛

`test` コンテキストは、Fake の SQL と、固定した時計・ID を一緒に束縛する（[`TestModule`](../src/Module/TestModule.php)）。`test` を外すと全部外れるので、実 DB のために時計と ID だけを束縛し直す。

```php
/** The SQL of var/db/sql on the connection the test rolls back, with the clock and ids of the `test` context. */
final class PersistedModule extends AbstractModule
{
    public function __construct(
        private readonly ExtendedPdoInterface $pdo,
    ) {
        parent::__construct();
    }

    #[Override]
    protected function configure(): void
    {
        $this->bind(ExtendedPdoInterface::class)->toInstance($this->pdo);
        $this->bind(ClockInterface::class)->to(FakeClock::class);
        $this->bind(IdGeneratorInterface::class)->to(FakeIdGenerator::class)->in(Scope::SINGLETON);
    }
}
```

[`tests/Story/PersistedModule.php`](../tests/Story/PersistedModule.php)

時計と ID を固定したままなので、row の期待値（`completedAt` が `2026-01-15T09:00:00Z`、新しい ToDo の ID）は、Fake と実 DB で同じである。時計や ID の束縛を変えるときは、`TestModule` と `PersistedModule` の両方を直す。

### 8-2. `$overrideModule`

`StoryResource::create()` の 4 つ目の引数 `$overrideModule` が、このモジュールを受ける。

```php
return StoryResource::create('MyVendor\Todo', 'hal-api-app', [], new PersistedModule($this->pdo));
```

この引数は BEAR.DevTools のドキュメントに載っていない。シグネチャはソースにある（`vendor/bear/devtools/src/Story/StoryResource.php`）。

```php
public static function create(
    string $appName,
    string $context = 'app',
    array $redactedParams = [],
    AbstractModule|null $overrideModule = null,
): self
```

コンテキストは `hal-api-app` である。`test-` を付けないので、Fake の SQL は束縛されず、`MediaQuerySqlModule` が `var/db/sql` を読む。

### 8-3. トランザクションを巻き戻す

row ごとにトランザクションを始め、`tearDown` で巻き戻す。

```php
// ...
$this->pdo = new ExtendedPdo('sqlite:' . $db);
$this->pdo->beginTransaction();
```

```php
#[Override]
protected function tearDown(): void
{
    $this->pdo?->rollBack();
    $this->pdo = null;
}
```

[`tests/Story/PersistedStoryTest.php`](../tests/Story/PersistedStoryTest.php)

アプリに渡す PDO と、テストが巻き戻す PDO は同じ接続である。モジュールが `toInstance($this->pdo)` で渡す。

巻き戻しは採番も戻す。SQLite の `AUTOINCREMENT` の値は `sqlite_sequence` テーブルに入り、これも巻き戻されるためである。確かめた結果を示す。

```text
INSERT INTO lists → rollBack → INSERT INTO lists   の ID は 9, 9（seed の 8 件の次）
```

テスト後の `test.sqlite3` は、lists 8・todos 50 のままである。

### 8-4. `assertEnd` を使う

Fake の土台の row は [`ResourceStoryTest`](../tests/Story/ResourceStoryTest.php) が流す。コンテキストは `test-hal-api-app` で、Fake の SQL と固定した時計・ID が束縛される。`PersistedStoryTest` は同じ row を `hal-api-app` と実 SQLite で流す。

```php
/** @param array<string, mixed> $body */
#[DataProviderExternal(Stories::class, 'followable')]
#[DataProviderExternal(Stories::class, 'apiOnly')]
public function testStory(string $uri, int $code, string $path, array $body, mixed ...$meta): void
{
    unset($meta);
    $this->assertEnd($this->resource()->get($uri), $code, $path, $body);
}
```

`assertStory` ではなく `assertEnd` を使う。ログの木は golden と比べない。`tests/Story/golden` は Fake の実行から受け入れたもので、実 DB の実行が同じ木になることの保証は、このテストの役目ではない。row の最後の応答のコード・パス・body だけを見る。

`apiOnly()` の row も流す。HTML では辿れない row だが（[10 章](10-pages.md)）、API と DB は辿れる。

### 8-5. 連鎖削除は row にできない

リストを消すと ToDo も消える。これは row では見えない。リストを消したあとに辿れるのは一覧だけで、消えたリストの ToDo へのリンクが、どの状態にもないためである。

普通のテストを 1 つ足した。

```php
public function testDeletingAListDeletesItsTodos(): void
{
    $resource = $this->resource();
    $this->assertSame(303, $resource->delete('app://self/todos', ['listId' => 1])->code);

    $this->assertSame(404, $resource->get('app://self/todo', ['todoId' => self::TODO_OF_LIST_1])->code);
    $this->assertSame(0, (int) $this->pdo?->fetchValue('SELECT COUNT(*) FROM todos WHERE list_id = 1'));
}
```

削除は 303 を返す（[3 章](03-alps.md)の書き込みの応答の形）。そのあと ToDo が 404 になり、`todos` に `list_id = 1` が 0 件であることを見る。

## 9. Fake は `DateTime` のオブジェクトを受け取る

Fake が変換前のオブジェクトを受け取って整形する点は、[7 章 6 節](07-skeleton.md#6-fakesqlquery-と-fakepages)で書いた。ここでは、Fake が文字列を前提にしたときの失敗を見る。

[`tests/Fake/FakeSqlQuery.php`](../tests/Fake/FakeSqlQuery.php) の `todo_complete` で、`$values['completedAt']->format(self::RFC3339_UTC)` を `strtoupper($values['completedAt'])` に変えて、Fake の row を流した。

```text
There were 3 errors:

1) MyVendor\Todo\Story\ResourceStoryTest::testStory with data set "User marks a finished todo as done" (...)
BEAR\Resource\Exception\BadRequestException: Invalid parameter type
...
Caused by
TypeError: strtoupper(): Argument #1 ($string) must be of type string, DateTimeImmutable given
/.../tests/Fake/FakeSqlQuery.php:189
```

`onXxx` メソッドの実行中に起きた `\TypeError` は、引数の束縛に限らず、すべて `BadRequestException('Invalid parameter type')`（400）になる。メッセージからは原因が分からない。原因は `getPrevious()` にある。400 の `Invalid parameter type` を見たら、まず `getPrevious()` を読む。

## 10. 同じ row を HTTP の API で流す

[`tests/Story/HttpStoryTest.php`](../tests/Story/HttpStoryTest.php) は、同じ row を HTTP で流す。テストが PHP の組み込みサーバーを立て、[`tests/Http/index.php`](../tests/Http/index.php) を入口にして、リンクを HTTP で辿る。要求と応答は `tests/Http/log/http/` に `curl` の形で残る。Story Docs の「HTTP Log (API)」は、このログから作られる（[10 章](10-pages.md)）。BEAR.Skeleton の `tests/Story/HttpStoryTest.php` と同じ役のテストである。

```php
putenv('TODO_DB_DSN=sqlite:' . dirname(__DIR__, 2) . '/var/db/http.sqlite3');
exit((new Bootstrap())('hal-api-app', $GLOBALS, $_SERVER));
```

[`tests/Http/index.php`](../tests/Http/index.php)

Skeleton のものと違うのは、次の 3 点である。

- 入口のコンテキストは `hal-api-app` にする。row の `uri` は `app://self/...` である。`hal-app` の入口は `/todos` を `page://self/todos` に回すので、ページの応答にない `doDeleteList` などを探して `LinkRelException` で落ちた。
- 入口が使う DB は、row ごとに `var/db/test.sqlite3` をコピーした `var/db/http.sqlite3` である。要求ごとにサーバーのプロセスが変わるので、メモリの Fake では、書き込みが次の要求に残らない。
- body は比べず、コードとパスだけを見る。サーバーは実の時計と UUID で動く。body を比べると、完了日時を見る「User marks a finished todo as done」が、Fake の時計の値と合わずに落ちた。body は Fake の土台と実 DB の row が見る。

## 確かめる

```bash
composer test
```

```text
Seeded 8 lists and 50 todos.
PHPUnit 11.5.58 by Sebastian Bergmann and contributors.

................................................................. 65 / 78 ( 83%)
.............                                                     78 / 78 (100%)

OK (78 tests, 310 assertions)
```

78 件の内訳は、Fake の土台の row 17、実 DB の row 17、連鎖削除 1、HTTP の API の row 17、HTML の row 16、応答の見本のスキーマ検査 5、断られた画面 5 である。HTML の row 16 件と断られた画面の 5 件は、[10 章](10-pages.md)で足すテストである。

開発用の DB も作れる。

```bash
composer sqlite:up
```

```text
[notice] Migrating up to MyVendor\Todo\Migrations\Version20260115000001
[notice] finished in 12.3ms, used 8M memory, 1 migrations executed, 5 sql queries

 [OK] Successfully migrated to version:
      MyVendor\Todo\Migrations\Version20260115000001

Seeded 8 lists and 50 todos.
```

SQL を壊して、Fake と実 DB の差を見る。`todo_list.sql` の `ORDER BY` を `due_date, id` だけにすると、`PersistedStoryTest` の 3 row（並び順、一覧から完了、削除）が落ち、Fake の土台の 17 row は通ったままである。戻すと全部通る。

## つまずきやすい所

- **`phpunit` を直接呼ぶ。** `var/db/test.sqlite3` が無いと `No var/db/test.sqlite3. Run composer sqlite:test.` で失敗する。`composer test` を使うか、先に `composer sqlite:test` を走らせる。
- **ブラウザで触った DB でテストする。** テストは `test.sqlite3` を使い、`todo.sqlite3` には触らない。
- **複数文の SQL の末尾に `;` が無い。** 最後の文が黙って落ちる。Fake の土台で流した row は通る。
- **SQLite の外部キーを当てにする。** 接続ごとに `PRAGMA foreign_keys = ON` が要る。
- **Fake の土台で流した row だけで「通った」とする。** 並び順・連鎖削除・`openCount` の数え方は、Fake と SQL が別々に持つ。実 DB の row で突き合わせる。
- **MySQL で動くと思い込む。** このアプリで動かしたのは SQLite だけである。

## 次の章へ

次の章に渡すものは、次の 4 つである。

- 実 DB で通る SQL と、seed を入れた `var/db/test.sqlite3`（`composer sqlite:test`）
- API の HTTP ログ（`tests/Http/log/http/`）。Story Docs が読む
- 時計と ID を固定した `PersistedModule`。HTML の row は時計と ID を固定せず、`SystemClock` と UUID のまま流す（10 章）
- `followable()` と `apiOnly()` の 2 つのプロバイダ。HTML の row は `followable()` だけを読む

次の章 [10. ページ](10-pages.md) で、ここまでの app リソースに HTML のページを被せる。
