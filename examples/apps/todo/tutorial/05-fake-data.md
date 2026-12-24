# 05. Fake データ

ALPS の語彙で、何度作っても同じ代表データを生成する。その値を 4 章の画面に入れ、利用者に見せて承認してもらう。

手順書では[手順 5 Fake データを作る](../../../../docs/ja/story-driven.md#step-5)にあたる。

## この章で作るもの

| ファイル | 内容 |
|---|---|
| [`bin/gen-fake.php`](../bin/gen-fake.php) | データを作るスクリプト |
| [`var/fake/list.jsonl`](../var/fake/list.jsonl) | エンティティ「リスト」の表（8 行、1 行に 1 行データ） |
| [`var/fake/todo.jsonl`](../var/fake/todo.jsonl) | エンティティ「ToDo」の表（50 行、1 行に 1 行データ） |
| [`var/fake/listIndex.json`](../var/fake/listIndex.json) | 状態 `ListIndex` の応答の見本 |
| [`var/fake/todoList.json`](../var/fake/todoList.json) | 状態 `TodoList` の応答の見本 |
| `var/fake/list.json`、`todo.json`、`todoRef.json` | 同名のスキーマの応答の見本（`list.json` はリスト 1 件、`todo.json` は ToDo 1 件、`todoRef.json` は書き込みの応答） |

`.jsonl` は表の行（`FakeSqlQuery` と seed が読む）、`.json` は応答の見本（スキーマの検査に使う）。見本は `var/json_schema/<名>.json` と同じ名前で、`list.jsonl` と `list.json` のように並ぶ。`done` は表に無く、見本の `todo.json` では `completedAt` から出す。

コピーするのは `bin/gen-fake.php` だけである。`var/fake/` の 7 ファイルは、これを実行すると生成される。

[`semantic-fake-data`](../../../../kata/semantic-fake-data.md) の `mt_srand(42)` の形に従う。

`bin/gen-fake.php` は 141 行ある。この章は要点だけを抜き出す。次の「確かめる」の md5 は題名の候補、`note`、優先度、ループまで全部に依存するので、手で書き直さず、ファイルをそのままコピーする。`composer fake` が同じスクリプトを走らせる。

## 1. 件数ではなく、要る行を決める

「各エンティティ 50 行ほど」と決めても、このアプリには合わない。1 人の利用者がリストを 50 個持つことは無い。数より、どの行が要るかで決める。

要る行は、4 章の画面とストーリーから出る。

| 要る行 | 理由 | このアプリでの行 |
|---|---|---|
| 20 件を超えるリスト | `page` と `lastPage` が 2 ページ目を持つ | 「Work」24 件 |
| ToDo が 0 件のリスト | 空の一覧。`openCount` が 0 | 「Someday」「Ideas」 |
| 全部完了のリスト | 「空」と「全部完了」の区別。`doClearCompleted` の題材 | 「Moving」2 件 |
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

リストごとの内訳を、生成した `var/fake/todo.jsonl` から数える。

```bash
php -r '$rows=fn($f)=>array_map(fn($s)=>json_decode($s,true),file($f,FILE_IGNORE_NEW_LINES));
$t=$rows("var/fake/todo.jsonl");
$l=$rows("var/fake/list.jsonl");
foreach($l as $x){$n=0;$o=0;foreach($t as $r){if($r["listId"]===$x["listId"]){$n++;$o+=$r["completedAt"]===null;}}
echo $x["listId"]," ",$x["listName"]," 全部=$n 未完了=$o\n";}'
```

```text
1 Work 全部=24 未完了=18
2 Personal 全部=9 未完了=7
3 Shopping 全部=7 未完了=2
4 Reading 全部=5 未完了=2
5 Trip prep 全部=3 未完了=3
6 Moving 全部=2 未完了=0
7 Someday 全部=0 未完了=0
8 Ideas 全部=0 未完了=0
```

`note` が null の ToDo は 13 行、`dueDate` が null の ToDo は 15 行ある。

リストの定義は、名前、ToDo の件数、題名の候補の 3 つ組で書く（[`bin/gen-fake.php`](../bin/gen-fake.php)）。

```php
$listDefs = [
    ['Work', 24, ['Send the estimate', 'Write the weekly report', 'Check the invoice', ...]],
    ...
    ['Moving', 2, ['File the change of address', 'Clear out the boxes']],
    ['Someday', 0, []],
    ['Ideas', 0, []],
];
```

件数が題名の候補より多いときは、` (2)` を足して題名を作る。

全部完了のリストは、乱数に任せず、名前で決める。

```php
// Every todo of Moving is done, so the list has todos and openCount 0.
$isDone = $name === 'Moving' || mt_rand(1, 10) <= 3;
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

`list.jsonl` の `listId` `listName`、`todo.jsonl` の `todoId` `title` `note` `dueDate` `priority` は、ALPS の descriptor id と同じ綴りにする。

```json
{
    "todoId": "d447aebc-2c14-4666-9879-41d2f4d6914a",
    "listId": 1,
    "title": "Send the estimate",
    ...
}
```

BEAR.Kata 本体の fake は主キーを `id` と書く。それは本体の ALPS が `id` だから。このアプリの ALPS は `listId` と `todoId` なので、そちらに合わせる。

`todo.jsonl` の `completedAt` は、ALPS の意味 descriptor `completedAt` に対応する。`done` という列は持たない（次の節）。

## 4. 計算で出る値は焼き込まない

`openCount` と `done` は、書き込みで変わる値。データに焼き込むと、`doCompleteTodo` のあとで嘘になる。

- `todo.jsonl` に `done` 列は無い。完了は `completedAt` が null かどうかで表す。
- `list.jsonl` に `openCount` は無い。

読むたびに数えるのは、`FakeSqlQuery` の役目になる。テストの [`FakeSqlQuery`](../tests/Fake/FakeSqlQuery.php) は、`list.jsonl` と `todo.jsonl` をメモリ上の表として読み、未完了の ToDo を数えて返す。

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
{ "listId": 1, "listName": "Work", "openCount": 18 }
```

見本は 6 章でスキーマの形を観察するために使う。`FakeSqlQuery` が返す値の出所ではない。読み出しの元になるのは、表の 2 ファイルだけ。

## 5. ファイル名の付け方

表は `var/fake/<エンティティ>.jsonl`、応答の見本は `var/fake/<スキーマ名>.json` という規則である。このアプリは名前が紛らわしい。

| ファイル | 中身 |
|---|---|
| `list.jsonl` | エンティティ「リスト」の表 |
| `todo.jsonl` | エンティティ「ToDo」の表 |
| `listIndex.json` | 状態 `ListIndex` の見本 |
| `todoList.json` | 状態 `TodoList` の見本（1 つのリストの ToDo の一覧） |
| `list.json`、`todo.json` | スキーマ `list.json`、`todo.json` の見本（表と同じ名前で、1 件の応答） |

`todoList.json` は「ToDo のリスト」であって、エンティティ「リスト」の表ではない。取り違えやすいので、表は小文字 1 語（`list.jsonl`）、状態の見本は状態名を lowerCamelCase にしたもの（`listIndex.json`）と覚える。

## 6. 画面に見本の値を入れる

4 章の `mock/html/` に出る値を、見本の値にそろえる。一覧の画面には、見本の行を全部（1 ページ分）並べる。1 ページの件数を利用者に見せ、10 章でできた画面とスクリーンショットをそのまま見比べるためである。

| 画面 | 見本 | 出す行 |
|---|---|---|
| [`listindex.html`](../mock/html/listindex.html) | `listIndex.json` | 8 件すべて。「Work」18、「Personal」7、全部完了の「Moving」0 など |
| [`todolist.html`](../mock/html/todolist.html) | `todoList.json` | 「Work」の 1 ページ目の 20 件（終わっていないもの 18、終わったもの 2）。題名・期日・優先度は見本の行の値 |
| [`todolist-empty.html`](../mock/html/todolist-empty.html) | `list.jsonl` の「Someday」 | ToDo の無いリスト。一覧は空で、ページは 1 / 1 |
| [`todo-open.html`](../mock/html/todo-open.html)、[`todo.html`](../mock/html/todo.html) | `todo.jsonl` の、同じ `todoId` の行 | 終わっていない「Send the estimate」と、終わった「Book a meeting room (2)」。メモと完了日時は、一覧の見本には無い |

見本に無い値を画面に書かない。画面に入れたい値が見本に無いなら、`bin/gen-fake.php` に行を足す。

## 確かめる

2 回作って、7 ファイルが同じことを確かめる。タイムゾーンを変えても同じになる。見本がスキーマに通ることは、composer プロジェクトができる 7 章で確かめる。

```bash
cd examples/apps/todo
TZ=Asia/Tokyo php bin/gen-fake.php && md5 -q var/fake/list.jsonl var/fake/todo.jsonl var/fake/listIndex.json var/fake/todoList.json var/fake/list.json var/fake/todo.json var/fake/todoRef.json
TZ=UTC php bin/gen-fake.php && md5 -q var/fake/list.jsonl var/fake/todo.jsonl var/fake/listIndex.json var/fake/todoList.json var/fake/list.json var/fake/todo.json var/fake/todoRef.json
```

```text
lists=8 todos=50
1d77751287767705045a62370568764b
9e83358320e3f511e21c619fbd19749d
385a3084bd18a04ba0bf8c51ef859761
379af8d604ac1fe015b349ad742941fd
309f87ab7b7199cad9e5e6d18d45706f
9693c05339256b3d12c0f2d983b15390
457239e55d1d44904b14bc2f8e95445a
lists=8 todos=50
1d77751287767705045a62370568764b
9e83358320e3f511e21c619fbd19749d
385a3084bd18a04ba0bf8c51ef859761
379af8d604ac1fe015b349ad742941fd
309f87ab7b7199cad9e5e6d18d45706f
9693c05339256b3d12c0f2d983b15390
457239e55d1d44904b14bc2f8e95445a
```

（Linux では `md5sum` を使う。）`git status` に差分が出なければ、リポジトリにあるファイルと同じ。

## 利用者に画面を見せる

値を入れた `mock/html/*.html` の、全部の画面のスクリーンショットを撮って、利用者に見せる。利用者がデータを最初に目にする時である。配置、大きさ、色も、ここで確かめてもらう。一覧が空の画面も見せる。「こんな画面ではない」と言われたら、1 章に戻る。

`mock/html/` はワイヤーフレームの `level2.css` を読み、各要素に ALPS の名前を出す（4 章）。そのまま撮ると名前が写るので、ラベルの無い `level3.css` に差し替えた一時コピーを `mock/html/` の中に作って撮り（相対パスの CSS が変わらない）、撮ったら消す。mock にだけある `<footer>` の行も、一時コピーから消す。途中で止まって一時コピーが残っても、次に流したときに最初の行で消える。

```bash
CHROME=${CHROME_PATH:-"/Applications/Google Chrome.app/Contents/MacOS/Google Chrome"}
rm -rf mock/preview mock/html/_level3-*.html && mkdir -p mock/preview
for f in mock/html/*.html; do
  n=$(basename "$f" .html)
  sed -e 's#\.\./css/level2\.css#../css/level3.css#' -e '/<footer>/d' "$f" > "mock/html/_level3-$n.html"
  "$CHROME" --headless=new --screenshot="mock/preview/$n.png" --window-size=1000,2400 \
    "file://$PWD/mock/html/_level3-$n.html"
done
mock/mock-check alps.json mock/html/_level3-*.html   # OK
rm mock/html/_level3-*.html
comm -3 <(ls mock/html | sed 's/\.html$//') <(ls mock/preview | sed 's/\.png$//')   # 出力なし
```

Chrome の場所は `CHROME_PATH` で変えられる（Linux なら `google-chrome` など）。最後の `comm` が画面の名前を出したら、その画面は撮れていない。承認に出す前に撮り直す。`mock-check` は、`level3.css` が隠した項目を見つける。撮った画像を開いて、ページの下が切れていないことも確かめる。切れていたら `--window-size` の高さを上げる。

承認されたら、見せたスクリーンショットを `mock/preview/` から `mock/approved/` に移す。できあがった画面は、最後にこれと見比べる（手順書の[手順 10](../../../../docs/ja/story-driven.md#step-10)）。`mock/approved/` はコミットしない（`.gitignore` の `/mock/approved/`）。スキーマ、骨組み、リソースは、この承認のあとに作る。

## つまずきやすい所

- **「今日」を固定し忘れる。** `mt_srand` だけで安心すると、翌日に `dueDate` が変わって差分が出る。
- **`openCount` や `done` をデータに足したくなる。** 書き込みのあとで嘘になる。数えるのは `FakeSqlQuery`。
- **`list.jsonl` と `todoList.json` を取り違える。** 前者は表、後者は応答の見本。
- **件数だけ合わせて、要る行を落とす。** 50 行あっても、20 件を超えるリストが無ければ、ページ送りの row は書けない。

## 次の章へ

次の章へ渡すもの。

- `var/fake/list.jsonl` と `var/fake/todo.jsonl`。7 章の `FakeSqlQuery` と、9 章の seed の入力になる。
- `listIndex.json` と `todoList.json`。6 章でスキーマの形を観察する。
- フィールド名は ALPS の id と同じなので、スキーマの項目名と一致する。
- 利用者が承認したスクリーンショット（`mock/approved/`、コミットしない）。

[06. JSON Schema](06-json-schema.md)へ進む。
