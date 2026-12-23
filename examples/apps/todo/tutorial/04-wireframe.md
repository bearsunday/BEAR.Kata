# 04. セマンティックワイヤーフレーム

ALPS から HTML の mock を作り、画面に要る情報が ALPS に揃っているかを、スキーマと row を書く前に確かめる。

手順書では[手順 4 ワイヤーフレームを作る](../../../../docs/ja/story-driven.md#step-4)にあたる。

## この章で作るもの

| ファイル | 内容 |
|---|---|
| [`mock/html/listindex.html`](../mock/html/listindex.html) | 状態 `ListIndex` のページ |
| [`mock/html/todolist.html`](../mock/html/todolist.html), [`todolist-empty.html`](../mock/html/todolist-empty.html) | 状態 `TodoList` のページ。ToDo があるときと、空のとき |
| [`mock/html/todo.html`](../mock/html/todo.html), [`todo-open.html`](../mock/html/todo-open.html) | 状態 `Todo` のページ。終わったものと、終わっていないもの |
| [`mock/css/level1.css`](../mock/css/level1.css), [`level2.css`](../mock/css/level2.css), [`level3.css`](../mock/css/level3.css) | 忠実度の 3 段階 |
| [`mock/api/*.json`](../mock/api/todolist.json) | 状態ごとの HAL+JSON の見本 |
| [`mock/i18n/labels.json`](../mock/i18n/labels.json) | ALPS の id と `title` の対応 |
| [`mock/mock-switch`](../mock/mock-switch) | CSS の段階を切り替えるスクリプト |
| [`mock/mock-check`](../mock/mock-check) | ALPS にあるものが、全部画面に出ているかを数えるスクリプト |

`mock/` は、本文の手順でスキルが生成する。生成できないときは、完成版の `mock/` をコピーする。`lastPage` の descriptor と `doUpdateTodo` の `doc` の変更は、完成版の `alps.json` に入っている。

## 1. なぜ ALPS の直後に作るか

row は、画面に何が要るか（ページ送りの「次へ」を出してよいか、など）までは決めない。

画面を描けば、欠けは row を書くより前に見つかる。row とリソースのあとに描くと、`lastPage` の追加や期日を外す扱いの変更のような欠けが、スキーマとリソースと row を書いたあとで見つかる。

そこでこの章を ALPS の直後に置く。次の章以降は、この章で直した ALPS を前提にする。

## 2. mock を作る

mock は、Claude Code のスキル（`alps-to-mock`）で `alps.json` から生成する。生成の規則は、alps-skills プラグインの `skills/alps-to-mock/SKILL.md` にある。

Claude Code にプラグインを入れて、スキルに依頼する。

```text
alps.json から mock/ にモックを生成して
```

出力は `html/`、`css/`、`api/`、`i18n/labels.json`、`mock-switch`、`mock-check`。この章の「作るもの」の表は、この出力にあたる。このアプリの mock も、この規則で作った。

規則の中心は 1 つ。HTML の `class` は、すべて ALPS の descriptor id にする。見た目のための class は書かない。

- 状態 1 つにつき HTML を 1 枚作る（`ListIndex`、`TodoList`、`Todo`）。
- 安全な遷移は `<a>`、安全でない遷移と冪等な遷移は `<form>` にする。
- `title` 属性には ALPS の `title` を入れる。メニューの文字は、行き先の状態の `title` にする（`goListIndex` なら "My Lists"）。
- 大事なものから順に書く。ALPS は順番を決めないので、ここで決める。
- 仮の文字は使わず、実際の言葉で書く。項目には、ありそうな値を 1 つずつ入れる。
- 見た目は CSS だけで変える。

`class` がすべて ALPS の id であることは、機械的に確かめられる。mock から class を集め、`alps.json` の id と突き合わせる。

```bash
cd examples/apps/todo
classes() { for f in mock/html/*.html; do grep -o 'class="[^"]*"' $f; done \
  | sed 's/class="//;s/"//' | tr ' ' '\n' | sort -u; }
comm -23 <(classes) <(jq -r '.alps.descriptor[].id' alps.json | sort -u) | wc -l
classes | wc -l
```

```text
       0
      27
```

27 個の class のうち、ALPS に無いものは 0 個。

逆の向き、ALPS にあるものが全部画面に出ているかは、`mock-check` で数える。Chrome で全部の画面を開き、状態ごとに ALPS と突き合わせる。

```bash
mock/mock-check alps.json mock/html/*.html
```

```text
state                   ALPS    shown    field   hidden  missing
ListIndex                  6        5        0        1        0
TodoList                  29       21        0        8        0
Todo                      21       15        0        6        0
total                     56       41        0       15        0

hidden: listId todoId
not the same on every page of a state:
  mock/html/todolist-empty.html has no todoId done goTodo doCompleteTodo doReopenTodo
  mock/html/todolist-empty.html has only a field for title dueDate priority
  mock/html/todo-open.html has no completedAt doReopenTodo
  mock/html/todo.html has no doCompleteTodo
OK, if the lists above are intended
```

`OK` の上の一覧は、意図どおりかを自分で読む。隠したのは番号だけで、画面によって違う項目は、空のリストと、終わった・終わっていないの違いである。空のリストに題名の値は無く、ToDo を足すフォームの入力欄だけがある。`todo-open.html` を作る前は、`doCompleteTodo` が `MISSING` になった。`todo.html` は終わった ToDo を描いていて、「Complete」のボタンがどの画面にも無かった。

`todolist.html` の一覧部分はこうなる（[`mock/html/todolist.html`](../mock/html/todolist.html)）。

```html
<li>
  <span class="todoId" hidden>d447aebc-2c14-4666-9879-41d2f4d6914a</span>
  <span class="done">open</span>
  <a href="todo.html" class="goTodo" title="Open a todo"><span class="title">Send the estimate</span></a>
  <time class="dueDate" datetime="2026-01-05">2026-01-05</time>
  <span class="priority">normal</span>
  <form method="get" action="todo.html" class="doCompleteTodo">
    <input type="hidden" name="todoId" value="d447aebc-2c14-4666-9879-41d2f4d6914a" class="todoId">
    <button type="submit" title="Complete">Complete</button>
  </form>
</li>
```

`goTodo` は遷移、`title` `dueDate` `priority` は意味の descriptor、`doCompleteTodo` は書き込みの遷移。3 つの層が同じ属性で並ぶ。

### フォームは `method="get"`

mock のフォームは全部 `method="get"` で、`action` は遷移先の `.html` にしてある。静的ファイルとして開けるようにするためで、押すと遷移先のページが開くだけで何も変わらない。書き込みの種類は class 名（`doCompleteTodo`）が持つ。

実物では POST に変わる。変わる点は[10 章](10-pages.md)で扱う。

## 3. 忠実度を 3 段階で切り替える

3 つの CSS は、同じ HTML に別の見た目を当てる。

| 段階 | 用途 |
|---|---|
| `level1.css` | 読めるだけの最小限 |
| `level2.css` | ワイヤーフレーム。画面にあるものを全部、大事な順に、ALPS の id 付きで出す |
| `level3.css` | 本番の見た目 |

切り替えは `mock-switch` が、各 HTML の `<link>` の `levelN.css` を書き換えて行う。

```bash
cd examples/apps/todo
./mock/mock-switch 1 mock
./mock/mock-switch 2 mock
```

```text
Switched 5 files to level1.css
Switched 5 files to level2.css
```

**情報は level2 で、見た目は level3 で確かめる。** level3 は、利用者が level2 の画面を承認してから、データの入った画面を見て作る（[5 章](05-fake-data.md)）。このアプリの [`level3.css`](../mock/css/level3.css) も、選択子は要素と ALPS の id だけで、HTML には手を入れていない。

### level2 は配置を決めない

[`level2.css`](../mock/css/level2.css) は、どのアプリでも同じものを使う。全部を 1 列に並べ、文字の大きさもそろえるので、大事さを示すのは上からの順番だけになる。空の要素（`<span class="title"></span>`）は、id を書いた灰色の棒で描く。中身がまだ決まっていない印である。

入力欄には CSS で文字を添えられないので、id は `<label>` に出す。そのための規則を、ファイルの末尾に `alps.json` から作って足してある。`alps.json` の項目を変えたら作り直す。

## 4. level2 で何を見るか

ワイヤーフレームで見るのは、見た目ではなく、要るものが全部あるか、大事な順に並んでいるか、そして ALPS の欠けと曖昧さ。このアプリで見つかったものを、直す先で分ける。

### ALPS に戻したもの

**`lastPage` が無い。** `TodoList` のページ送りを描くと、`page` だけでは「次へ」を出してよいか決まらない。意味 descriptor `lastPage` を足し、`TodoList` に入れた。

```html
<nav>
  <span class="page">1</span> / <span class="lastPage">2</span>
  <a href="todolist.html?page=2" class="goTodoList" title="Open a list">Next</a>
</nav>
```

mock の API 見本にも入っている（[`mock/api/todolist.json`](../mock/api/todolist.json)）。`lastPage` は 5 章の Fake データと 6 章のスキーマに、最初から含める。

**日付の入力は空文字を送る。** `<input type="date">` は、空のとき空文字を送る。フォームは全項目を必ず送る。だから「送らなかった項目は元のまま。`null` で外す」という扱いは、フォームから成り立たない。

このアプリでは、`doUpdateTodo` の `doc` を次のように書いた（[`alps.json`](../alps.json)）。

```json
"doc": {"value": "Omitted fields keep their value; an empty note or dueDate removes it."}
```

外すときは、フォームが空文字を送る。入力スキーマ（[`var/json_validate/todo_update.json`](../var/json_validate/todo_update.json)）は、`null`・空文字・日付のどれも許す。

```json
"dueDate": {"anyOf": [{"type": "null"}, {"enum": [""]}, {"type": "string", "format": "date"}]},
```

### ALPS に無く、書くか決める必要があったもの

次の 4 つは、ALPS が言えないことを mock が補った箇所。補ったものを、ALPS に足すか、テンプレートで決めるかで分ける。

| 見つかったこと | 扱い |
|---|---|
| 入口の状態が宣言されていない。mock スキルは `index.html` を求める | ALPS に言う語彙が無い。このアプリは `listindex.html` を事実上の入口にし、`index.html` は作らない |
| `doCompleteTodo` と `doReopenTodo` が `TodoList` にも `Todo` にも両方ある。実際に出すのは `done` に応じて片方だけ | ALPS は「状態にある遷移」しか言えない。出し分けはテンプレートで決める（10 章） |
| 一覧の「繰り返す単位」が ALPS に無い。`listId` `listName` `openCount` は 1 件分で、状態はその集まり | `<ul><li>` と、API の JSON のキー（`lists` `todos`）は mock が決めた。キーは ALPS の id ではない |
| `done` が 2 つの役を兼ねる。表示では真偽、`goTodoList` の入力では 3 値の絞り込み（指定なし / 0 / 1） | 入力欄にせず、`goTodoList` のリンクを 3 本（All / Open / Done）にした |

出し分けは ALPS に戻さない。`#[Link]` だけでは状態ごとに出し分けられず、このアプリは遷移をすべて `#[Link]` で宣言してテンプレートが選ぶ。理由は [3 章 6.5](03-alps.md#65-リンクを出すか出さないかはテンプレートが決める)にある。

### ラベルと ALPS の `title`

`mock/i18n/labels.json` は ALPS の id と label の対応表で、値は ALPS の `title` と同じになっている。

```json
"done": "Done Flag",
"openCount": "Open Todo Count",
"title": "Todo Title",
"goTodoList": "Open a list"
```

`title` は開発者の語で、画面の文言ではない。リンクの文言が `Open a list` では、どの一覧か分からない。データは日本語で `title` は英語、という混在もある。

画面の文言を `labels.json` から取るなら、`title` とは別に、人が直す段が要る。このアプリは、10 章のテンプレートで文言を自分で決めた。

### 入力の種類は入力スキーマから引く

mock の入力欄の種類は、ALPS の `doc` の散文から決めた。

| descriptor | 入力欄 | 根拠 |
|---|---|---|
| `title` | `<input type="text" required>` | 必須 |
| `note` | `<textarea>` | 複数行 |
| `dueDate` | `<input type="date">` | `doc` が "Date only" |
| `priority` | `<select>` low / normal / high、既定 normal | `doc` が "low, normal or high." |

`doc` の散文は機械が読めない。同じ内容を、入力 JSON Schema が機械的に持っている（`format: date`、`enum`、`required`）。**入力欄の種類と必須は、ALPS ではなく入力スキーマから引く。** 6 章でスキーマを作ったあとは、mock の入力欄をスキーマと見比べる。

### `mock/api` と Fake データの関係

`mock/api/*.json` は、ALPS の形を見るための見本。値は 3 件に間引いてある。5 章の Fake データはここから作らない。Fake データは [`bin/gen-fake.php`](../bin/gen-fake.php) が作る。

## 確かめる

```bash
cd examples/apps/todo
ls mock/html
./mock/mock-switch 2 mock
```

```text
listindex.html
todo-open.html
todo.html
todolist-empty.html
todolist.html
Switched 5 files to level2.css
```

ブラウザで `mock/html/listindex.html` を開く。次を見る。

- 画面に出る id が、すべて `alps.json` にある。
- 状態の遷移（`goTodoList` `goTodo` など）を、リンクで辿れる。
- 画面に要る値で、ALPS に無いものが無い。

## つまずきやすい所

- **class に見た目の名前を足したくなる。** 足さない。level3 の CSS は、`.TodoList .title` のように ALPS の id を選択子にする。
- **ワイヤーフレームで配置を直したくなる。** `level2.css` は変えない。並びが違うなら HTML の順を直し、配置は level3 で決める。
- **フォームを押しても何も起きない。** `method="get"` で遷移先を開くだけ。実物は 10 章で POST にする。
- **ワイヤーフレームで row の欠けまで見つかると期待する。** ワイヤーフレームは画面に要る情報の欠けを見つけ、row は読み戻しと失敗時の応答の欠けを見つける。両方要る。

## 次の章へ

ワイヤーフレームから、ALPS の修正（`lastPage`、空文字で外す扱い）が済んだ。次の章へ渡すもの。

- 修正済みの [`alps.json`](../alps.json)
- `mock/html/`。5 章で Fake データの値を入れ、利用者に見せる
- ページ送りが見える 21 件以上のリストと、全部完了のリストが要る、という根拠

[05. Fake データ](05-fake-data.md)へ進む。
