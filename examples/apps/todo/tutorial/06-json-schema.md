# 06. JSON Schema

Fake データを観察して状態ごとの応答スキーマを作り、入力のスキーマを手で書く。

手順書では[手順 6 JSON Schema を作る](../../../../docs/ja/story-driven.md#step-6)にあたる。

## この章で作るもの

| ファイル | 内容 | 作り方 |
|---|---|---|
| [`bin/gen-schemas.php`](../bin/gen-schemas.php) | 応答スキーマと観察記録を作るスクリプト | 手書き |
| [`var/json_schema/listIndex.json`](../var/json_schema/listIndex.json) | 状態 `ListIndex` の応答 | 生成 |
| [`var/json_schema/todoList.json`](../var/json_schema/todoList.json) | 状態 `TodoList` の応答 | 生成 |
| [`var/json_schema/todo.json`](../var/json_schema/todo.json) | 状態 `Todo` の応答 | 生成 |
| [`var/fake/observations.md`](../var/fake/observations.md) | 観察した長さと null の数 | 生成 |
| [`var/json_schema/list.json`](../var/json_schema/list.json) | 状態ではない応答（リストを書く操作が返す body） | 手書き |
| [`var/json_schema/todoRef.json`](../var/json_schema/todoRef.json) | 状態ではない応答（ToDo を書く操作が返す body） | 手書き |
| [`var/json_validate/list_create.json`](../var/json_validate/list_create.json) ほか 3 本 | 入力スキーマ | 手書き |

`bin/gen-schemas.php`、`var/json_schema/list.json`、`todoRef.json`、入力スキーマ 4 本は、完成版をコピーして中身を読む。本文に全文があるのは `todo_create.json` だけである。応答スキーマ 3 本と `observations.md` は、`php bin/gen-schemas.php` が作る。

kata は [`json-schema-generated`](../../../../kata/json-schema-generated.md) と [`json-schema-validation`](../../../../kata/json-schema-validation.md) を使う。

この時点では、まだリソースが無い。スキーマが正しいかどうかは、8 章でリソースに付けて初めて確かめられる。この章で確かめるのは、スキーマが JSON として読めることと、生成が決定的なことまでである。3 節・5 節・7 節の出力は、リソースができたあとに 7 節の `probe.php` で再現できる。

## 1. 観察で決まるものと、手で書くもの

「Fake を観察してスキーマを作る」と書くと、全部が観察から導かれるように読める。観察だけで決まるのは 2 つである。null を許すかは、観察の結果が Fake データに入れた行に左右される。

| 観察から決まる | 手で書く |
|---|---|
| 文字列の `maxLength` | `type`（`string`、`integer`、`boolean`） |
| 整数の `minimum` | null を許すか（`["string", "null"]`）。観察の対象だが、null の行を入れる判断は手で下す |
| | `enum`（`priority`） |
| | `format`（`date`、`date-time`）と `pattern`（`todoId`） |
| | `required` |
| | 配列の `maxItems`（1 ページ 20 件） |

[`bin/gen-schemas.php`](../bin/gen-schemas.php) は、手で書く部分をスクリプトの中に宣言として持つ。

```php
const PRIORITIES = ['low', 'normal', 'high'];
const UUID = '^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$';
```

```php
$dueDate = ['type' => ['string', 'null'], 'description' => 'Due date; null when the todo has no deadline', 'format' => 'date'];
$priority = ['type' => 'string', 'description' => 'Priority', 'enum' => PRIORITIES];
```

観察する部分は `str()` に集めてある。

```php
function str(array $rows, string $key, string $description): array
{
    $lengths = lengths($rows, $key);
    $nullable = nulls($rows, $key) > 0;

    return [
        'type' => $nullable ? ['string', 'null'] : 'string',
        'description' => $description,
        // The shortest value seen says only that the field is never empty; the lower bound an input schema allows is 1
        'minLength' => min(1, min($lengths)),
        'maxLength' => ceilToNice(max($lengths)),
    ];
}
```

`nullable` は観察で決めている。ただし、5 章で `note` と `dueDate` に null の行を意図して入れたから、観察で null が出る。Fake データにその行が無ければ、スキーマは null を許さない形で生成される。null を許すかは観察の対象だが、Fake データに null の行を入れる判断は手で下す。

観察の結果は `var/fake/observations.md` に残る。

```text
## todo (50 rows)
- `title`: min_len=2 max_len=18 nulls=0
- `note`: min_len=4 max_len=18 nulls=13
- `dueDate`: min_len=10 max_len=10 nulls=15
- `completedAt`: min_len=20 max_len=20 nulls=32
```

観察した最大長 18 は、`ceilToNice()` で 50 に切り上がる。50 を超えるなら 100、200 と進む。Fake の 50 行で見えた最大値を、そのまま上限にしない。

## 2. 状態ごとに 1 ファイル

ALPS の状態 1 つに応答スキーマ 1 つを対応させる。状態の名前がそのままファイル名になる。

| 状態 | スキーマ | 見本 |
|---|---|---|
| `ListIndex` | `listIndex.json` | `var/fake/listIndex.json` |
| `TodoList` | `todoList.json` | `var/fake/todoList.json` |
| `Todo` | `todo.json` | `var/fake/todo.json`（表 `todo.jsonl` の行に `done` を足した 1 件） |

項目名は ALPS の descriptor の id（`listId`、`listName`、`todoId`）で、Fake のキーと同じである。リソースの body のキーもこの名前にするので、スキーマ・Fake・body が 1 つの語彙で揃う。

生成したら、`required` を見る。`todoList.json` の ToDo 1 件は 5 項目を必須にする。

```json
"required": ["todoId", "title", "dueDate", "priority", "done"]
```

`dueDate` は null でも必須である。「項目が無い」と「期日が無い」を区別するためで、キーは常に出し、値を null にする。

## 3. minLength は入力と揃える

観察した最小長は、入力が許す下限と一致するとは限らない。`title` は観察で最小 2 文字だった。入力のスキーマは 1 文字の題名を許す。

観察した最小長をそのまま `minLength` にすると、応答の `title` が `minLength: 2` になる。1 文字の題名を作る入力は通るが、読み戻すと応答の検査で落ちる。`todo.json` の `title` の `minLength` を一時的に 2 にして 7 節の `probe.php` を実行すると、次のようになる。

```text
create title=a => 201 {"todoId":"00000000-0000-4000-8000-000000000001","listId":2}
read it back => BEAR\Resource\Exception\JsonSchemaResponseException: [title] Must be at least 2 characters long; by .../todo/var/json_schema/todo.json
```

（`probe.php` は、`title` が `"a"` の ToDo を作り、`GET app://self/todo` で読み戻す。実験のあと、`todo.json` は元に戻す。）

最小長は Fake データの偏りで決まる値で、入力が許す下限とは別である。そこで `str()` は観察値を使わず、`min(1, 観察した最小長)` にした。空文字は応答に出さない、とだけ決める。

| 項目 | 入力スキーマ | 応答スキーマ |
|---|---|---|
| `title` | `minLength: 1`、`maxLength: 50`、`pattern: "\\S"` | `minLength: 1`、`maxLength: 50` |
| `listName` | `minLength: 1`、`maxLength: 50`、`pattern: "\\S"` | `minLength: 1`、`maxLength: 50` |
| `note` | `maxLength: 50`（空文字は「消す」） | `["string", "null"]`、`minLength: 1`、`maxLength: 50` |

`maxLength` は入力も応答も 50 に揃えてある。入力で通る長さが、応答で落ちることは無い。

## 4. 入力のスキーマ

入力のスキーマは生成しない。ALPS が持つのは項目の名前までで、必須かどうか、長さ、形式は持たない。名前は ALPS の descriptor から取り、残りは決める。

[`var/json_validate/todo_create.json`](../var/json_validate/todo_create.json) は、ToDo の作成に使う。

```json
{
  "$schema": "https://json-schema.org/draft/2020-12/schema",
  "title": "doCreateTodo",
  "description": "Input for POST app://self/todos. priority defaults to normal. An empty note or dueDate means none.",
  "type": "object",
  "required": ["listId", "title"],
  "properties": {
    "listId": {"type": "integer", "minimum": 1},
    "title": {"type": "string", "minLength": 1, "maxLength": 50, "pattern": "\\S"},
    "note": {"type": ["string", "null"], "maxLength": 50},
    "dueDate": {"anyOf": [{"type": "null"}, {"enum": [""]}, {"type": "string", "format": "date"}]},
    "priority": {"type": "string", "enum": ["low", "normal", "high"]}
  }
}
```

決めたことは次のとおり。

- 必須は、無いと処理できないもの。ToDo の作成では `listId` と `title`。
- 名前と題名は、空白だけの文字列も断る。`minLength: 1` は空白だけの文字列を通すので、`"pattern": "\\S"`（空白でない文字を 1 つは含む）を足す。
- 長さの上限は、応答のスキーマの上限（50）に合わせる。
- `priority` を省くと `normal` になる。入力側の既定値は、リソースの入力クラスが持つ。

4 本の入力スキーマと、それを使う遷移を対応させる。

| ファイル | 遷移 | 必須 |
|---|---|---|
| `list_create.json` | `doCreateList`（`POST /lists`） | `listName` |
| `list_update.json` | `doRenameList`（`PUT /list-rename`） | `listId`、`listName` |
| `todo_create.json` | `doCreateTodo`（`POST /todos`） | `listId`、`title` |
| `todo_update.json` | `doUpdateTodo`（`PUT /todo`） | `todoId` |

パスは 3 章で決めたものである。`todo_update.json` は、省いた項目が元の値を保つので、`todoId` 以外を必須にしない。

## 5. 空文字の扱い

HTML のフォームは、空欄を空文字として送る。API が null を送る形と、フォームが空文字を送る形の両方を、入力のスキーマが通す必要がある。

`todo_create.json` の `dueDate` がその形である。

```json
"dueDate": {"anyOf": [{"type": "null"}, {"enum": [""]}, {"type": "string", "format": "date"}]}
```

null、空文字、日付の 3 つを許す。`format: date` は存在しない日付を落とす。

空文字の枝は `enum` で書く。`bear/resource ^1.37` は justinrainbow/json-schema 5.3 も許し、5.x は `const` を知らない。知らないキーワードだけの枝は何でも通すので、`{"const": ""}` と書くと `anyOf` が `not-a-date` も通す。5.3.0 で確かめた。

空文字は、入力クラスが null に直す。[`TodoCreateInput`](../src/Input/TodoCreateInput.php) の抜粋である。

```php
$this->note = $note === '' ? null : $note;
$this->dueDate = $dueDate === '' ? null : $dueDate;
```

更新では、空文字が「消す」、null が「送らなかった」を意味する。[`TodoUpdateInput`](../src/Input/TodoUpdateInput.php) の docblock がこの扱いを書く。

> A null field was not sent and keeps its value; an empty note or dueDate removes it.

`probe.php` は、空欄のフォームと同じ入力（`note` と `dueDate` が空文字）も流す。

```text
create title=a => 201 {"todoId":"00000000-0000-4000-8000-000000000001","listId":2}
read it back => 200 {"todoId":"00000000-0000-4000-8000-000000000001","listId":2,"title":"a","note":null,"dueDate":null,"priority":"normal","done":false,"completedAt":null}
create title="" => BEAR\Resource\Exception\JsonSchemaRequestException: [title] Must be at least 1 characters long; [title] Does not match the regex pattern \S; by .../todo/var/json_validate/todo_create.json
```

空の `note` は読み戻すと `null` になる。応答の `note` は `minLength: 1` なので、空文字が応答に出ないことも、このスキーマが守っている。

## 6. 状態ではない応答のスキーマ

状態でない応答にもスキーマが要る。作成の 201 の body がそれである。

このアプリの書き込みは、遷移先の状態へ 303 と `Location` で答える（3 章）。作成だけが 201 と `Location` で答え、body に作ったものの ID を返す。この body は ALPS の状態ではないので、生成の対象にならない。手で書く。

この 2 本は、作成の 201 だけに付くわけではない。同じスキーマを、303 で答える PUT にも付ける。[`ListRename`](../src/Resource/App/ListRename.php) は `list.json`、[`Todo`](../src/Resource/App/Todo.php) の `onPut` は `todoRef.json` を使う。303 の body は検査されない（7 節）が、書く操作が返す形の宣言として揃えてある。

[`var/json_schema/todoRef.json`](../var/json_schema/todoRef.json) は、ToDo の作成が返す body である。

```json
"required": ["todoId", "listId"],
"properties": {
    "todoId": {"type": "string", "pattern": "^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$"},
    "listId": {"type": "integer", "minimum": 1}
}
```

[`var/json_schema/list.json`](../var/json_schema/list.json) は、リストの作成が返す body（`listId` と `listName`）である。

状態そのものは、`Location` の先の GET が返す。201 の body は、その GET を呼ぶための ID だけを持てばよい。

## 7. スキーマが検査する範囲

`#[JsonSchema]` の使い方を確かめる。リソースは 8 章で書くので、この節は完成したアプリのリソースを使う。アプリのルートに `probe.php` を置き、`php probe.php` で実行する。実験が終わったら削除する。

```php
<?php

declare(strict_types=1);

use BEAR\Dev\Story\StoryResource;

require __DIR__ . '/vendor/autoload.php';

$resource = StoryResource::create('MyVendor\Todo', 'test-hal-api-app');
$try = static function (string $label, callable $call): void {
    try {
        $ro = $call();
        echo $label, ' => ', $ro->code, ' ', json_encode($ro->body, JSON_UNESCAPED_UNICODE), "\n";
    } catch (Throwable $e) {
        echo $label, ' => ', $e::class, ': ', $e->getMessage(), "\n";
    }
};

$try('create title=a', static fn () => $resource->post('app://self/todos', ['listId' => 2, 'title' => 'a', 'note' => '', 'dueDate' => '']));
$try('read it back', static fn () => $resource->get('app://self/todo', ['todoId' => '00000000-0000-4000-8000-000000000001']));
$try('create title=""', static fn () => $resource->post('app://self/todos', ['listId' => 2, 'title' => '']));
$try('create listName=""', static fn () => $resource->post('app://self/lists', ['listName' => '']));
$try('create 51 chars', static fn () => $resource->post('app://self/lists', ['listName' => str_repeat('a', 51)]));
$try('create listName=Study', static fn () => $resource->post('app://self/lists', ['listName' => 'Study']));
$try('create duplicate', static fn () => $resource->post('app://self/lists', ['listName' => 'Work']));
```

変更しないリソースでの出力は次のとおり。`.../` は、アプリのディレクトリまでのパスを省いた印である。

```text
create title=a => 201 {"todoId":"00000000-0000-4000-8000-000000000001","listId":2}
read it back => 200 {"todoId":"00000000-0000-4000-8000-000000000001","listId":2,"title":"a","note":null,"dueDate":null,"priority":"normal","done":false,"completedAt":null}
create title="" => BEAR\Resource\Exception\JsonSchemaRequestException: [title] Must be at least 1 characters long; [title] Does not match the regex pattern \S; by .../todo/var/json_validate/todo_create.json
create listName="" => BEAR\Resource\Exception\JsonSchemaRequestException: [listName] Must be at least 1 characters long; [listName] Does not match the regex pattern \S; by .../todo/var/json_validate/list_create.json
create 51 chars => BEAR\Resource\Exception\JsonSchemaRequestException: [listName] Must be at most 50 characters long; by .../todo/var/json_validate/list_create.json
create listName=Study => 201 {"listId":9,"listName":"Study"}
create duplicate => 409 {"message":"List name is already used","listName":"Work"}
```

以下は、リソースの属性やスキーマを一時的に書き換えて、同じスクリプトを実行した結果である。実験のあとは元に戻す。

### `params:` だけでは動かない

`params:`（入力）を付けるときは、`schema:`（応答）も要る。`Lists::onPost` から `schema:` を外して、`probe.php` を実行すると、`create listName=Study` の行が次のようになる。

```php
#[JsonSchema(params: 'list_create.json')]
public function onPost(string $listName): static
```

```text
create listName=Study => BEAR\Resource\Exception\JsonSchemaNotFoundException: .../todo/var/json_schema/
```

201 を返したとき、応答の検査が `var/json_schema/` というディレクトリをスキーマとして探して落ちる。`vendor/bear/resource` の `JsonSchemaInterceptor` は、`schema` が空だと、リソースのクラスファイルと同名の `.json`（古い形式）を探す。それも無ければ、`schemaDir` に空のファイル名をつないだものをスキーマとして読もうとして落ちる。

例外が出るのは、応答が検査される場合だけである。次に述べるとおり、検査は 200 と 201 に限られる。`schema:` を外したまま、409 を返す行は通る。

```text
create duplicate => 409 {"message":"List name is already used","listName":"Work"}
```

そのため、`params:` だけで書いたメソッドは、成功の応答が 200 か 201 に変わるまで気づかれない。303 を返す書き込みにも、[`ListRename`](../src/Resource/App/ListRename.php) のように `schema:` を付けてある。

### 応答の検査は 200 と 201 だけ

`JsonSchemaInterceptor::invoke()` は、応答の検査を次の条件で呼ぶ。

```php
if ($ro->code === 200 || $ro->code === 201) {
    $this->validateResponse($ro, $jsonSchema);
}
```

303、404、409 の body は検査されない。404 と 409 の body は `message` を持ち、状態のスキーマには合わない。検査されないので、この形で返せる。

逆に、`schema:` を付けても、303 や 404 の body の形は固定されない。エラーの body の形は、スキーマではなく story の row で固定する（8 章）。

### 入力の検査

入力は、`params:` を付けたメソッドの呼び出し前に検査される。`probe.php` の `list_create.json` への入力は、次のように止まる。

```text
create listName="" => BEAR\Resource\Exception\JsonSchemaRequestException: [listName] Must be at least 1 characters long; [listName] Does not match the regex pattern \S; by .../todo/var/json_validate/list_create.json
create 51 chars => BEAR\Resource\Exception\JsonSchemaRequestException: [listName] Must be at most 50 characters long; by .../todo/var/json_validate/list_create.json
```

### 検査の失敗は row にならない

入力の違反は `JsonSchemaRequestException`、応答の違反は `JsonSchemaResponseException` として、`->post()` の呼び出しから例外が出る。`code` を持つ応答にならない。

story の row は、`code`・`path`・`body` を期待する。例外では row を書けない。入力の違反や応答の違反は、row ではなく PHPUnit の通常のテストで確かめる。

`params:` を外すと、入力は検査されない。`schema:` だけを残すと（`#[JsonSchema('list.json')]`）、空の名前が入力で止まらず、リストが作られ、応答の検査で初めて落ちた。

```text
create listName="" => BEAR\Resource\Exception\JsonSchemaResponseException: [listName] Must be at least 1 characters long; by .../todo/var/json_schema/list.json
```

この例外は、データを書いたあとに出る。入力の検査があれば、書く前に止まる。

## 確かめる

`bin/gen-schemas.php` は素の PHP で動く。composer プロジェクトは、次の 7 章で作る。

```bash
cd examples/apps/todo
php bin/gen-schemas.php
```

```text
listIndex.json
todoList.json
todo.json
```

```bash
git status --short var
```

何も出なければ（終了コードは 0 のまま）、生成物がリポジトリのファイルと同じである。生成は決定的で、Fake を変えなければ差分は出ない。

9 本のスキーマが JSON として読めることを確かめる。

```bash
for f in var/json_schema/*.json var/json_validate/*.json; do
  php -r 'json_decode(file_get_contents($argv[1]), false, 512, JSON_THROW_ON_ERROR); echo "ok ", $argv[1], "\n";' "$f"
done
```

```text
ok var/json_schema/list.json
ok var/json_schema/listIndex.json
ok var/json_schema/todo.json
ok var/json_schema/todoList.json
ok var/json_schema/todoRef.json
ok var/json_validate/list_create.json
ok var/json_validate/list_update.json
ok var/json_validate/todo_create.json
ok var/json_validate/todo_update.json
```

## つまずきやすい所

- **観察した最小長をそのまま `minLength` にする。** 1 文字の入力が通り、読み戻しで応答の検査に落ちる。`minLength` は入力が許す下限に合わせる。
- **`params:` だけを書く。** 成功の応答が 200 か 201 になった時点で `JsonSchemaNotFoundException` になる。`schema:` を必ず組にする。
- **404 や 409 の body にスキーマが効くと思う。** 検査されるのは 200 と 201 だけである。
- **フォームの空文字を入力のスキーマで落とす。** 空欄の `note` と `dueDate` は空文字で届く。通したうえで、入力クラスが null に直す。
- **入力のスキーマが違反したとき、400 の row が書けると思う。** 例外になる。PHPUnit の通常のテストで確かめる。

## 次の章へ

次の章へ渡すもの。

- `var/json_schema/` の応答スキーマ 5 本。8 章で `#[JsonSchema]` の `schema:` に指定する。
- `var/json_validate/` の入力スキーマ 4 本。`params:` に指定する。
- 空文字は「消す」、null は「送らなかった」という扱い。入力クラスが実装する。

[07. 骨組み](07-skeleton.md)へ進む。
