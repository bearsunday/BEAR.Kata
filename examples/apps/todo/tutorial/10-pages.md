# 10. ページ

app リソースに HTML のページを被せ、同じ row を HTML でも流す。ここで ToDo アプリは、ブラウザで使える形になる。

手順書では[手順 10 ページを作り、HTML でも流す](../../../../docs/ja/story-driven.md#step-10)にあたる。

この章のコマンドは `examples/apps/todo` で実行する。

```bash
cd examples/apps/todo
```

この章の `curl` は、別の端末で `composer serve`（`127.0.0.1:8080`）を動かしておく。開発用の DB は `composer sqlite:up` で作る（[9 章](09-sql.md)）。

## この章で作るもの

| ファイル | 役割 |
|---|---|
| [`src/Module/HtmlModule.php`](../src/Module/HtmlModule.php) | Qiq のテンプレートの場所と、例外を描くエラーページ |
| [`src/Resource/Page/`](../src/Resource/Page/) | Page リソース 9 本 |
| [`templates/`](../templates/) | `layout/Default.php`、`partial/Message.php`、`Error.php`、`Page/*.php` |
| [`public/index.php`](../public/index.php)・[`public/css/`](../public/css/) | 入口と CSS |
| [`composer.json`](../composer.json) の `serve:fake` | DB なしで、Fake データのまま画面を開く |
| [`composer.json`](../composer.json) の `story:docs` | 画面を撮り、Story Docs を作る |
| [`tests/Http/html-index.php`](../tests/Http/html-index.php) | HTML の row が叩くサーバーの入口 |
| [`tests/Story/HtmlStoryTest.php`](../tests/Story/HtmlStoryTest.php) | 同じ row を HTML で流すテスト |
| [`tests/Http/ErrorPageTest.php`](../tests/Http/ErrorPageTest.php) | 断られた画面に、決まりの文と一覧へのリンクが出ることを確かめるテスト |
| [`README.md`](../README.md) | アプリの入口。何のアプリか、セットアップと実行、ドキュメントの在りか |

Page リソースとテンプレートは、本文に抜粋がある。全文は完成版をコピーして読む。

## 1. 依存を足す

```bash
composer require bear/qiq-module:^2.0
```

`qiq/qiq` 3.0.1 が入る。モジュールは、テンプレートのディレクトリを渡して install するだけである。ディレクトリは `AbstractAppModule` の `$this->appMeta->appDir` から作る。`__DIR__` から作ると、`app.phar` に固めたアプリに組み立てた機械のパスが残る。`QiqErrorModule` は、例外で止まった要求を HTML のエラーページで描く（5 節）。

```php
final class HtmlModule extends AbstractAppModule
{
    #[Override]
    protected function configure(): void
    {
        $this->install(new QiqModule($this->appMeta->appDir . '/templates'));
        $this->install(new QiqErrorModule());
    }
}
```

[`src/Module/HtmlModule.php`](../src/Module/HtmlModule.php)

`html-app` コンテキストは、`HtmlModule` を足したアプリである。`hal-api-app` が JSON を返すのに対し、`html-app` はテンプレートを描く。

## 2. ページのパスは app と同じにする

ページのパスは、app リソースのパスと同じにする。

| app | ページ |
|---|---|
| `app://self/lists` | `/lists` |
| `app://self/todos` | `/todos` |
| `app://self/todo` | `/todo` |
| `app://self/todo-complete` | `/todo-complete` |

row の `uri` は `app://self/...` だが、HTML の row では `HttpResource` がそのパスを HTTP で叩く。パスが違うと、row が HTML で成り立たない。

row の `path` は、最後の応答のパスである。書き込みが失敗する row では、書き込みのパスが見える。専用のパスを持つ書き込み（[3 章](03-alps.md)）にしたのは、このためである。

## 3. Page は app リソースを呼ぶ

Page は Query ではなく、app リソースを呼ぶ。body の出どころが app リソース 1 つになるので、JsonSchema の検査もそこで効く。ページは app の応答を写すだけなので、row が app とページで同じ結果になる。

一覧のページは GET と POST を持つ。

```php
class Lists extends ResourceObject
{
    public function __construct(
        private readonly ResourceInterface $resource,
    ) {
    }

    #[Embed(rel: '_self', src: 'app://self/lists')]
    public function onGet(): static
    {
        return $this;
    }

    public function onPost(string $listName): static
    {
        $app = $this->resource->post('app://self/lists', ['listName' => $listName]);
        if ($app->code === Code::CREATED) {
            $this->code = Code::SEE_OTHER;
            $this->headers[ResponseHeader::LOCATION] = $app->headers[ResponseHeader::LOCATION];

            return $this;
        }

        $this->code = $app->code;
        $this->body = $app->body;

        return $this;
    }
}
```

[`src/Resource/Page/Lists.php`](../src/Resource/Page/Lists.php)

GET は `#[Embed(rel: '_self')]` で app リソースを埋め込む。`_self` の埋め込みは、`onGet` が動く前に、app の body とコードをページに写す。

POST は `ResourceInterface` 越しに app を呼び、その応答をページに写す。app が 201 で答えたら、ページは app と同じ `Location` を付けて 303 を返す。これが PRG（Post/Redirect/Get）である。それ以外は、コードと body をそのまま持つ。

ページは親クラスの補助メソッドを持たない。どのページも `ResourceObject` を直接継承し、応答の写し方は各ページに書く（[コーディング規約](../../../../docs/ja/conventions.md#処理は継承ではなく注入で共有する)）。

`Todos`（GET と POST）と `Todo`（GET と、更新の POST）も同じ形である。`Todos::onGet` は、app の body に `doneFilter` を足す。`TodoList` の body は絞り込みの値を返さないので、「Open」「Done」から次のページへ `done` を持ち越すには、ページが値を知っている必要がある。

更新の POST だけは形が違う。フォームが送らなかった項目を、app に渡してはいけない。

```php
public function onPost(
    string $todoId,
    string|null $title = null,
    string|null $note = null,
    string|null $dueDate = null,
    string|null $priority = null,
): static {
    $sent = array_filter(
        ['title' => $title, 'note' => $note, 'dueDate' => $dueDate, 'priority' => $priority],
        static fn (string|null $value): bool => $value !== null,
    );

    $app = $this->resource->put('app://self/todo', ['todoId' => $todoId] + $sent);
    $this->code = $app->code;
    $this->body = $app->body;
    if ($app->code === Code::SEE_OTHER) {
        $this->headers[ResponseHeader::LOCATION] = $app->headers[ResponseHeader::LOCATION];
    }

    return $this;
}
```

[`src/Resource/Page/Todo.php`](../src/Resource/Page/Todo.php)

app は更新を 303 で答える。ページはそのコードと `Location` を写す。app が書き込みを 303 で答える理由は [3 章 6.3](03-alps.md#63-書き込みは-303--location-で行き先を示す)に書いた。

`null` は「送られなかった」、空文字は「送られた（消す）」である。この区別があるので、期日だけを送る更新は題名や優先度に触らず、空の `dueDate` は期日を外す。

### POST だけのページ

HTML のフォームは `GET` と `POST` しか送れない。PUT で送る `idempotent` の遷移と、DELETE で送る遷移は、ページでは POST になる。それぞれ POST だけのページを持つ。

```php
class TodoComplete extends ResourceObject
{
    public function __construct(
        private readonly ResourceInterface $resource,
    ) {
    }

    public function onPost(string $todoId): static
    {
        $app = $this->resource->put('app://self/todo-complete', ['todoId' => $todoId]);
        $this->code = $app->code;
        $this->body = $app->body;
        if ($app->code === Code::SEE_OTHER) {
            $this->headers[ResponseHeader::LOCATION] = $app->headers[ResponseHeader::LOCATION];
        }

        return $this;
    }
}
```

[`src/Resource/Page/TodoComplete.php`](../src/Resource/Page/TodoComplete.php)

| ページ | 呼ぶ app |
|---|---|
| `TodoComplete` `TodoReopen` | `PUT app://self/todo-complete` `PUT app://self/todo-reopen` |
| `TodoDelete` | `DELETE app://self/todo` |
| `TodoClear` | `DELETE app://self/todo-clear` |
| `ListRename` | `PUT app://self/list-rename` |
| `ListDelete` | `DELETE app://self/todos` |

`ListRename` の app リソースが `app://self/list-rename` なのは、409 の row のためである。ページは `/todos` への POST を `doCreateTodo` に使うので、名前の変更は `/list-rename` に POST する。app 側も同じパスにすると、409 の row の `path` が API とページで同じ `/list-rename` になる。失敗の応答（4xx）を row にする書き込みは、API とページで同じパスにする（[3 章 6.4](03-alps.md#64-ページが-post-する遷移は専用のパスを持つ)）。

`ListDelete`（`/list-delete`）と `TodoDelete`（`/todo-delete`）のように、4xx の row が無い書き込みは、ページのパスが app と違っても row が食い違わない。成功すると 303 で別の状態へ行くので、最後のパスが一致する。

POST 専用のページへ GET すると、`405` になる。

```text
$ curl -s -o /dev/null -w '%{http_code}\n' http://127.0.0.1:8080/todo-complete
405
```

## 4. テンプレートは mock の markup から作る

テンプレートは [4 章](04-wireframe.md) で作った `mock/html` の markup をそのまま持ってきて、置き換える。変えるのは次の 3 点である。

1. 値を Qiq の `{{h }}` に置き換える。
2. `method="get" action="*.html"` を `method="post" action="/..."` に置き換える。
3. 値が無いときに行ごと出さない条件を足す。

要素の構造・class・ラベル・入力の種類・hidden の ID は変えない。class は ALPS の id のままである。他のページ（`Lists`、`Todos`、`ListRename` と POST 専用のページ）も、同じ手順で mock から作る。

mock のフォームは、こうである。

```html
<form method="get" action="todo.html" class="doReopenTodo">
```

[`mock/html/todo.html`](../mock/html/todo.html)

実物は、こうである。

```html
<form method="post" action="/todo-reopen" class="doReopenTodo">
  <input type="hidden" name="todoId" value="{{h $todoId }}" class="todoId">
  <button type="submit" title="Reopen">Reopen</button>
</form>
```

[`templates/Page/Todo.php`](../templates/Page/Todo.php)

mock と実物の違いは、次の表のとおりである。ほかは mock のままで、変えたのはこの 7 点だけである。

| mock | 実物 | 理由 |
|---|---|---|
| フォームは `method="get"`、action は次の画面の `.html` | `method="post"`、action は遷移ごとのパス | 書き込みを GET にできない。HTML は PUT・DELETE を送れない |
| 送信先が遷移先の画面 | 送信先は書き込みのパス、画面は 303 の `Location` | PRG。遷移先（ALPS の `rt`）は app リソースが `Location` として持つ |
| complete と reopen はサンプルに合わせて、`todo-open.html` と `todo.html` に片方ずつ | `$done` で出し分ける | 次の節 |
| pager は Next だけ、絞り込みを持ち越さない | Prev と Next、`done` を持ち越す | `doneFilter`（上） |
| `note`・`dueDate`・`completedAt` は常に出る | `null` のときは行ごと出さない | mock は値のある 1 件だけを描いていた |
| 4xx の画面は無い | `partial/Message.php` | ALPS にエラーの状態が無い |
| `<link rel="profile" href="../../alps.json">` | 無い | 後述 |

mock の `rel="profile"` は、`alps.json` を `public/` から配っていないので付けない。

### 出すリンクを body の値で選ぶ

どれを出すかはページのテンプレートが選ぶ（[3 章 6.5](03-alps.md#65-リンクを出すか出さないかはテンプレートが決める)）。`Todo` のテンプレートは、`done` で Complete と Reopen を出し分ける。

```php
<?php if ($done): ?>
  <form method="post" action="/todo-reopen" class="doReopenTodo">
    ...
  </form>
<?php else: ?>
  <form method="post" action="/todo-complete" class="doCompleteTodo">
    ...
  </form>
<?php endif ?>
```

[`templates/Page/Todo.php`](../templates/Page/Todo.php)

`#[Link]` が言うのは「この状態から行ける遷移」の全部で、ページのテンプレートが選ぶのは「今のデータで出す遷移」である。row は、どちらの層の宣言かで置き場所が変わる。

## 5. 4xx は `partial/Message.php` で描く

`QiqRenderer` は、303 のときも、201 のときも、body が `message` だけの 4xx のときも、同じテンプレートを描く。変数が無くても描ける形にする。

```php
<?php if (isset($message)): ?>
  {{= render('partial/Message') }}
<?php elseif (isset($todoId, $title)): ?>
...
<?php endif ?>
```

[`templates/Page/Todo.php`](../templates/Page/Todo.php)

`Page/Lists.php` と `Page/Todos.php` も同じ形である（実体は `$lists`、`$todos`）。分岐は 2 つある。

- `$message` があるときだけ、`partial/Message` を描く。404 と 409 の body は `message` だけを持つ。
- 実体（`Todo` なら `$todoId`、`$title`）があるときだけ、ページ本体を描く。

303 と 201 の body は、`message` も実体も持たない。どちらの分岐にも入らないので、ページ本体も `Message` も描かない（レイアウトとナビは残る）。`isset` で守らないと、`$message` が無い 303 と 201 の body に PHP の警告（`Undefined variable $message`）が入る。status code は正しいままなので、HTML の row は通ってしまう（[付録の B10](appendix-back-edges.md#b10-303-の-body-に-php-の警告が出る)）。

POST 専用のページにもテンプレートが要る。303 を返すだけの [`TodoComplete.php`](../templates/Page/TodoComplete.php) は、`layout` を指定し、`$message` があるときだけ `partial/Message` を描く。次は、`TodoComplete.php` が描く `partial/Message.php` である。

```php
<p role="alert">{{h $message }}</p>
<p><a href="/lists" class="goListIndex" title="See my lists">See my lists</a></p>
```

[`templates/partial/Message.php`](../templates/partial/Message.php)

存在しない ToDo を開くと、404 のページになる。

```text
$ curl -s -i 'http://127.0.0.1:8080/todo?todoId=nope'
HTTP/1.1 404 Not Found
...
  <main>
      <p role="alert">Todo not found</p>
<p><a href="/lists" class="goListIndex" title="See my lists">See my lists</a></p>
  </main>
```

既にある名前でリストを作ると、`409` で `List name is already used` が出る。

### 例外で止まった要求は `templates/Error.php` で描く

ページのリソースが応答を作る前に、例外で止まる要求がある。入力が JSON Schema に合わない（空の名前）、必須の引数が無い POST、番号に文字を渡した要求（どれも 400）と、無いパス（404）である。BEAR の既定のままだと、HTML のコンテキストでもエラーの JSON（`application/vnd.error+json`）が返り、サーバのファイルのパスが画面に出る。

`HtmlModule` が install した `QiqErrorModule` は、この例外を `templates/Error.php` で描く。テンプレートには状態コード `$code` が渡る。文は `$code` ごとに、`stories.md` の決まり（名前と題名は必ず書く、50 文字まで）から書く。例外の `message` は使わない。

```php
<?php
/** @var int $code */
$sentence = match ($code) {
    400 => 'That could not be done. Check what you entered: list names and titles are required, and names, titles and notes can be up to 50 characters.',
    404 => 'That page does not exist.',
    default => 'Something went wrong. Please try again later.',
};
?>
{{ setLayout('layout/Default') }}
{{ setBlock('title') ~}}Todo{{ endBlock() }}
{{= render('partial/Message', ['message' => $sentence]) }}
```

[`templates/Error.php`](../templates/Error.php)

400 と 404 以外の例外は 503 になり、`default` の文が出る。

空白だけの名前は、[6 章](06-json-schema.md#4-入力のスキーマ)の入力スキーマの `"pattern": "\\S"` が断り、同じページになる。

```text
$ curl -s -i -X POST --data-urlencode 'listName=  ' http://127.0.0.1:8080/lists
HTTP/1.1 400 Bad Request
...
  <main>
    <p role="alert">That could not be done. Check what you entered: list names and titles are required, and names, titles and notes can be up to 50 characters.</p>
<p><a href="/lists" class="goListIndex" title="See my lists">See my lists</a></p>
  </main>
```

フォームの `required` と `maxlength` だけでは守れない。空白だけの名前はブラウザも送り、URL を直に開いた要求はフォームを通らない。

HTML の row は状態コードとパスしか見ないので、文とリンクは確かめられない（8-3）。[`tests/Http/ErrorPageTest.php`](../tests/Http/ErrorPageTest.php) が、断られる要求を 5 つ送り、状態コード・決まりの文・一覧へのリンクがあることと、`.php`・`/vendor/`・`vnd.error` を含まないことを確かめる。

## 6. 入口と CSS

```php
require dirname(__DIR__) . '/vendor/autoload.php';
exit((new Bootstrap())(getenv('BEAR_CONTEXT') ?: 'html-app', $GLOBALS, $_SERVER));
```

[`public/index.php`](../public/index.php)

CSS は `mock/css/level1–3.css` を `public/css/` にコピーしただけである。レイアウトは `/css/level3.css` を固定で読む。

```bash
composer serve
```

```text
[Fri Dec 11 14:11:11 2026] PHP 8.6.0 Development Server (http://127.0.0.1:8080) started
```

日時と PHP の版は環境で変わる。この行が出たまま端末が戻らなければ、起動している。止めるのは Ctrl-C である。`/lists` を開くと、`GET /lists` の `[200]` がこの端末に出る。

`composer serve` は `php -S 127.0.0.1:8080 -t public` を動かす。開発用 DB（`composer sqlite:up`）を使う。

### DB なしで開く

```bash
composer serve:fake
```

`public/index.php` は、環境変数 `BEAR_CONTEXT` のコンテキストで動く（無ければ `html-app`）。`serve:fake` はそれを `fake-html-app` にして、`php -S` を 8082 番で動かす。row と同じ `FakeModule`（[7 章](07-skeleton.md)）が束縛されるので、DB を作らなくても、5 章で承認した画面と同じデータが出る。書き込みは 303 まで進むが、残らない。要求ごとに `var/fake/` を読み直すためである。`composer serve`（8080 番）と別のポートなので、両方を動かしたまま、同じ画面を並べて開ける。

できた画面は、これで開いて撮り、`mock/approved/` と見比べる（手順書の[手順 10](../../../../docs/ja/story-driven.md#step-10)）。`/lists`・`/todos?listId=1`・空の `/todos?listId=7`・1 件の `/todo` の 4 画面で、`<main>` の文字は `mock/html/` と同じだった。違ったのは、完了した日時の見せ方だけである。mock は見本の値（世界標準時の `2026-01-04T03:33:08Z`）のまま、画面は日本の時刻（`2026-01-04 12:33`）で出す。

## 7. 書き込みのページを叩く

ブラウザと同じ送り方で、作成を確かめる。空の `note` と `dueDate` はフォームが空文字で送るので、同じように送る。

```text
$ curl -s -i --data-urlencode 'listId=1' --data-urlencode 'title=Dentist' \
    --data-urlencode 'note=' --data-urlencode 'dueDate=' --data-urlencode 'priority=normal' \
    http://127.0.0.1:8080/todos
HTTP/1.1 303 See Other
...
Location: /todo?todoId=33052ee9-d116-4549-97d8-3461cba67c9b
```

空の `title` は 400 で、5 節の `templates/Error.php` のページになる。入れた値を残してフォームに差し戻すことは、このアプリに入れていない。

`/` は 404 である。入口のページは作っていない（後述）。

## 8. 同じ row を HTML で流す

`HtmlStoryTest` は、`followable()` の row を HTML のページ越しに辿る。リンクは `<a>` で GET、書き込みは `<form>` で POST する。

```php
#[Override]
protected function setUp(): void
{
    $dbDir = dirname(__DIR__, 2) . '/var/db';
    if (! is_file($dbDir . '/test.sqlite3')) {
        $this->fail('No var/db/test.sqlite3. Run `composer sqlite:test`.');
    }

    copy($dbDir . '/test.sqlite3', $dbDir . '/html.sqlite3');
}

// ...
#[Override]
protected function newResource(): ResourceInterface
{
    return HttpResource::create(
        dirname(__DIR__) . '/Http/html-index.php',
        $this->storyLog(dirname(__DIR__) . '/Http/log/html'),
        ['Sec-Fetch-Site' => 'same-origin'],
    );
}
```

このテストは `HttpResource` の第 3 引数で、`Sec-Fetch-Site: same-origin` を全リクエストに付ける。ブラウザが同一オリジンのリクエストに付けるヘッダを真似たものである。アプリはこのヘッダを参照しないので、外しても HTML の row は通る。

[`tests/Story/HtmlStoryTest.php`](../tests/Story/HtmlStoryTest.php)

### 8-1. 実 DB のコピーで流す

HTTP では、リクエストごとに PHP が立ち上がる。メモリ上の Fake（`fake-` コンテキスト）は、リクエストをまたいで状態を持てない。HTML の row は実 DB で流す。

row ごとに、seed を入れた `test.sqlite3` を `html.sqlite3` にコピーして、初期状態に戻す。

`html-index.php` が、サーバーに渡す DB を切り替える。

```php
<?php

declare(strict_types=1);

use MyVendor\Todo\Bootstrap;

require dirname(__DIR__, 2) . '/vendor/autoload.php';

// A notice or warning while rendering would otherwise end up in the page body with the expected status code.
set_error_handler(static function (int $severity, string $message, string $file, int $line): never {
    throw new ErrorException($message, 0, $severity, $file, $line);
});

putenv('TODO_DB_DSN=sqlite:' . dirname(__DIR__, 2) . '/var/db/html.sqlite3');
exit((new Bootstrap())('html-app', $GLOBALS, $_SERVER));
```

[`tests/Http/html-index.php`](../tests/Http/html-index.php)

`set_error_handler()` は、PHP の警告と notice を `ErrorException` にする。テンプレートが描画中に警告を出すと、警告は page の body に入り、status code は期待どおりのままになる。HTML の row は code と path しか見ないので、通ってしまう。例外にすると 500 になり、row が落ちる（[付録の B10](appendix-back-edges.md#b10-303-の-body-に-php-の警告が出る)）。古いテンプレートでは、この変更で 4 つのストーリーが 500 で落ちた。

`html-app` は `prod-` を付けないコンテキストなので、`TODO_DB_DSN` が効く。`html.sqlite3` だけが更新され、`todo.sqlite3` は変わらないことを、更新時刻で確かめた。本番ではコンパイル済みの束縛が使われるので、環境変数での切り替えは当てにしない。

現在時刻は実際の時刻、ID は UUID のままである。HTML の row は `code` と `path` だけを見るので、通る。

### 8-2. row は `followable` だけを読む

```php
/** @param array<string, mixed> $body */
#[DataProviderExternal(Stories::class, 'followable')]
public function testStory(string $uri, int $code, string $path, array $body, mixed ...$meta): void
{
    unset($body);
    $this->assertStory($uri, $code, $path);
}
```

`apiOnly()` を読まないのは、ページが出さないリンクを辿る row があるためである。「User marks a todo that is already marked」は、完了済みの ToDo で `doCompleteTodo` を辿る。テンプレートは完了済みの ToDo に Reopen だけを出すので、HTML では辿れず、実行すると `LinkRelException: rel:doCompleteTodo` で落ちた。この row を `Stories::apiOnly()` に移した。`ResourceStoryTest` と `PersistedStoryTest` は両方のプロバイダを読み、`HtmlStoryTest` は `followable()` だけを読む。

どちらに置くかは、row を書く時点で決められる。「ページが出すリンクだけを辿る row」か「API だけの row」かである（[8 章](08-stories.md)）。

### 8-3. HTML の row が見るのはコードとパスだけ

`assertStory($uri, $code, $path)` は view を読まない。テンプレートが間違った値を出しても、row は通る。例外は、PHP の警告だけである（8-1 の `set_error_handler()`）。中身を確かめる方法は 3 つある。

- HTML のログ（`tests/Http/log/html/*.log`）を読む。
- スクリーンショットを見る（次の節）。
- `assertEnd` のあとに `(string) $ro->view` を調べる row を足す。

たとえば、作成の row は `POST /todos` から `303` と `Location: /todo?todoId=<uuid>` になり、次の GET で題名・期日・優先度が出る。これはログを読んで確かめた。期日を外す row は `{"todoId":…,"dueDate":""}` が送られ、次のページから期日の項目が消える。

### 8-4. 同じ rel のリンクは最初の 1 つが使われる

`HrefExtractor` は、`rel` か `class` に rel 名を持つ最初の `<a>`、または最初のフォームを使う。row の query は、そのリンクの `href` とフォームの hidden を上書きする。

row が通るのは、次の並びに頼っているためである。

- 絞り込みの 3 つのリンク（All・Open・Done）は、`goTodoList` の最初が All になるように並べる。
- ヘッダの屋号リンク（`<a href="/lists">Todo</a>`）には class を付けない。

`HttpResource` が送るのは、フォームの hidden と row の query だけである（`Content-Type: application/json`）。ブラウザは text と select の値も全部送る。空の `note` で「消す」になるのはブラウザだけなので、先の `curl` で別に確かめた。

## 9. スクリーンショットと Story Docs

```bash
composer test
composer story:docs
```

[`composer.json`](../composer.json) の `story:docs` は、`story-screens` で画面を撮ってから、`story-docs --alps=.` で文書を作る。`story-docs` は前に撮った画像をそのまま使うので、別々に流すと、撮り忘れたときに古い画面が残る。

`story-screens` はヘッドレス Chrome で HTML ログの各画面を撮る。Chrome は `CHROME_PATH` を見て、無ければ通常のインストール先を探す。どちらにも無いときは何も撮らない。

```text
Took 44 screenshots of 16 stories in /.../tests/Http/log/screen
```

`story-docs` は、Stories のメタデータ・golden・HTTP ログ（API の `tests/Http/log/http/` と HTML の `tests/Http/log/html/`）・スクリーンショットから Markdown を作る。

```text
Generated 18 files in /.../docs/stories
```

`--alps=.` が要るのは、`alps.json` がアプリの直下にあるためである。`--alps` の既定は `<projectRoot>/docs` である。出力先の既定は `docs/stories` で、`index.md` と、row ごとのページ 17 枚が入る。`index.md` の見出しは `Story (17) · Flow (9)` である。

`index.md` は、フローごとに row を並べる。フローは 9 つで、すべての row がどれかのフローに入る。フローのタグが無い row があると、`Untagged` の見出しに出る。今は出ない。

```text
| Story | Flow |
| --- | --- |
...
| **flow-user-rename-list** | |
| [User renames a list](user-renames-a-list.md) | /todos<br>/list\-rename (1)<br>/todos `200` |
| [User cannot rename a list to the name of another list](user-cannot-rename-a-list-to-the-name-of-another-list.md) | /todos<br>/list\-rename `409` |
| **flow-user-delete-list** | |
| [User deletes a list no longer needed](user-deletes-a-list-no-longer-needed.md) | /todos<br>/lists `200` |

## Unfollowed Transitions (0)
```

`Unfollowed Transitions (0)` は、row が辿らなかった遷移が無いことを示す。

`docs/stories` は `.gitignore` に入れ、コミットしない。ページに入る HTTP ログのポート番号（`127.0.0.1:62535` など）・`Date:` ヘッダ・作った ToDo の UUID が、実行ごとに変わるためである。スクリーンショットを含めて 1.4MB だった。

コミットするのは、Story Docs の元になる `stories.md`・`Stories.php`・golden・テンプレートだけである。公開する Story Docs は、1.x に merge したときに CI（[`pages.yml`](../../../../.github/workflows/pages.yml)）が同じ手順で作り、Kata の GitHub Pages の[サンプルアプリ](https://bearsunday.github.io/BEAR.Kata/apps/)に出す。pull request では、サイトが組めることだけを確かめる。

Screen Log で、row の最初の画面の見出しはパス（`/todos`）になる。リンクで着いた画面だけが、ALPS の状態名の見出しになる。

## 10. README を書く

アプリの入口に [`README.md`](../README.md) を英語で置く。読むのは、ストーリーを書いた利用者と、clone して動かす人である。節は `Description` / `Setup` / `Usage` / `Documentation` / `Links` の順にする。`Description` には何のアプリかをストーリーの言葉で書き、`Setup` と `Usage` にはコマンドを composer のスクリプト名で書く。数とコマンドの出力は書かない。コードを変えるたびに古くなるからである。ストーリー・ALPS・Story Docs は写さず、リンクにする。各スクリプトの説明は `composer.json` の `scripts-descriptions` に置き、`composer run-script --list` で出す（Kata [`app-readme`](../../../../kata/app-readme.md)）。

## 確かめる

```bash
composer test
```

```text
OK (85 tests, 323 assertions)
```

Fake の土台の row 17、実 DB の row 17、連鎖削除 1、HTTP の API の row 17、HTML の row 16、応答の見本のスキーマ検査 5、断られた画面 5、現在時刻が UTC であることの検査 1、ALPS の id と属性・リンク・class が合うことの検査 6 である。同じ row が、4 つの土台（Fake・実 SQLite・HTTP の API・HTML）で成り立つ。

## 入れなかったもの

- **入口のページ `/`。** ALPS に入口の状態が無いので、`/` は 404 である。足すなら ALPS に戻って入口の状態を決める。
- **`<link rel="profile">`。** `alps.json` を `public/` から配っていない。
- **CSS のレベル切り替え。** level3 に固定している。切り替えには共通の変数を足す独自のレンダラが要る。
- **フォームへの差し戻し。** 入力の誤りは `templates/Error.php` の 1 文で断り、入れた値を残したフォームには戻さない。
- **CSRF 対策。** この教材の書き込みページは POST の送信元を検証しない。実際に使うときは、ローカルで使う場合も[3 章 7.5 の Kata](03-alps.md#75-横断する-kata) で同一オリジンからの送信かを検証する。

## つまずきやすい所

- **Qiq テンプレートが変数の無い応答で壊れる。** 303 と 4xx でも同じテンプレートが描かれる。`isset` で守る。
- **POST 専用ページのテンプレートが無い。** `TodoComplete.php` を外すと、完了の row は 500 で落ちる。
- **HTML の row が通ったので正しいと思う。** コードとパスしか見ていない。PHP の警告は `html-index.php` のハンドラで落ちるが、それ以外の中身は見ていない。
- **同じ rel のリンクを複数置く。** 最初の 1 つが使われる。
- **Fake で HTML の row を流そうとする。** リクエストをまたげない。
- **`docs/stories` をコミットする。** 実行ごとに差分が出る。公開は CI に任せる。

## 次の章へ

ここまでで、ストーリーからリソース、SQL、ページまでが 1 つに揃った。`examples/apps/todo` と同じアプリである。続きは [README](README.md) の索引から、各章と付録に戻れる。
