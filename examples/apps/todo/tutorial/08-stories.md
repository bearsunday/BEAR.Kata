# 08. フローごとに red → green → accept

フローの根拠を row（`Stories.php` の 1 エントリ = 1 つのテストケース）に書き、red にして、リソースを実装して green にし、golden を承認する。

手順書では[手順 8 フローごとに row を書く](../../../../docs/ja/story-driven.md#step-8)にあたる。

## この章で作るもの

| ファイル | 内容 |
|---|---|
| [`tests/Story/Stories.php`](../tests/Story/Stories.php) | row の一覧。`followable()` と `apiOnly()` の 2 つの DataProvider |
| [`tests/Story/ResourceStoryTest.php`](../tests/Story/ResourceStoryTest.php) | row を Fake の上で流すテスト |
| [`tests/Story/golden/*.stree.txt`](../tests/Story/golden/) | row ごとの、story のログの木（stree）。row と同じ数だけ並ぶ |
| [`src/Resource/App/*.php`](../src/Resource/App/) | `Lists`、`Todos`、`Todo`、`TodoComplete`、`TodoReopen`、`TodoClear`、`ListRename` |

`Stories.php` とリソース 7 本は、本文に抜粋がある。全文は完成版をコピーして読み、フローごとに足していく。

7 章で作った骨組みには、リソースの `onGet` も `#[Link]` もない。この章でフロー 1 本ずつ埋める。

## 1. row の形

row は連想配列で、キーは row の名前である。

```php
'User splits todos into lists' => [
    'uri' => 'app://self/lists#link=self:doCreateList?' . http_build_query(['listName' => 'Study']) . ',self:goListIndex',
    'code' => 200,
    'path' => '/lists',
    'body' => ['lists.8.listName' => 'Study', 'lists.8.openCount' => 0],
    'description' => 'The user creates a new list "Study" from the list of lists and goes back to the list of lists. The new list comes last with 0 open todos.',
    'flow' => 'flow-user-split-lists',
],
```

| キー | 意味 |
|---|---|
| `uri` | 入口の GET と、`#link=` に並べたリンクの鎖（リンクを順にたどる連なり）。鎖の最後が row の終わりの状態 |
| `code` | 鎖の最後の応答の status code |
| `path` | 鎖の最後の応答のリソースのパス（`/lists`、`/todo`） |
| `body` | 鎖の最後の応答の body の期待値。一部のキーだけ書く |
| `description` | 利用者の言葉で書いた 1 文。10 章の `story-docs` が読む |
| `flow` | フローのタグ。row は必ずどれかのフローに属する |

row の名前は、ストーリーと同じ言語で、誰が何をするかを書く。名前は golden のファイル名と Story Docs のページの名前になる。英字は小文字になり、文字と数字のほかは `-` になる（`user-writes-down-a-todo-with-a-due-date-and-a-priority.stree.txt`）。名前は row ごとに一意でなければならない。

テストは `description` と `flow` を見ない。[`ResourceStoryTest`](../tests/Story/ResourceStoryTest.php) は 4 つの値だけを `assertStory()` に渡す。

```php
#[DataProviderExternal(Stories::class, 'followable')]
#[DataProviderExternal(Stories::class, 'apiOnly')]
public function testStory(string $uri, int $code, string $path, array $body, mixed ...$meta): void
{
    $this->assertStory($uri, $code, $path, $body);
}
```

`newResource()` は `StoryResource::create('MyVendor\Todo', 'fake-hal-api-app')` を返す。`fake-hal-api-app` コンテキストは Fake の `SqlQuery` を束ねる（7 章）。

### body の指し方

`body` のキーは、ドットで入れ子をたどる。`lists.8.listName` は `$body['lists'][8]['listName']` である。値の比較は `assertSame()` なので、`0` と `'0'`、`false` と `null` は別物である。配列を丸ごと比べることもできる（`'todos' => []`）。

数字は配列の位置である。Fake の件数（リストが 8 件）に依存する row になる。5 章の Fake を作り直したら、row の数字も見直す。

### `#link=` の query は `http_build_query()` で組む

`#link=` の query に空白や日本語などをそのまま書くと、row を書いた時点で落ちる。

```bash
cd examples/apps/todo
php -r 'require "vendor/autoload.php";
$r = BEAR\Dev\Story\StoryResource::create("MyVendor\Todo", "fake-hal-api-app");
try { $r->get("app://self/lists#link=self:doCreateList?listName=Study room,self:goListIndex"); }
catch (Throwable $e) { echo get_class($e), ": ", $e->getMessage(), "\n"; }'
```

```
BEAR\Resource\Exception\UriException: app://self/lists#link=self:doCreateList?listName=Study room,self:goListIndex
```

`http_build_query(['listName' => 'Study room'])` が返す `listName=Study+room` を使うと通る。空白や非 ASCII（たとえば日本語）の値は、row では必ずこの形で書く。リソースの失敗ではなく row の書き方の誤りである。

## 2. フロー 1 本の進め方

`flow-user-split-lists`（リストに分ける）を例に、最初の row が green になるまでを順に見る。根拠は「作ったリストが一覧の最後に未完了 0 件で出る。既にある名前では作れない」である。

### 2.1 根拠から row を書く

根拠を row にする。row は 2 つになる。

- 成功: 「Study」を作って一覧に戻る（上の row）
- 失敗: 既にある「Work」で作ろうとして 409 になる

```php
'User cannot create two lists with the same name' => [
    'uri' => 'app://self/lists#link=self:doCreateList?' . http_build_query(['listName' => 'Work']),
    'code' => 409,
    'path' => '/lists',
    'body' => ['message' => 'List name is already used', 'listName' => 'Work'],
    ...
```

1 つの根拠が 1 つの row になるとは限らない。根拠が途中の状態にあるときは、状態ごとに row を分ける。`flow-user-pick-next` は「一覧で未完了が先に並ぶ」（`TodoList` の状態）と「その中の ToDo を開く」（`Todo` の状態）の 2 row になった。row が検査できる body は、鎖の終わりの状態だけだからである。

### 2.2 実行する（red）

```bash
./vendor/bin/phpunit --filter ResourceStoryTest
```

リソースがまだない状態から始めると、red の種類は次の順に変わる。1 つ直すと次の red が見える。

| 見える例外 | 意味 | 直すもの |
|---|---|---|
| `ResourceNotFoundException: app://self/lists` | リソースのクラスがない | `Lists::onGet` |
| `LinkRelException: rel:doCreateList ... declared:goTodoList` | 遷移の宣言がない（`Lists::onGet` は、`goTodoList` を宣言して書いてある） | `#[Link(rel: 'doCreateList', ..., method: 'post')]` |
| `MethodNotAllowedException: ...Lists...::{(post}()` | `onPost` がない | `Lists::onPost` |
| `JsonSchemaNotFoundException: .../var/json_schema/` | 応答のスキーマの指定がない | `#[JsonSchema(schema: ..., params: ...)]` |
| `ResourceNotFoundException: app://self/todos?listId=9` | 201 の `Location` の先のリソースがない | `Todos::onGet` |
| `No golden file at ...` | golden が未承認 | `story-accept` |

上の表の例外は、このアプリのファイルから該当箇所を外して、実際に出した出力である。たとえば `Lists.php` を消すと、こうなる。

```
BEAR\Resource\Exception\ResourceNotFoundException: app://self/lists
```

`LinkRelException` は、宣言済みの rel を `declared:` に並べる。足りない宣言も、rel の綴りの誤りも、これですぐ分かる。`Todo` から `doCompleteTodo` の `#[Link]` を外した例を示す。

```
BEAR\Resource\Exception\LinkRelException: rel:doCompleteTodo class:MyVendor\Todo\Resource\App\Todo3803036694 method:onGet declared:goTodoList,doUpdateTodo,doReopenTodo,doDeleteTodo
```

クラス名の末尾の数字は、テストが作る AOP 用のクラスの名前である。気にしなくてよい。

### 2.3 リソースを実装する（green）

`#[Link]` は ALPS の遷移ごとに 1 つ宣言する。PUT と DELETE は `method` で書く。[`Todos.php`](../src/Resource/App/Todos.php) には、`TodoList` の状態から出る遷移が全部並ぶ。ここに並ぶのは完成形である。フロー 1 では `goTodoList` と `goListIndex` だけ宣言し、残りは各フローの red が求めたときに足す。

```php
#[Link(rel: 'goListIndex', href: 'app://self/lists')]
#[Link(rel: 'goTodoList', href: 'app://self/todos{?listId}')]
#[Link(rel: 'goTodo', href: 'app://self/todo{?todoId}')]
#[Link(rel: 'doCreateTodo', href: 'app://self/todos{?listId}', method: 'post')]
#[Link(rel: 'doCompleteTodo', href: 'app://self/todo-complete{?todoId}', method: 'put')]
#[Link(rel: 'doReopenTodo', href: 'app://self/todo-reopen{?todoId}', method: 'put')]
#[Link(rel: 'doClearCompleted', href: 'app://self/todo-clear{?listId}', method: 'delete')]
#[Link(rel: 'doRenameList', href: 'app://self/list-rename{?listId}', method: 'put')]
#[Link(rel: 'doDeleteList', href: 'app://self/todos{?listId}', method: 'delete')]
#[JsonSchema('todoList.json')]
public function onGet(int $listId, int|null $done = null, int $page = 1): static
```

`onGet` の本体は次の方針で書く。完成形は [`Todos.php`](../src/Resource/App/Todos.php) にある。

- 並び順は、未完了が先。未完了の中は期日の早い順で、期日なしが最後。完了済みはそのあとで、同順位は `todoId` 順である。
- 並び順の実装は、Fake（`tests/Fake/FakeSqlQuery.php`）が `usort`、実 DB（9 章）が `ORDER BY completed_at IS NOT NULL, due_date IS NULL, due_date, id` である。
- 並び順を確かめる row は `User sees the todos that are not done first, nearest due date first` で、`todos.0`、`todos.12`、`todos.13`、`todos.17`、`todos.18` を見る。
- 1 ページは 20 件（`PER_PAGE`）である。`lastPage` は件数を 20 で割って切り上げた値で、0 件でも 1 になる。
- `page` は 1 から `lastPage` の範囲に丸められる。範囲外を渡しても例外にならない。
- `done` は `1` で完了済みだけ、`0` で未完了だけを返す。省くと両方を返す。
- 応答は 6 章の `todoList.json`、201 の応答は `todoRef.json`、POST の入力は `todo_create.json` で検査される。

href に URI テンプレートを書く（`{?listId}`）。URI テンプレートの変数は、直前の応答の body と、row の `#link=` に書いた query から埋まる。両方にあるときは row の query が勝つ。

`#[Link]` が rel の名前でたどる先は、ALPS の `rel` と同じ名前である。3 章の表のとおりに宣言する。

#### 書き込みは 303 + Location で答える

書き込みは、行き着く状態へ 303 + `Location` で答える。作成は 201 + `Location` である。[`TodoComplete::onPut`](../src/Resource/App/TodoComplete.php) を示す。

```php
$this->todoCmd->complete($todoId, $this->now);
$this->code = Code::SEE_OTHER;
$this->headers[ResponseHeader::LOCATION] = '/todo?todoId=' . $todo->todoId;
$this->body = ['todoId' => $todoId];
```

[`Lists::onPost`](../src/Resource/App/Lists.php) は 201 で答える。

```php
$this->code = Code::CREATED;
$this->headers[ResponseHeader::LOCATION] = '/todos?listId=' . $created->listId;
```

鎖は 303 と 201 の `Location` を、`#[Link]` の宣言なしに GET でたどる。golden でこれが見える（4.1 節）。したがって row は書き込みで終えてよい。row の終わりは、書き込みの結果を読み直した GET の応答になる。

3 章で決めた応答の形（書き込みは 303）を守れば、row に読み直しの 1 ホップは要らない（[付録の B7](appendix-back-edges.md)）。

#### 4xx は status code を自分で返す

409 は `BEAR\Resource\Code` に定数がない。`Code` が持つのは `OK`、`CREATED`、`NO_CONTENT`、`SEE_OTHER`、`BAD_REQUEST`、`UNAUTHORIZED`、`FORBIDDEN`、`NOT_FOUND` などで、`Code::CONFLICT` と書くと fatal error になる。このアプリはリソースの定数にした。

```php
class Lists extends ResourceObject
{
    private const int CONFLICT = 409;
```

```php
if ($this->list->byName($listName) !== null) {
    $this->code = self::CONFLICT;
    $this->body = ['message' => 'List name is already used', 'listName' => $listName];

    return $this;
}
```

404 も同じ形で、`Code::NOT_FOUND` と `['message' => ..., ...]` を返す。リソースが自分で返した 404 と 409 だけが row になる。例外は row にならない（6 節）。

### 2.4 red が消えたことを確かめる

```bash
./vendor/bin/phpunit --filter ResourceStoryTest
```

golden がまだないので、row は次の失敗で止まる。これが最後の red である。

```
No golden file at .../tests/Story/golden/user-splits-todos-into-lists.stree.txt. Review .../var/tmp/story-received/user-splits-todos-into-lists.stree.txt and move it to the golden path to accept.
```

実行すると、受け取った木が `var/tmp/story-received/` に書かれる。

### 2.5 golden を読んで承認する

`var/tmp/story-received/` の木を読む。読む点は 2 つである。

- リクエストの順番が、フローの順番と同じか
- `code` が row の期待と同じか（途中の 201 や 303 を含む）

読んだら承認する。

```bash
./vendor/bin/story-accept
```

```
Accepted: .../tests/Story/golden/user-splits-todos-into-lists.stree.txt
```

`story-accept` は、名前の一部を引数にして 1 本ずつ承認できる（`story-accept splits-todos-into-lists`）。引数なしは `var/tmp/story-received/` にあるものを全部承認する。受け取った木を読まずに引数なしで流すと、golden が「通っているだけ」の記録になる。

### 2.6 2 回続けて流す

```bash
./vendor/bin/phpunit --filter ResourceStoryTest
./vendor/bin/phpunit --filter ResourceStoryTest
```

```
OK (17 tests, 105 assertions)
OK (17 tests, 105 assertions)
```

ここに示す数は、完成後（17 row）のものである。フロー 1 だけの段階では row は 2 つ（成功と 409）で、tests の数も 2 になる。見るのは、2 回とも同じ結果になることである。golden に日時や乱数が入っていると、2 回目に落ちる。`durationMs` は `[volatile]` に置き換わる。現在時刻を固定し、`FakeIdGenerator` が連番を返すので、時刻と採番の値は変わらない。

## 3. 他のフローで見える red

フローごとに同じ手順を繰り返す。次の表は、フローの順に、red が求める rel と足すものを並べた例である。出る例外の細部は、その時点の骨組みと宣言によって変わる。

| フロー | 最初に求められる rel | 足したもの |
|---|---|---|
| `flow-user-write-todo` | `doCreateTodo`（`LinkRelException`） | `Todos::onPost`、`Todo::onGet`、`TodoCreateInput` |
| `flow-user-pick-next` | 1 row 目は red にならず、golden がないという失敗だけ。2 row 目は `goTodo` | `goTodo` の `#[Link]` |
| `flow-user-edit-todo` | `doUpdateTodo` | `Todo::onPut`、`TodoUpdateInput` |
| `flow-user-mark-done`、`flow-user-unmark-done` | `doCompleteTodo` | `TodoComplete`、`TodoReopen`、`#[Link]` |
| `flow-user-clean-up` | `doDeleteTodo`、`doClearCompleted` | `Todo::onDelete`、`TodoClear` |

### red にならない row

`flow-user-pick-next` の 1 row 目は、前のフローで作った `goTodoList` だけで通った。red を見ないまま green になった row は、期待値が実際に検査されているかを疑う。確かめるには、期待値を 1 つだけわざと変えて、落ちるのを見る。

```php
'body' => ['lists.8.listName' => 'Studyx', 'lists.8.openCount' => 0],
```

```
1) ...ResourceStoryTest::testStory with data set "User splits todos into lists" (...)
lists.8.listName
Failed asserting that two strings are identical.
```

body の期待値が違って red になるのは、このように期待値をいじったときだけだった。Fake を見ながらリソースを書くので、期待値は最初から実装と合う。red を作る力があるのは、リソースの欠け、リンクの宣言の欠け、golden の未承認である。

### row の id は Fake から写す

`flow-user-pick-next` の row は、一覧からたどる ToDo の id を row に直接書く。

```php
'uri' => 'app://self/lists#link=self:goTodoList?listId=1&done=0,self:goTodo?todoId=d447aebc-2c14-4666-9879-41d2f4d6914a',
```

一覧の body の最上位に `todoId` がないので、リンクのテンプレートを埋める値は row の query が持つ。id は 5 章の Fake データから写す。Fake データを作り直して id が変わると、row が壊れる。乱数の種を固定した Fake データが前提である。

`#[Link]` の href のテンプレートにない query（上の `done=0`）も、`#link=` に書けばそのまま渡る。

### 書き込みの後は、読み直しを書かない

編集の row は、送った値と送らなかった値の両方を検査する。

```php
'uri' => 'app://self/todos?listId=1#link=self:goTodo?todoId=d447aebc-2c14-4666-9879-41d2f4d6914a,self:doUpdateTodo?'
    . http_build_query(['title' => 'Resend the estimate', 'priority' => 'high']),
'code' => 200,
'path' => '/todo',
'body' => [
    'title' => 'Resend the estimate',
    'priority' => 'high',
    'note' => 'Do it in the morning',
    'dueDate' => '2026-01-05',
    'done' => false,
],
```

鎖は `doUpdateTodo` で終わる。`Todo::onPut` が 303 + `Location` で答え、鎖が `Location` を GET して `Todo` の状態に着く。送らなかった `note` と `dueDate` は前の値のまま出る。

## 4. golden を読む

### 4.1 golden の中身

`user-marks-a-finished-todo-as-done.stree.txt` の先頭を示す（[全体](../tests/Story/golden/user-marks-a-finished-todo-as-done.stree.txt)）。

```
link_request get 'app://self/todos#link=self:goTodo,self:doCompleteTodo'
├── uri: app://self/todos
├── method: GET
├── links[0]: self:goTodo
├── links[1]: self:doCompleteTodo
├── resource_request get 'app://self/todos?listId=1'
│   ├── uri: app://self/todos
│   ├── method: GET
│   ├── params.listId: 1
│   ├── replayable: true
│   └── close resource_response
│       ├── code: 200
│       └── durationMs: [volatile]
├── resource_request get 'app://self/todo?todoId=d447aebc-2c14-4666-9879-41d2f4d6914a'
│   ├── uri: app://self/todo
│   ├── method: GET
│   ├── params.todoId: d447aebc-2c14-4666-9879-41d2f4d6914a
│   ├── replayable: true
│   └── close resource_response
│       ├── code: 200
│       └── durationMs: [volatile]
├── resource_request put 'app://self/todo-complete?todoId=d447aebc-2c14-4666-9879-41d2f4d6914a'
│   ├── uri: app://self/todo-complete
│   ├── method: PUT
│   ├── params.todoId: d447aebc-2c14-4666-9879-41d2f4d6914a
│   ├── replayable: true
│   └── close resource_response
│       ├── code: 303
│       └── durationMs: [volatile]
├── resource_request get 'app://self/todo?todoId=d447aebc-2c14-4666-9879-41d2f4d6914a'
│   ├── uri: app://self/todo
│   ├── method: GET
...
└── close link_response
    ├── code: 200
    └── durationMs: [volatile]
```

見る点は 3 つである。

- 鎖は `goTodo` から `doCompleteTodo` へ、宣言した順に進む。
- `doCompleteTodo` は PUT で、303 を返す。次の GET は `#link=` に書いていない。`Location` をたどった GET である。
- row の query（`todoId`）は `params` に残る。

golden に body は入らない。入るのは URI、メソッド、params、code である。body は row の `body` が検査する。golden が固定するのは、リクエストの順番と、各応答の code である。

`link_request` の見出しの URI は query が落ちて、リンクの名前だけが残る（`#link=self:goTodo,self:doCompleteTodo`）。どの row の木かは、ファイル名で区別する。

採番された値は params として golden に入る。`flow-user-split-lists` の golden には、201 の `Location` をたどった `get 'app://self/todos?listId=9'` が出る。`FakeIdGenerator` と固定した Fake データがあるので、`9` は毎回同じである。本物の UUID を使うと golden は毎回変わる。

### 4.2 row は独立している

row の間で Fake の状態は持ち越されない。row ごとに Fake が作り直される。`User edits a todo and the fields left alone stay` が題名を変えても、次の `User removes the due date of a todo` の `body` は元の題名（`'Send the estimate'`）を期待し、通る。row の順番を入れ替えても結果は変わらない。

row は 1 つのリクエストの鎖で閉じる。「前の row で作ったものを次の row で使う」書き方はできない。必要なら、1 つの鎖の中で作ってから使う。

## 5. フローに属さない row

フローのタグが付かない row が出たら、ストーリーが足りない。row は、フローの根拠を確かめる 1 件だからである。`flow` のキーを省く row を作るのではなく、1 章に戻り、足りないストーリーを利用者に提案する。

利用者に見える範囲が決まっていなかった欠けである（このアプリの例は[付録](appendix-back-edges.md)の「1 章へ戻る」）。

直したのは次のとおりである。

- ストーリー「リストの名前を直したい」「要らなくなったリストを消したい」と、その決まり（同じ名前には直せない、消すと ToDo も消える、戻せない）を [`stories.md`](../stories.md) に足した。
- `tags.html` に `flow-user-rename-list` と `flow-user-delete-list` を足し、`doRenameList` と `doDeleteList` に 1 つずつ付けた。
- 3 本の row に `'flow' => 'flow-user-rename-list'`（2 本）と `'flow' => 'flow-user-delete-list'`（1 本）を付けた。

```php
'User renames a list' => [
    'uri' => 'app://self/todos?listId=7#link=self:doRenameList?' . http_build_query(['listName' => 'Later']),
    'code' => 200,
    'path' => '/todos',
    'body' => ['listId' => 7, 'listName' => 'Later'],
    'description' => 'The user renames the list "Someday" to "Later".',
    'flow' => 'flow-user-rename-list',
],
```

今は、フローの外にある row は無い。次に自分のアプリで `flow` を書けない row が出たら、先に進まず、ストーリーを足す提案を利用者に出す。既定を先に実装しておけるなら、実装してから「〜にしました。変えたいときは言ってください」と報告する。

### 失敗する書き込みは専用のパスを持つ

名前の変更が 409 になる row を見る。

```php
'User cannot rename a list to the name of another list' => [
    ...
    'code' => 409,
    'path' => '/list-rename',
```

`path` が `/list-rename` である。[`ListRename`](../src/Resource/App/ListRename.php) は、リストの名前の変更専用のリソースである。ページ（10 章）のフォームは POST しか送れないので、同じ row を API とページの両方で流すには、4xx を返す書き込みが専用のパスを持つ必要がある。`todo-complete` など他の書き込みは、最初から専用のパスで作った。

## 6. row にできないこと

### 入力検証の失敗

`#[JsonSchema(params: ...)]` の入力検証に落ちると、例外が飛ぶ。status code にはならない。

```bash
php -r 'require "vendor/autoload.php";
$r = BEAR\Dev\Story\StoryResource::create("MyVendor\Todo", "fake-hal-api-app");
try { $r->get("app://self/todos?listId=2#link=self:doCreateTodo?title="); }
catch (Throwable $e) { echo get_class($e), ": ", $e->getMessage(), "\n"; }'
```

```
BEAR\Resource\Exception\JsonSchemaRequestException: [title] Must be at least 1 characters long; [title] Does not match the regex pattern \S; by /.../var/json_validate/todo_create.json
```

パスはプロジェクトの絶対パスで出る。ここでは `...` に略した。

`code` が 400 の row を書いて流しても、同じ例外でテストが落ちる。`assertStory()` は `code` を受け取る前に例外を受けるからである。`listId=abc` のような型の違いも、`BadRequestException: Invalid parameter type`（400）という例外になる。`onXxx` の実行中に出る `\TypeError` は、引数の束縛に限らず、すべてこの例外に包まれる。原因は `getPrevious()` にある。

フローの根拠に「途中で失敗して終わる」ものがあっても、row にできる失敗は、リソースが自分で code を返す 404 と 409 だけである。入力検証の失敗は row にしない。HTML で返る 400 の画面（空や空白だけのリスト名、文字の `listId`）は、10 章の [`tests/Http/ErrorPageTest.php`](../tests/Http/ErrorPageTest.php) が HTTP で確かめる。例外そのものは確かめていない。確かめるなら、kata [`json-schema-validation`](../../../../kata/json-schema-validation.md) の形で、例外を `expectException` で受けるテストを別に書く。

### PUT と DELETE の 404

row の入口は GET である。存在しない ToDo への `doCompleteTodo` は、row にできない。

```
app://self/todos?listId=1#link=self:goTodo?todoId=<ない id>,self:doCompleteTodo
```

`goTodo` が先に 404 を返し、鎖はそこで止まる（code が 400 以上の応答で鎖は止まる）。404 の row は `goTodo` までを検査する（`User cannot open a deleted todo`）。`TodoComplete` の 404 の分岐は、どの row も通らない。リソースを直接呼ぶと確かめられる。

```bash
php -r 'require "vendor/autoload.php";
$r = BEAR\Dev\Story\StoryResource::create("MyVendor\Todo", "fake-hal-api-app");
$ro = $r->put("app://self/todo-complete", ["todoId" => "nope"]);
echo $ro->code, " ", json_encode($ro->body), "\n";'
```

```
404 {"message":"Todo not found","todoId":"nope"}
```

この確認は row ではなく、手元の 1 回の実行である。回帰を防ぎたい分岐なら、`ResourceStoryTest` とは別に、リソースを直接呼ぶテストを足す。

### 204 を返す書き込み

この章のアプリに、204 を返す書き込みは残っていない。204 を返すリソースを書くときの挙動を示す。

- 同一プロセスの鎖では、204 でも鎖は止まらない。止まるのは 400 以上である。
- 204 の body は空なので、次のリンクのテンプレート変数は row の query から埋める。書かないと変数が欠け、メソッドの既定値が黙って使われる。
- HTTP を経由する鎖では、204 に links がない。

書き込みを 303 にそろえると、この違いを row に持ち込まずに済む。

## 7. どのリンクを出すか

`Todo` の `onGet` は、完了済みの ToDo にも未完了の ToDo にも、`doCompleteTodo` と `doReopenTodo` の両方を宣言する。

```php
#[Link(rel: 'doCompleteTodo', href: 'app://self/todo-complete{?todoId}', method: 'put')]
#[Link(rel: 'doReopenTodo', href: 'app://self/todo-reopen{?todoId}', method: 'put')]
```

どれを見せるかはページのテンプレートが選ぶ（[3 章 6.5](03-alps.md#65-リンクを出すか出さないかはテンプレートが決める)）。[`templates/Page/Todos.php`](../templates/Page/Todos.php) の 53〜59 行目付近（インデントと中身の一部は略す）は、完了済みの ToDo に Reopen だけを出す。

```php
<?php if ($todo['done']): ?>
  <form method="post" action="/todo-reopen" class="doReopenTodo">
...
<?php else: ?>
  <form method="post" action="/todo-complete" class="doCompleteTodo">
```

`#[Link]` は「この状態から行ける遷移」を全部言い、テンプレートは「今のデータで出す遷移」を選ぶ。row はどちらの層の宣言を確かめるかで、置き場所が変わる。

### followable と apiOnly

ページが出さないリンクをたどる row は、`apiOnly()` に置く。

```php
public static function apiOnly(): array
{
    return [
        'User marks a todo that is already marked' => [
            'uri' => 'app://self/todo?todoId=0a85731b-741b-466b-8e2b-6553bf1da7bd#link=self:doCompleteTodo',
            'code' => 200,
            'path' => '/todo',
            'body' => ['done' => true, 'completedAt' => '2026-01-04T03:33:08Z'],
            ...
            'flow' => 'flow-user-mark-done',
        ],
    ];
}
```

完了済みの ToDo にもう一度「完了」を付ける row である。API なら 200 で、完了日時は最初のままである。ページは完了済みの ToDo に Complete ボタンを出さないので、HTML ではたどれない。

この row を `followable()` に置いて 10 章の `HtmlStoryTest` に流すと、実際に落ちる。

```
BEAR\Resource\Exception\LinkRelException: rel:doCompleteTodo uri:http://127.0.0.1:64273/todo?todoId=0a85731b-741b-466b-8e2b-6553bf1da7bd
```

[`ResourceStoryTest`](../tests/Story/ResourceStoryTest.php) と [`PersistedStoryTest`](../tests/Story/PersistedStoryTest.php) は両方の provider を読む。[`HtmlStoryTest`](../tests/Story/HtmlStoryTest.php) は `followable` だけを読む。

row を足すとき、4 章のワイヤーフレームで「ページが出す遷移」かどうかを確かめて、置き場所を決める。API の row だけが要るなら、最初から `apiOnly()` に書く。

## 確かめる

全部の row を流す。

```bash
cd examples/apps/todo
./vendor/bin/phpunit --filter ResourceStoryTest
```

```
OK (17 tests, 105 assertions)
```

17 row は、`followable()` の 16 と `apiOnly()` の 1 である。golden も 17 本ある。

```bash
ls tests/Story/golden | wc -l
```

```
      17
```

`composer test`（9 章の実 DB と HTTP の API、10 章の HTML を含む）は `OK (87 tests, 327 assertions)` になる。この章では `ResourceStoryTest` だけを見ればよい。

## つまずきやすい所

- **`UriException`**: `#link=` の query に非 ASCII の文字を直接書いた。`http_build_query()` で組む。
- **`LinkRelException` の `declared:` が空**: `onGet` に `#[Link]` を 1 つも書いていない。`method` の違うメソッド（`onPut` と `onGet`）にまたがって書いていないかも見る。リンクは、鎖が今いるメソッドの宣言から探される。
- **`JsonSchemaNotFoundException`**: `#[JsonSchema(params: ...)]` だけを書いた。応答のスキーマ（`schema:`）も要る。404 と 409 の body は応答のスキーマで検査されない。検査されるのは 200 と 201 である。
- **`MethodNotAllowedException`**: rel が指す URI にメソッドがない。`doCompleteTodo` は `app://self/todo-complete` の PUT なので、`TodoComplete::onPut` が要る。クラス名は URI のハイフン区切りを PascalCase にしたものである。
- **row が Fake の id に依存して壊れる**: Fake を作り直すと、row の id と数字（`lists.8`）が合わなくなる。row を直す。
- **golden が毎回変わる**: `FakeModule` で、現在時刻を固定し、採番を `FakeIdGenerator` に任せていない。
- **row を `apiOnly()` に移し忘れる**: 10 章で `HtmlStoryTest` が `LinkRelException` で落ちる。
- **`story-accept` を読まずに流す**: 引数なしは全部承認する。受け取った木を読んでから承認する。

## 次の章へ

この章までに、7 本の App リソースが Fake の上で動き、17 row が green になり、golden が 17 本そろった。

次の章に渡すものは 3 つある。

- row（`Stories.php`）。9 章は同じ row を実 SQLite に流す。
- `Todos`、`Todo` などの `#[Link]` の宣言。10 章の Page は同じ遷移を `<a>` と `<form>` で出す。
- 書き込みの応答の形（303 + `Location`、専用のパス）。9 章と 10 章の row が、同じ鎖をそのまま使う。

[09. SQL と実 DB](09-sql.md)へ進む。
