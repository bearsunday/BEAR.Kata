# 05. Fake データ

ALPS の語彙で、何度作っても同じ代表データを生成する。

手順書では[手順 5 Fake データを作る](../../../../docs/ja/story-driven.md#step-5)にあたる。

## この章で作るもの

| ファイル | 内容 |
|---|---|
| [`bin/gen-fake.php`](../bin/gen-fake.php) | データを作るスクリプト |
| [`var/fake/list.json`](../var/fake/list.json) | エンティティ「リスト」の表（8 行） |
| [`var/fake/todo.json`](../var/fake/todo.json) | エンティティ「ToDo」の表（50 行） |
| [`var/fake/listIndex.json`](../var/fake/listIndex.json) | 状態 `ListIndex` の応答の見本 |
| [`var/fake/todoList.json`](../var/fake/todoList.json) | 状態 `TodoList` の応答の見本 |

コピーするのは `bin/gen-fake.php` だけである。`var/fake/` の 4 ファイルは、これを実行すると生成される。

[`semantic-fake-data`](../../../../kata/semantic-fake-data.md) の `mt_srand(42)` の形に従う。

`bin/gen-fake.php` は 119 行ある。この章は要点だけを抜き出す。次の「確かめる」の md5 は題名の候補、`note`、優先度、ループまで全部に依存するので、手で書き直さず、ファイルをそのままコピーする。`composer fake` が同じスクリプトを走らせる。

## 1. 件数ではなく、要る行を決める

「各エンティティ 50 行ほど」と決めても、このアプリには合わない。1 人の利用者がリストを 50 個持つことは無い。数より、どの行が要るかで決める。

要る行は、4 章の画面とストーリーから出る。

| 要る行 | 理由 | このアプリでの行 |
|---|---|---|
| 20 件を超えるリスト | `page` と `lastPage` が 2 ページ目を持つ | 「仕事」24 件 |
| ToDo が 0 件のリスト | 空の一覧。`openCount` が 0 | 「いつかやる」「アイデア」 |
| 全部完了のリスト | 「空」と「全部完了」の区別。`doClearCompleted` の題材 | 「引っ越し」2 件 |
| `note` が null、`dueDate` が null | 値が無い行の表示と入力 | どちらも一部の行 |
| 完了と未完了の両方 | `done` の両方の値 | 全体に混ぜる |

結果は、リスト 8 個、ToDo 50 個になった。

```bash
cd examples/apps/todo
php bin/gen-fake.php
```

```text
lists=8 todos=50
```

リストごとの内訳を、生成した `var/fake/todo.json` から数える。

```bash
php -r '$t=json_decode(file_get_contents("var/fake/todo.json"),true);
$l=json_decode(file_get_contents("var/fake/list.json"),true);
foreach($l as $x){$n=0;$o=0;foreach($t as $r){if($r["listId"]===$x["listId"]){$n++;$o+=$r["completedAt"]===null;}}
echo $x["listId"]," ",$x["listName"]," 全部=$n 未完了=$o\n";}'
```

```text
1 仕事 全部=24 未完了=18
2 私用 全部=9 未完了=7
3 買い物 全部=7 未完了=2
4 読書 全部=5 未完了=2
5 旅行の準備 全部=3 未完了=3
6 引っ越し 全部=2 未完了=0
7 いつかやる 全部=0 未完了=0
8 アイデア 全部=0 未完了=0
```

`note` が null の ToDo は 13 行、`dueDate` が null の ToDo は 15 行ある。

リストの定義は、名前、ToDo の件数、題名の候補の 3 つ組で書く（[`bin/gen-fake.php`](../bin/gen-fake.php)）。

```php
$listDefs = [
    ['仕事', 24, ['見積もりを送る', '週報を書く', '請求書を確認する', ...]],
    ...
    ['引っ越し', 2, ['転出届を出す', '段ボールを片付ける']],
    ['いつかやる', 0, []],
    ['アイデア', 0, []],
];
```

件数が題名の候補より多いときは、`（2回目）` を足して題名を作る。

全部完了のリストは、乱数に任せず、名前で決める。

```php
// Every todo of 引っ越し is done, so the list has todos and openCount 0.
$isDone = $name === '引っ越し' || mt_rand(1, 10) <= 3;
```

乱数に任せると、要る行が出るかどうかが乱数の種次第になる。

## 2. 決定的にする

何度作っても同じ出力にするには、乱数と「今日」の両方を固定する。

```php
mt_srand(42);

const TODAY = '2026-01-15';
const PER_PAGE = 20;
```

`mt_srand(42)` だけでは足りない。期日を「今日から何日」で作ると、実行した日で出力が変わる。`TODAY` を固定の日付にして、そこからの日数で作る。

```php
$dueOffset = mt_rand(-10, 30);
...
'dueDate' => $hasDue ? date('Y-m-d', strtotime(TODAY . " {$dueOffset} days")) : null,
```

`todoId` も、`random_bytes` ではなく、乱数の種を固定した `mt_rand` で作る。`random_bytes` は決定的でない。

```php
$uuid = static fn (): string => sprintf(
    '%04x%04x-%04x-4%03x-%04x-%04x%04x%04x',
    mt_rand(0, 0xffff),
    ...
```

## 3. フィールド名は ALPS の id

`list.json` の `listId` `listName`、`todo.json` の `todoId` `title` `note` `dueDate` `priority` は、ALPS の descriptor id と同じ綴りにする。

```json
{
    "todoId": "d447aebc-2c14-4666-9879-41d2f4d6914a",
    "listId": 1,
    "title": "見積もりを送る",
    ...
}
```

BEAR.Kata 本体の fake は主キーを `id` と書く。それは本体の ALPS が `id` だから。このアプリの ALPS は `listId` と `todoId` なので、そちらに合わせる。

`todo.json` の `completedAt` は、ALPS の意味 descriptor `completedAt` に対応する。`done` という列は持たない（次の節）。

## 4. 計算で出る値は焼き込まない

`openCount` と `done` は、書き込みで変わる値。データに焼き込むと、`doCompleteTodo` のあとで嘘になる。

- `todo.json` に `done` 列は無い。完了は `completedAt` が null かどうかで表す。
- `list.json` に `openCount` は無い。

読むたびに数えるのは、`FakeSqlQuery` の役目になる。テストの [`FakeSqlQuery`](../tests/Fake/FakeSqlQuery.php) は、`list.json` と `todo.json` をメモリ上の表として読み、未完了の ToDo を数えて返す。

```php
private function toList(array $list): TodoList
{
    $open = array_filter(
        $this->todos,
        static fn (array $t): bool => $t['listId'] === $list['listId'] && $t['completedAt'] === null,
    );

    return new TodoList($list['listId'], $list['listName'], count($open));
}
```

`FakeSqlQuery` を作るのは[7 章](07-skeleton.md)。この章では、データが計算値を持たないことだけを決める。

一方、`listIndex.json` と `todoList.json` は応答の見本として、計算済みの値を持つ。

```json
{ "listId": 1, "listName": "仕事", "openCount": 18 }
```

見本は 6 章でスキーマの形を観察するために使う。`FakeSqlQuery` が返す値の出所ではない。読み出しの元になるのは、表の 2 ファイルだけ。

## 5. ファイル名の付け方

`var/fake/<状態>.json` という規則では、このアプリは名前が紛らわしい。

| ファイル | 中身 |
|---|---|
| `list.json` | エンティティ「リスト」の表 |
| `todo.json` | エンティティ「ToDo」の表 |
| `listIndex.json` | 状態 `ListIndex` の見本 |
| `todoList.json` | 状態 `TodoList` の見本（1 つのリストの ToDo の一覧） |

`todoList.json` は「ToDo のリスト」であって、エンティティ「リスト」の表ではない。取り違えやすいので、表は小文字 1 語（`list.json`）、状態の見本は状態名を lowerCamelCase にしたもの（`listIndex.json`）と覚える。

## 確かめる

2 回作って、4 ファイルが同じことを確かめる。タイムゾーンを変えても同じになる。

```bash
cd examples/apps/todo
TZ=Asia/Tokyo php bin/gen-fake.php && md5 -q var/fake/list.json var/fake/todo.json var/fake/listIndex.json var/fake/todoList.json
TZ=UTC php bin/gen-fake.php && md5 -q var/fake/list.json var/fake/todo.json var/fake/listIndex.json var/fake/todoList.json
```

```text
lists=8 todos=50
0a828c3f03e6fdfed52cfe747e7f57d6
4568d4aeca5a58c28ec4390fef450c18
41099a6c74d05eef46e8d7c2e396e7f4
323ae873d7c2b7442f8dd1c340d336a3
lists=8 todos=50
0a828c3f03e6fdfed52cfe747e7f57d6
4568d4aeca5a58c28ec4390fef450c18
41099a6c74d05eef46e8d7c2e396e7f4
323ae873d7c2b7442f8dd1c340d336a3
```

（Linux では `md5sum` を使う。）`git status` に差分が出なければ、リポジトリにあるファイルと同じ。

## つまずきやすい所

- **「今日」を固定し忘れる。** `mt_srand` だけで安心すると、翌日に `dueDate` が変わって差分が出る。
- **`openCount` や `done` をデータに足したくなる。** 書き込みのあとで嘘になる。数えるのは `FakeSqlQuery`。
- **`list.json` と `todoList.json` を取り違える。** 前者は表、後者は応答の見本。
- **件数だけ合わせて、要る行を落とす。** 50 行あっても、20 件を超えるリストが無ければ、ページ送りの row は書けない。

## 次の章へ

次の章へ渡すもの。

- `var/fake/list.json` と `var/fake/todo.json`。7 章の `FakeSqlQuery` と、9 章の seed の入力になる。
- `listIndex.json` と `todoList.json`。6 章でスキーマの形を観察する。
- フィールド名は ALPS の id と同じなので、スキーマの項目名と一致する。

[06. JSON Schema](06-json-schema.md)へ進む。
