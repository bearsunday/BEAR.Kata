# 07. 骨組み

composer プロジェクトと、Fake で動くモジュールを用意して、最初の row を red にする。

手順書では[手順 7 骨組みを作る](../../../../docs/ja/story-driven.md#step-7)にあたる。

新しいアプリは、手順書のとおり BEAR.Skeleton 1.20 からプロジェクトを作る。todo は Skeleton 1.20 より前に手で組んだので、1 節の `composer.json` と `phpunit.xml.dist`・`phpcs.xml` は Skeleton と違う。2 節の `Module\App`・`Bootstrap`・`Injector` は Skeleton と同じである。

## この章で作るもの

| ファイル | 内容 |
|---|---|
| [`composer.json`](../composer.json)、[`.gitignore`](../.gitignore)、[`phpunit.xml.dist`](../phpunit.xml.dist)、[`phpcs.xml`](../phpcs.xml) | プロジェクトの設定 |
| [`src/Bootstrap.php`](../src/Bootstrap.php)、[`src/Injector.php`](../src/Injector.php)、[`src/Module/App.php`](../src/Module/App.php) | アプリの入口 |
| [`src/Module/AppModule.php`](../src/Module/AppModule.php)、[`src/Module/FakeModule.php`](../src/Module/FakeModule.php) | 本番と `fake` の束縛 |
| [`src/Query/`](../src/Query) の 4 interface | 読み書きの契約 |
| [`src/Entity/`](../src/Entity)、[`src/Factory/TodoFactory.php`](../src/Factory/TodoFactory.php) | 値の型と、行から作る工場 |
| [`src/Service/`](../src/Service) | ID の interface と本物 |
| [`tests/Fake/`](../tests/Fake) | `FakeSqlQuery`、`FakePages`、`FakeIdGenerator` |
| [`tests/Story/ResourceStoryTest.php`](../tests/Story/ResourceStoryTest.php)、[`tests/Story/Stories.php`](../tests/Story/Stories.php) | row を流す土台 |
| [`tests/Schema/FakeSampleSchemaTest.php`](../tests/Schema/FakeSampleSchemaTest.php) | 5 章の応答の見本が、6 章のスキーマに通ることを確かめるテスト |

本文に全文がないファイルは、完成版をコピーして中身を読む。`src/Entity/`、`src/Query/` の 4 interface、`tests/Fake/FakeSqlQuery.php`、`tests/Fake/FakePages.php`、`tests/Story/Stories.php` がそうである。本文には、要点と抜粋だけがある。

kata は [`fake-sql-query`](../../../../kata/fake-sql-query.md)、[`db-entity-factory`](../../../../kata/db-entity-factory.md)、[`db-read-list-pager`](../../../../kata/db-read-list-pager.md) を使う。

この章にはリソースが無い。骨組みの完了条件は「最初の row が red になる」ことである。理由は 7 節に書く。

## 1. composer プロジェクト

パッケージ名は `my-vendor/todo`、名前空間は `MyVendor\Todo` にする。[`composer.json`](../composer.json) の要点を示す。

```json
"require": {
    "php": "^8.5",
    "bear/package": "^1.25",
    "bear/qiq-module": "^2.0",
    "bear/resource": "^1.37",
    "bear/sunday": "^1.6",
    "koriym/http-constants": "^1.2",
    "ray/aura-sql-module": "^1.17",
    "ray/di": "^2.19",
    "ray/input-query": "^1.0",
    "ray/media-query": "^1.2"
},
"require-dev": {
    "bear/coding-standard": "^0.2",
    "bear/devtools": "^1.9",
    "doctrine/migrations": "^3.9",
    "phpunit/phpunit": "^11.5"
},
"autoload": {
    "psr-4": {
        "MyVendor\\Todo\\": "src/"
    }
},
"autoload-dev": {
    "psr-4": {
        "MyVendor\\Todo\\": "tests/"
    }
},
```

- PHP は `^8.5` にした。それより低い版では確かめていない。`php` と `composer` が 8.5 以上を指していることを先に確かめる。
- `bear/qiq-module` と `doctrine/migrations` は、使う章（10 章、9 章）で足してよい。完成したアプリの `composer.json` には、すでに入っている。
- `bear/devtools` は `require-dev` に置く。story のテスト基盤（`AbstractStoryTest`、`StoryResource`）はここにある。
- 同じ名前空間 `MyVendor\Todo\` を `src/` と `tests/` の両方に割り当てる。`tests/Fake/FakeIdGenerator.php` の名前空間は `MyVendor\Todo\Fake` になる。本番の `composer install --no-dev` は `tests/` を読まないので、Fake は本番に入らない。

```bash
cd examples/apps/todo
composer install
```

`composer.lock` は `.gitignore` に入れてあり、コミットしない。`composer install` は範囲の中で最新を解決するので、版は下と違うことがある。このアプリを作った時点で入った版は次のとおり（`composer show` の抜粋）。

```text
bear/devtools                                  1.9.0
bear/package                                   1.27.0
bear/resource                                  1.37.0
phpunit/phpunit                                11.5.58
ray/di                                         2.25.0
ray/media-query                                1.2.0
```

`ray/media-query` は `^1.2` で 1.2.0 以上にする。この版が 6 節の `FakePages` に影響する。

## 2. 入口: `Module\App`、`Bootstrap`、`Injector`

アプリの入口は 3 ファイルである。

- [`src/Module/App.php`](../src/Module/App.php): `AppInterface` の実装。`router`・`resource`・`responder` などを持つ。
- [`src/Bootstrap.php`](../src/Bootstrap.php): コンテキストを受けて、リクエストを 1 つ処理する。
- [`src/Injector.php`](../src/Injector.php): `BEAR\Package\Injector` に名前空間・コンテキスト・アプリのディレクトリを渡す。

`Injector` の中心は 1 行である。

```php
return PackageInjector::getInstance(__NAMESPACE__, $context, dirname(__DIR__));
```

[`Module\App`](../src/Module/App.php) は、コンストラクタで 5 つの部品を受けるだけのクラスである。

```php
final class App implements AppInterface
{
    public function __construct(
        public readonly HttpCacheInterface $httpCache,
        public readonly RouterInterface $router,
        public readonly TransferInterface $responder,
        public readonly ResourceInterface $resource,
        public readonly ThrowableHandlerInterface $throwableHandler,
    ) {
    }
}
```

[`Bootstrap`](../src/Bootstrap.php) の `__invoke()` は、ルーターで一致を取り、リソースを呼び、結果を転送する。例外は `throwableHandler` が処理する。

```php
$app = Injector::getInstance($context)->getInstance(AppInterface::class);
assert($app instanceof App);
if ($app->httpCache->isNotModified($server)) {
    $app->httpCache->transfer();

    return 0;
}

$request = new NullMatch();
try {
    $request = $app->router->match($globals, $server);
    $response = $app->resource->{$request->method}->uri($request->path)($request->query);
    assert($response instanceof ResourceObject);
    $response->transfer($app->responder, $server);

    return 0;
} catch (Throwable $e) {
    $app->throwableHandler->handle($e, $request)->transfer();

    return 1;
}
```

`Bootstrap` と `Injector` は、このアプリのファイルをそのまま写せばよい。story のテストは `Bootstrap` を通らないので、写し間違いは story の結果に出ない。`StoryResource::create()` が、名前空間とコンテキストからモジュールを組む。それでも `Module\App` は要る。無いとどうなるかを、`App.php` を外したコピーで確かめた。

```bash
php -d zend.assertions=1 vendor/bin/phpunit tests/Story/ResourceStoryTest.php
```

```text
assert(class_exists($appClass))

.../vendor/bear/package/src/Module/AppMetaModule.php:53
```

`zend.assertions` が 1 の環境（開発の既定）では、`AppMetaModule` の `assert()` が `AssertionError` で止まる。assert を切る環境（`-1`、本番の既定）では、この検査が無く、あとで別の例外になる。

```text
Ray\Di\Exception\NotFound: MyVendor\Todo\Module\App
```

どちらの環境でも、`<名前空間>\Module\App` が無いとテストは始まらない。

### `phpunit.xml.dist` と `phpcs.xml`

[`phpunit.xml.dist`](../phpunit.xml.dist) は、`vendor/autoload.php` を bootstrap にして、`tests/Story` を testsuite `story` にする。

```xml
<phpunit xmlns:xsi="..." xsi:noNamespaceSchemaLocation="..." bootstrap="vendor/autoload.php" cacheDirectory=".phpunit.cache">
  <testsuites>
    <testsuite name="story">
      <directory>tests/Story</directory>
    </testsuite>
  </testsuites>
  <source>
    <include>
      <directory suffix=".php">src</directory>
    </include>
  </source>
</phpunit>
```

[`phpcs.xml`](../phpcs.xml) は、PSR-12 と BEAR.Sunday Coding Standard（Doctrine Coding Standard に BEAR.Sunday の規則を足したもの）を `src` と `tests` に適用する。このアプリのファイルをそのまま写す。

## 3. コンテキストと、`AppModule`・`FakeModule`

コンテキスト `fake-hal-api-app` は、`-` で分けた `fake`・`hal`・`api`・`app` の 4 つを、右から順に重ねたものである。それぞれ、`MyVendor\Todo\Module\<Name>Module` を探し、無ければ `BEAR\Package\Context\<Name>Module` を使う。

| 部品 | 場所 | 役割 |
|---|---|---|
| `AppModule` | `src/Module/AppModule.php`（このアプリ） | DB、MediaQuery、JSON Schema、現在時刻のタイムゾーン、ID |
| `ApiModule`、`HalModule` | `BEAR\Package\Context\` | API の形、HAL の出力 |
| `FakeModule` | `src/Module/FakeModule.php`（このアプリ） | Fake への差し替え |

`fake` は、束縛の中身で付けた名前である。row を流すときのほか、10 章で DB なしに画面を開くとき（`composer serve:fake`）にも使う。

[`AppModule`](../src/Module/AppModule.php) は、本番の束縛を持つ。

```php
$this->install(new PackageModule());
$dsn = (string) (getenv('TODO_DB_DSN') ?: 'sqlite:' . $appDir . '/var/db/todo.sqlite3');
$this->install(new AuraSqlModule($dsn, (string) getenv('TODO_DB_USER'), (string) getenv('TODO_DB_PASSWORD')));
$this->install(new MediaQuerySqlModule($appDir . '/src/Query', $appDir . '/var/db/sql'));
$this->install(new JsonSchemaModule($appDir . '/var/json_schema', $appDir . '/var/json_validate'));
$this->bind(TodoFactory::class)->in(Scope::SINGLETON);
$this->bind(DateTimeZone::class)->toInstance(new DateTimeZone('UTC'));
$this->bind(IdGeneratorInterface::class)->to(UuidGenerator::class);
```

`JsonSchemaModule` の 2 つのディレクトリが、6 章の `var/json_schema` と `var/json_validate` である。`MediaQuerySqlModule` の `src/Query` から interface を拾い、`var/db/sql` の SQL につなぐ。

[`FakeModule`](../src/Module/FakeModule.php) は、3 つを差し替える。

```php
$this->bind(SqlQueryInterface::class)->to(FakeSqlQuery::class)->in(Scope::SINGLETON);
$this->bind(DateTimeInterface::class)->toInstance(new DateTimeImmutable('2026-01-15T09:00:00Z'));
$this->bind(IdGeneratorInterface::class)->to(FakeIdGenerator::class)->in(Scope::SINGLETON);
```

`SqlQueryInterface` を差し替えるので、`DbQuery` の付いた interface は、SQL ファイルを読まずに `FakeSqlQuery` が答える。SQL ファイルは、この時点では存在しなくてよい。

`AppModule` と `FakeModule` は、それぞれ [`AppModule.php`](../src/Module/AppModule.php)・[`FakeModule.php`](../src/Module/FakeModule.php) に束縛の全体がある。上の抜粋のほかに足す束縛は無い。

## 4. Query・Command の interface、Entity、`TodoFactory`

読みと書きは、interface で契約する。実装は書かない（9 章の SQL が実装になる）。

| interface | 役割 |
|---|---|
| `ListQueryInterface` | リストの取得（`item`、`byName`、`list`） |
| `ListCommandInterface` | リストの追加・改名・削除 |
| `TodoQueryInterface` | ToDo の取得と、ページ付きの一覧 |
| `TodoCommandInterface` | ToDo の追加・更新・完了・再開・削除・完了分の一掃 |

4 つの全体は [`src/Query/`](../src/Query) にある。各メソッドは `#[DbQuery('<SQL の id>')]` を 1 つ持つ。例は [`ListQueryInterface`](../src/Query/ListQueryInterface.php) の `item()` である。

```php
#[DbQuery('list_item')]
public function item(int $listId): TodoList|null;
```

[`Todo`](../src/Entity/Todo.php) は、ALPS の descriptor と同じ名前の `readonly` プロパティを持つ値クラスである。

[`TodoQueryInterface`](../src/Query/TodoQueryInterface.php) の一覧は、`PagesInterface` を返す。

```php
#[DbQuery('todo_list')]
#[Pager(perPage: 'perPage')]
public function list(int $listId, int|null $done = null, int $perPage = 20): PagesInterface;
```

`#[DbQuery('todo_item', factory: TodoFactory::class)]` は、行を [`TodoFactory`](../src/Factory/TodoFactory.php) に渡して `Todo` にする。DB の `completed_at`（`2026-01-15 09:00:00`）を、RFC 3339（`2026-01-15T09:00:00Z`）に直すのもこの工場である。

`Todo`、`TodoList`、`TodoPriority` のプロパティ名は、ALPS の descriptor の id と同じにした。body のキーと `#[Link]` の URI テンプレートが、1 つの語彙で済む。

## 5. 現在時刻と ID を固定できるようにする

story の golden は、リクエストの params に ID を含む。body で `completedAt` を検査したい row もある。現在時刻と ID が実行ごとに変わると、どちらも比べられない。

現在時刻は、PHP 標準の `DateTimeInterface` を constructor に注入して得る。時計の interface は作らない。

```php
public function __construct(
    // ...
    private readonly DateTimeInterface $now,
) {
}
```

[`src/Resource/App/TodoComplete.php`](../src/Resource/App/TodoComplete.php)

`DateTimeInterface` は Ray.MediaQuery が `DateTimeImmutable` に束縛していて、注入のたびに現在時刻のオブジェクトを作る。タイムゾーンは、`AppModule` の `DateTimeZone` の束縛で UTC にする。時刻はオブジェクトを作ったときに決まるので、singleton のクラスには注入しない。

テストでは、固定した時刻を束縛する。

```php
$this->bind(DateTimeInterface::class)->toInstance(new DateTimeImmutable('2026-01-15T09:00:00Z'));
```

保存するときの文字列への直し方は、[9 章 1 節](09-sql.md#1-日時は-datetimeinterface-で渡す)で決める。

ID は [`IdGeneratorInterface`](../src/Service/IdGeneratorInterface.php) を足して得る。`next(): string` だけを持つ。[`UuidGenerator`](../src/Service/UuidGenerator.php) は UUID v4 を返す。テスト用の [`FakeIdGenerator`](../tests/Fake/FakeIdGenerator.php) は連番の UUID を返すので、row が、いま作った ToDo の ID を名指しできる。

```php
return sprintf('00000000-0000-4000-8000-%012d', ++$this->count);
```

## 6. `FakeSqlQuery` と `FakePages`

[`FakeSqlQuery`](../tests/Fake/FakeSqlQuery.php) と `FakePages` は、kata [`fake-sql-query`](../../../../kata/fake-sql-query.md) の形を写し、表と SQL の id をこのアプリのものに替えた。全体はリンク先にある。`FakeSqlQuery` は、`var/fake/list.jsonl` と `todo.jsonl` をメモリ上の表として読み、SQL の id ごとに答える。

```php
return match ($sqlId) {
    'list_item' => $this->findList('listId', $values['listId']),
    'list_by_name' => $this->findList('listName', $values['listName']),
    'todo_item' => $this->findTodo($values['todoId']),
    default => throw new LogicException("FakeSqlQuery: unknown row sqlId '{$sqlId}'"),
};
```

書き込みの SQL の id は、`mutate()` が表を書き換え、影響行数を返す。

どこまで本物の SQL に似せるかを決めておく。9 章の SQL と、同じ規則を 2 か所に持つことになるからである。このアプリでは、golden と body の検査に出るものだけを似せた。

| 似せたもの | 理由 |
|---|---|
| 並び順（未完了が先、期日の早い順、期日なしが最後） | 一覧の row が順序を見る |
| 件数とページ分け | ページ送りの row |
| リスト削除での ToDo の連鎖削除 | 削除のあとに ToDo を読む row |
| 影響行数（完了済みの完了は 0 行） | 2 度目の完了を 200 にする判断 |
| `openCount` は読むたびに数える | データに焼き込むと、書き込みのあとで嘘になる |

`todo_complete` の Fake は、受け取った日時を自分で整形する。

```php
static fn (array $t): array => ['completedAt' => $values['completedAt']->format(self::RFC3339_UTC)] + $t,
```

`SqlQueryInterface` を差し替える Fake には、本物の `SqlQuery` が変換する前の `DateTimeInterface` のオブジェクトが届く（変換は [9 章 1 節](09-sql.md#1-日時は-datetimeinterface-で渡す)）。だから Fake が自分で整形する。

### `FakePages` は `getNbPages()` を持つ

一覧の `PagesInterface` は、[`FakePages`](../tests/Fake/FakePages.php) が実装する。ray/media-query 1.2.0 で、`PagesInterface` に `getNbPages()` が増えた。

```php
#[Override]
public function getNbPages(): int
{
    return max(1, (int) ceil(count($this->items) / max(1, $this->perPage)));
}
```

これを持たない `FakePages` を 1.2.0 で読むと、致命的エラーになる。`getNbPages()` を消したコピーで確かめた。

```text
PHP Fatal error:  Class MyVendor\Todo\Fake\FakePages contains 1 abstract method and must therefore be declared abstract or implement the remaining method (Ray\MediaQuery\PagesInterface::getNbPages)
```

kata の `FakePages` を写すときは、`getNbPages()` があるかを確かめる。

同じ row を実 SQLite で流すときの現在時刻と ID の束縛（`PersistedModule`）は、[9 章 8-1](09-sql.md#8-1-fake-だけを外す束縛)で書く。

## 7. `.gitignore` と最初の row

[`.gitignore`](../.gitignore) に `/var/build/` を入れる。

```text
/var/build/
```

`Injector`（`BEAR\Package\Injector`）は、DI のコンパイル結果を `var/build/<context>/di` に出す。`Bootstrap` や `public/index.php` からアプリを起こしたときに出来る。

```bash
php -r 'require "vendor/autoload.php"; MyVendor\Todo\Injector::getInstance("fake-hal-api-app")->getInstance(BEAR\Sunday\Extension\Application\AppInterface::class);'
ls var/build
```

```text
fake-hal-api-app
```

`StoryResource::create()` は、プロセスごとの一時ディレクトリを使うので、story のテストだけでは `var/build` は出来ない。10 章で HTML の story を足すと、`html-app` も並ぶ。`.gitignore` には `var/tmp` も入れてあるが、`var/build` は別のディレクトリなので、別に書く。

### 完了条件は「最初の row が red」

[`tests/Story/ResourceStoryTest.php`](../tests/Story/ResourceStoryTest.php) は、`Stories` の provider を読んで row を流す。

```php
#[Override]
protected function newResource(): ResourceInterface
{
    return StoryResource::create('MyVendor\Todo', 'fake-hal-api-app');
}

/** @param array<string, mixed> $body */
#[DataProviderExternal(Stories::class, 'followable')]
#[DataProviderExternal(Stories::class, 'apiOnly')]
public function testStory(string $uri, int $code, string $path, array $body, mixed ...$meta): void
{
    $this->assertStory($uri, $code, $path, $body);
}
```

row が 0 件だと、PHPUnit は緑にならずに失敗する。

```bash
php vendor/bin/phpunit tests/Story/ResourceStoryTest.php
```

```text
1) MyVendor\Todo\Story\ResourceStoryTest::testStory
The data provider specified for MyVendor\Todo\Story\ResourceStoryTest::testStory is invalid
Empty data set provided by data provider
```

この失敗は、骨組みが動いている証拠にならない。そこで、`Stories::followable()` に最初の row を 1 つ書く。8 章で最初に緑にする row である。

```php
'User splits todos into lists' => [
    'uri' => 'app://self/lists#link=self:doCreateList?' . http_build_query(['listName' => 'Study']) . ',self:goListIndex',
    'code' => 200,
    'path' => '/lists',
    'body' => ['lists.8.listName' => 'Study', 'lists.8.openCount' => 0],
],
```

`Stories` クラスの骨組みは次のとおり。`followable()` が最初の row を返し、`apiOnly()` は空の配列を返す。テストは両方の provider を読むので、`apiOnly()` が無いと実行できない。

```php
namespace MyVendor\Todo\Story;

final class Stories
{
    public static function followable(): array
    {
        return [
            // 上の row
        ];
    }

    public static function apiOnly(): array
    {
        return [];
    }
}
```

実際の [`Stories.php`](../tests/Story/Stories.php) の row には、`description` と `flow` の key もある。8 章で足す。上の抜粋は、最初の row に要る key だけを示している。

URI の `listName` を `http_build_query()` で組むのは、非 ASCII の値を `#link=` の query に直接書くと `UriException` になるためである。
リソースはまだ無い（`src/Resource/App/` を空にして実行した）。完成版の `Stories.php` を使うと、data set の末尾に `description` と `flow` も出る。見るのは `ResourceNotFoundException: app://self/lists` の行だけでよい。

```bash
php vendor/bin/phpunit tests/Story/ResourceStoryTest.php
```

```text
1) MyVendor\Todo\Story\ResourceStoryTest::testStory with data set "User splits todos into lists" ('app://self/lists#link=self:do...tIndex', 200, '/lists', ['Study', 0])
BEAR\Resource\Exception\ResourceNotFoundException: app://self/lists
```

data set の名前に `description` と `flow` が出ないのは、上の骨組みの row にそれらが無いためである。

red の理由が `ResourceNotFoundException: app://self/lists` である。モジュール、インジェクタ、Fake の束縛が読み込まれ、row がリソースを探しに行くところまで進んだ。骨組みはここで終わる。8 章が、この red を green にする。

## 確かめる

row を 1 つ書いた状態で、red の理由を確かめる。

```bash
cd examples/apps/todo
php vendor/bin/phpunit tests/Story/ResourceStoryTest.php
```

期待する出力の要点は、`ResourceNotFoundException: app://self/lists` である。次の失敗は、骨組みの不備を示す。

| 出力 | 原因 |
|---|---|
| `Empty data set provided by data provider` | row を書いていない |
| `assert(class_exists($appClass))` または `Ray\Di\Exception\NotFound: ...\Module\App` | `Module\App` が無い |
| `Class ...FakePages contains 1 abstract method` | `getNbPages()` が無い |

5 章の応答の見本（`var/fake/<名>.json`）が、6 章のスキーマ（`var/json_schema/<名>.json`）に通ることを確かめる。`tests/Schema/FakeSampleSchemaTest.php` は完成版をコピーする。

```bash
php vendor/bin/phpunit tests/Schema
```

```text
OK (5 tests, 10 assertions)
```

コーディング規約は phpcs で確かめる。`phpcs.xml` を置いたうえで実行する。完成したアプリでは終了コード 0 になる。

```bash
./vendor/bin/phpcs
```

```text
............................................... 47 / 47 (100%)

Time: 216ms; Memory: 14MB
```

検査するファイル数（47）と時間は環境や段階で変わる。違反が無ければ、`.` の進捗と `Time:` だけが出て終了コードは 0 になる。違反があると、ファイルと行番号つきの一覧が出る。

## つまずきやすい所

- **row が 0 件で「テストが通る」と期待する。** PHPUnit は空の data provider を失敗にする。最初の row が red になることを、骨組みの完了にする。
- **`Module\App` を作り忘れる。** `zend.assertions=1` なら `AssertionError`、そうでなければ `Ray\Di\Exception\NotFound` になる。
- **kata の `FakePages` を写して、ray/media-query 1.2.0 で動かす。** `getNbPages()` が無く、致命的エラーになる。
- **`/var/build/` を `.gitignore` に入れ忘れる。** DI の結果がリポジトリに出る。
- **日時を文字列で渡す。** 実 DB で、列に 2 つの形が混ざる。`DateTimeInterface` で渡す。
- **実 DB の story で、現在時刻と ID を束縛し直し忘れる。** `hal-api-app` に `FakeModule` は無いので、実際の時刻と `UuidGenerator` が使われ、row の期待値が実行ごとに変わる。[9 章 8-1](09-sql.md#8-1-fake-だけを外す束縛)の `PersistedModule` に、現在時刻と ID の束縛を足す。

## 次の章へ

次の章へ渡すもの。

- `fake-hal-api-app` で動くインジェクタ。`SqlQueryInterface` は `FakeSqlQuery`、現在時刻は `2026-01-15T09:00:00Z`、ID は連番。
- red になっている最初の row。
- `Query`・`Command` の interface と `Entity`。リソースはこれを注入して使う。

[08. フローごとの row](08-stories.md)へ進む。
