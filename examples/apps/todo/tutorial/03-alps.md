# 03. ALPS を書き、リソース・kata・BDR の対応表を決める

ストーリーとフローを ALPS の状態・遷移・意味に写し、その ALPS から、リソースとパス、書き込みの応答の形、使う kata、BDR の対応表を決める。

手順書では[手順 3 ALPS・kata・BDR の対応表を決める](../../../../docs/ja/story-driven.md#step-3)にあたる。

## この章で作るもの

| ファイル | 内容 |
|---|---|
| [`alps.json`](../alps.json) | 状態 3 つ、遷移 12、意味 descriptor、フロータグ |
| [`tags.html`](../tags.html) | タグ語彙（[2 章](02-flows.md)で作ったもの） |
| [`kata.md`](../kata.md) | 遷移ごとのリソースと kata、「実装の前に決めたこと」、「横断する Kata」 |

`alps.json` と `kata.md` は、完成版をコピーして中身を読む。本文に示すのは、状態の定義、遷移の `id`・`type`・`rt`・`tag` の表、`kata.md` の主な行である。意味 descriptor の `id`・`title`・`doc` と、`kata.md` の全文は本文にない。

コードはまだ書かない。この章の成果物は、次の章以降が迷わず進めるための決定の一覧になる。

## 1. 状態を決める

ストーリーが見る画面ごとに、状態を 1 つ置く。

| 状態 | 内容 |
|---|---|
| `ListIndex` | リストの一覧と、リストごとの未完了件数 |
| `TodoList` | 1 つのリストの ToDo。未完了が先、次に期日順 |
| `Todo` | 1 件の ToDo |

状態は `descriptor` で、持つ意味と出ていく遷移を `href` で並べる。

```json
{"id": "TodoList", "title": "Todo List", "doc": {"value": "Todos of one list, open ones first, then by due date."}, "descriptor": [
  {"href": "#listId"},
  {"href": "#listName"},
  {"href": "#todoId"},
  ...
  {"href": "#goTodo"},
  {"href": "#doCreateTodo"},
  ...
]},
```

全体は [`alps.json`](../alps.json) にある。意味 descriptor（`listId`、`title`、`dueDate` など）は先に並べる。`id` はそのままコードの引数名とキー名になる。`listId` なら `onGet(int $listId)` であり、body の `listId` になる。

## 2. 遷移を決める

遷移は `type` と `rt`（行き先の状態）を持つ。`id` の接頭辞は、`go` が読むだけの遷移、`do` がデータを書き換える遷移である。

```json
{"id": "doCompleteTodo", "type": "idempotent", "rt": "#Todo", "title": "Complete", "doc": {"value": "Marks done and stamps completedAt; repeating changes nothing."}, "tag": "actor-user feature-done flow-user-mark-done", "descriptor": [{"href": "#todoId"}]},
```

`type` の選び方は次のとおり。

| `type` | 意味 | このアプリの例 |
|---|---|---|
| `safe` | データを変えない | `goTodoList`、`goTodo`、`goListIndex` |
| `unsafe` | 繰り返しが同じ結果になる保証がない | `doCreateTodo`（繰り返すと 1 件増える）、`doCreateList`（2 回目は 409） |
| `idempotent` | 繰り返しても結果が同じ | `doCompleteTodo`、`doUpdateTodo`、`doDeleteTodo` |

`type` は後で HTTP メソッドとステータスを決める根拠になる。迷ったら `doc` に繰り返したときの結果を 1 文で書く。`doCompleteTodo` の "repeating changes nothing" がその例で、この一文が 7.4 節で kata と食い違う所を決める。

## 3. フロータグを付ける

遷移の `tag` は、空白区切りの 1 つの文字列。配列にすると `asd --validate` が `E011`（Tag must be a space-separated string, not an array）で報告する。

```json
"tag": "actor-user feature-todo flow-user-pick-next ..."
```

`actor-*`、`feature-*`、`flow-*` の 3 種を、[2 章](02-flows.md)で定義した語彙から選ぶ。1 つの遷移は複数のフローに属してよい。`goTodoList` は 5 つのフローに入っている。

どの語彙を使うかは、ALPS の先頭で宣言する。

```json
"link": [{"rel": "tag", "href": "tags.html"}],
```

12 の遷移の `id`、`type`、`rt`、`tag` は次のとおり。`alps.json` の遷移を、この表から組み直せる。

| `id` | `type` | `rt` | `tag` |
|---|---|---|---|
| `goListIndex` | `safe` | `#ListIndex` | `actor-user feature-list flow-user-split-lists flow-user-pick-next` |
| `doCreateList` | `unsafe` | `#TodoList` | `actor-user feature-list flow-user-split-lists` |
| `doRenameList` | `idempotent` | `#TodoList` | `actor-user feature-list flow-user-rename-list` |
| `doDeleteList` | `idempotent` | `#ListIndex` | `actor-user feature-list flow-user-delete-list` |
| `goTodoList` | `safe` | `#TodoList` | `actor-user feature-todo flow-user-write-todo flow-user-pick-next flow-user-edit-todo flow-user-mark-done flow-user-unmark-done flow-user-clean-up` |
| `goTodo` | `safe` | `#Todo` | `actor-user feature-todo flow-user-pick-next flow-user-edit-todo flow-user-mark-done flow-user-unmark-done flow-user-clean-up` |
| `doCreateTodo` | `unsafe` | `#Todo` | `actor-user feature-todo flow-user-write-todo` |
| `doUpdateTodo` | `idempotent` | `#Todo` | `actor-user feature-todo flow-user-edit-todo` |
| `doCompleteTodo` | `idempotent` | `#Todo` | `actor-user feature-done flow-user-mark-done flow-user-unmark-done` |
| `doReopenTodo` | `idempotent` | `#Todo` | `actor-user feature-done flow-user-unmark-done` |
| `doDeleteTodo` | `idempotent` | `#TodoList` | `actor-user feature-done flow-user-clean-up` |
| `doClearCompleted` | `idempotent` | `#TodoList` | `actor-user feature-done flow-user-clean-up` |

どの遷移にも `flow-*` が付く。遷移にフローが付かないのは、ストーリーが足りないしるしである。このアプリでは、リスト名の変更（`doRenameList`）と削除（`doDeleteList`）がそうだった。利用者に提案して名前を直すストーリーと消すストーリーを足し、2 つの遷移に `flow-user-rename-list` と `flow-user-delete-list` を 1 つずつ付けた（[1 章](01-stories.md#4-受け取って校正する)）。

## 4. 検査する

```bash
cd examples/apps/todo
asd --validate alps.json
```

```
✓ ALPS document is valid (0 warnings, 5 suggestions)
```

実際の出力は、5 件の `[S001]` の提案（各 2 行、URL つき）のあとに、この `✓` の行が出る。5 件の提案は `S001`（遷移に `doc` が無い）。`goListIndex` のように名前で足りる遷移なので、このアプリでは足していない。

asd の版は [README の前提](README.md#前提)のとおり 2.6.0 を使う。

### タグの綴りを検査する（W005）

`asd --validate` は、語彙に無いタグを報告しない。`flow-user-split-lists` を `flow-user-typo` に書き換えた `alps.json` でも、同じ `✓ ALPS document is valid (0 warnings, 5 suggestions)` が出る。

未定義のタグ（`W005`）を調べるには、asd の MCP サーバー（`@alps-asd/mcp`）の `validate_alps` にタグ語彙を渡す。ここでは MCP クライアントに Claude Code を使う。`alps.json` と同じディレクトリの `.mcp.json` に次の設定を置く。

```json
{"mcpServers": {"alps": {"command": "npx", "args": ["-y", "@alps-asd/mcp"]}}}
```

そのディレクトリで `claude` を起動し、`alps` サーバーの利用を許可する。`/mcp` で接続を確認してから、「`alps.json` の全文を `alps_content`、`tags.html` の絶対パスを `vocabulary` として、`alps` の `validate_alps` を実行し、警告を表示して」と入力する。

| 引数 | 値 |
|---|---|
| `alps_content` | `alps.json` の中身 |
| `vocabulary` | `tags.html` のパス |

綴りを間違えた `alps.json` を渡したとき、MCP クライアントが返す文面は次のとおり（パスは環境で変わる）。

```
✅ ALPS Validation SUCCESSFUL

**Warnings:**
- [W005] Unknown tag "flow-user-typo" (not defined in .../tags.html)

**Suggestions:** 5 items
```

正しい `alps.json` では Warnings が出ない。Warnings は `SUCCESSFUL` の下に並ぶ。`SUCCESSFUL` の表示だけで合格と読まない。W005 の行があるかを見る。

## 5. 状態と遷移を書いたあとに残る決めごと

状態と遷移を書いただけでは、決まらないことが残る。残るものは、見つかる章で 2 つに分かれる。

### この章で決めて、kata.md に残す

| 決めること | 内容 | 決めなかったときに起きたこと |
|---|---|---|
| `listName` の一意 | 見えること（Two lists cannot have the same name。変えるときも同じ）は [`stories.md`](../stories.md) の決まりにある。どう断るか（409、一意索引 `uq_lists_name`）をここで決める | 作ったリストを `byName()` で読み戻す kata の着手前チェックが、一意制約を求めた。一意の決まりはストーリー側に書く（[付録の B1](appendix-back-edges.md#b1-リスト名の一意)） |

答えは 7 節の着手前チェックで出る。どう実現するかは ALPS の `doc` に書かず、[`kata.md`](../kata.md) の「実装の前に決めたこと」と、row `User cannot create two lists with the same name`（[`Stories.php`](../tests/Story/Stories.php)）が持つ。利用者に見える決まりは `stories.md` にある。4 章より前に決める。

### 4 章のワイヤーフレームで見つかる

次の 5 つは、画面を描くまで見えない。この章では決めない。扱いは [4 章](04-wireframe.md)にある。

| 見つかること | 扱う所 |
|---|---|
| `lastPage`。`page` だけでは「次へ」を出してよいか決まらない | `alps.json` に足す |
| 空の `note`・`dueDate` は値を消す。フォームは日付欄が空なら空文字を送る | `doUpdateTodo` の `doc` に書く |
| 入口の状態（`ListIndex`） | ワイヤーフレームのヘッダーのリンクで表す |
| 一覧の 1 件の単位 | body のキー（`lists`、`todos`）を実装で決める |
| 画面の文言 | ALPS の `title` と別に、10 章のテンプレートで決める |

## 6. リソースとパスと書き込みの応答の形を決める

ALPS からリソースを決める。決める順は、状態、遷移、書き込みの応答の形である。

### 6.1 状態ごとに 1 リソース

| 状態 | リソース | パス |
|---|---|---|
| `ListIndex` | [`Lists`](../src/Resource/App/Lists.php) | `/lists` |
| `TodoList` | [`Todos`](../src/Resource/App/Todos.php) | `/todos?listId=` |
| `Todo` | [`Todo`](../src/Resource/App/Todo.php) | `/todo?todoId=` |

クラス名に `List` は使えない（PHP の予約語）。エンティティは `TodoList`、Query は `ListQueryInterface`、SQL id は `list_*` にした。ToDo の一覧の SQL id が `todo_list` になるので、リストの SQL を `todo_list_*` と付けると紛れる。

### 6.2 メソッドは ALPS の `type` から決める

| `type` | メソッド |
|---|---|
| `safe` | GET |
| `unsafe` | POST |
| `idempotent` | PUT か DELETE |

`state-transition-resource` の例は POST だが、ALPS が `idempotent` と言う `doCompleteTodo` は PUT にした。PATCH は使わない。`api-patch-partial-update` は PATCH を「Idempotent=No」と書き、`doUpdateTodo` の `idempotent` と合わない。

### 6.3 書き込みは 303 + Location で行き先を示す

PUT と DELETE は、遷移の `rt` にあたる状態へ `303 See Other` と `Location` で答える。PUT と DELETE は body が空。`#[Purge]` を付けたものだけ、消す URI の変数になる id（`todoId` か `listId`）を body に持つ。作成（POST）は `201 Created` と `Location` で、body は作った資源の id と、その親か名前を持つ（リストは `listId` と `listName`、ToDo は `todoId` と `listId`）。

[`TodoComplete::onPut()`](../src/Resource/App/TodoComplete.php) の成功側を示す。

```php
$this->todoCmd->complete($todoId, $this->now);
$this->code = Code::SEE_OTHER;
$this->headers[ResponseHeader::LOCATION] = '/todo?todoId=' . $todo->todoId;
$this->body = ['todoId' => $todoId];
```

作成は [`Lists::onPost()`](../src/Resource/App/Lists.php)。

```php
$this->code = Code::CREATED;
$this->headers[ResponseHeader::LOCATION] = '/todos?listId=' . $created->listId;
$this->body = ['listId' => $created->listId, 'listName' => $created->listName];
```

`doDeleteList` の `rt` は `#ListIndex` なので `Location: /lists`、`doDeleteTodo` の `rt` は `#TodoList` なので `/todos?listId=...`。`rt` がそのまま行き先になる。404 と 409 は body に `message` を持ち、303 にしない。

この応答の形には理由が 2 つある。

- row は、書き込みで終わってよい。たどった先の GET が結果になる。[DevTools](https://github.com/bearsunday/BEAR.DevTools) 1.9.0 以降の内部クラス `LocationFollower` が、303 と `Location` つきの 201 を、`Location` の GET で答える。プロセス内でも HTTP でも同じ。
- ページ（[10 章](10-pages.md)）のフォームは POST しか送れず、成功したら PRG（Post/Redirect/Get）で 303 を返す。API が 303 で答えれば、同じ row が API とページの両方で、同じ状態に着く。

PUT が 200 と更新後の本体を返す形だと、ページの row を流す段でリソースと row を書き直すことになる（[付録の B7](appendix-back-edges.md)）。

### 6.4 ページが POST する遷移は、専用のパスを持つ

HTML のフォームが送れるのは GET と POST だけ。ページは、PUT の遷移も POST で送る。そのパスが API のパスと違うと、同じ row の `path` が API とページで食い違う。

リスト名の変更を `PUT /todos` にすると、食い違いが起きる。ページは `POST /todos` を `doCreateTodo` に使っているので、名前の変更は別のパスに POST するしかない。すると row `User cannot rename a list to the name of another list`（409）の `path` が、API では `/todos`、ページでは別のパスになる。

そこで、ページが POST する遷移には専用のパスを 1 つずつ持たせる。409 の row を持つ `doRenameList` は `/list-rename` にする。完了・再開・完了済みの一括削除も同じ形にそろえる（[付録の B8](appendix-back-edges.md#b8-リスト名の変更のパス)）。

| 遷移 | リソース | パス | 専用のパスの理由 |
|---|---|---|---|
| `doCompleteTodo` | [`TodoComplete`](../src/Resource/App/TodoComplete.php) | `/todo-complete` | ページが POST する |
| `doReopenTodo` | [`TodoReopen`](../src/Resource/App/TodoReopen.php) | `/todo-reopen` | ページが POST する |
| `doClearCompleted` | [`TodoClear`](../src/Resource/App/TodoClear.php) | `/todo-clear` | ページが POST する |
| `doRenameList` | [`ListRename`](../src/Resource/App/ListRename.php) | `/list-rename` | 409 の row |

失敗の row が無い遷移（`doDeleteList`、`doDeleteTodo`）は、API 側のパス（`DELETE /todos`、`DELETE /todo`）のままでよい。成功すると 303 で別の状態へ移るので、`path` が一致する。ページ側は `/list-delete`、`/todo-delete` に POST する。

どの遷移を `#[Link]` で宣言するかは 8 章で扱う。ここでは、PUT・DELETE の遷移も `#[Link(method: ...)]` で宣言すると決める。row は `#link=self:doUpdateTodo` のように rel で遷移をたどり、`DeclaredMethodLinker` は `#[Link]` の `method` でたどる。

```php
#[Link(rel: 'doCompleteTodo', href: 'app://self/todo-complete{?todoId}', method: 'put')]
```

[`conventions.md`](../../../../docs/conventions.md) は、PUT と DELETE を `_links` の rel として出さないと書く。これは Kata のアプリの方針で、BEAR.Sunday の決まりではない。このアプリは、row で辿るために宣言する。

### 6.5 リンクを出すか出さないかは、テンプレートが決める

`#[Link]` はメソッドごとに静的である。だから `#[Link]` だけでは、ある状態のときだけリンクを見せることはできない。`Todo::onGet()` は、完了済みでも `doCompleteTodo` を宣言している。

App リソースが `onGet` で `body['_links'][rel]` を組めば、状態ごとのリンクを出し分けられる。ただしその `_links` は属性ではないので、属性を読む道具（row が使う `DeclaredMethodLinker`、ALPS を読む文書化の道具）には見えない。このアプリは、すべての遷移を `#[Link]` で宣言し、どれを見せるかをテンプレートに任せる。

「どのリンクを見せるか」は読み取り側の判断で、`Todo` の `done` が材料になる。完了済みなら Reopen だけを見せる、という選び方をテンプレートに置く。最終的にデータを守るのは Command 側の `WHERE` である。

この選択で、row が 2 種類になる。ページが出さないリンクをたどる row は、ページ越しでは流せない。流せる row を `followable`、流せない row を `apiOnly` と呼び、[8 章 7 節](08-stories.md#7-どのリンクを出すか)で分ける。

## 7. kata を選ぶ

遷移ごとに、リソースとメソッドが決まったので、kata を選ぶ。[Kata の索引](../../../../index.md)の Use when だけでは決まらない遷移がある。選んだ kata の「着手前チェック」（Before）と「Do not」を全部読み、答えを書き留める。

答えは [`kata.md`](../kata.md) の「実装の前に決めたこと」に残す。着手前に決めておかないと、4 章以降のどこかで戻り（[付録](appendix-back-edges.md)）になる。

### 7.1 Use when だけで選ぶと外れる例

`doCreateList` は、入力が `listName` 1 つの POST。作成の kata として Use when が合って見えるのは [`api-post-input-dto`](../../../../kata/api-post-input-dto.md)。ところが、その Use when は「入力項目が多い作成処理を、Resource method の前で DTO 化したい」で、Before の 1 項目目は次のように言う。

> 短いflat入力なら scalar parameter のままでよい

だから `doCreateList` は DTO にしない。引数は `string $listName`。`doCreateTodo` は 5 項目で省略できるものがあるので DTO（`TodoCreateInput`）にする。Use when だけを読むと、両方を DTO にしてしまう。

### 7.2 Before が決めさせたこと

| 問い（kata） | 決めたこと |
|---|---|
| リストの自然キーは何か（[`db-read-by-natural-key`](../../../../kata/db-read-by-natural-key.md)） | `listName` を一意にする。作った直後に `byName()` で読み戻す |
| ToDo の自然キーは何か | 無い。`todoId` はアプリが INSERT の前に UUID で発行する。`lastInsertId` は使わない |
| 3 状態の入力は何か（[`api-put-tristate-input`](../../../../kata/api-put-tristate-input.md)） | 省略（残す）、空（消す）、値（置き換える）を区別する DTO（`TodoUpdateInput`）。ALPS が `idempotent` なので PUT |
| 削除は何を返すか（[`api-delete-no-content`](../../../../kata/api-delete-no-content.md)） | 存在確認をして、無ければ 404 |
| 一覧のページングは（[`db-read-list-pager`](../../../../kata/db-read-list-pager.md)） | 1 ページ 20 件。範囲外の `page` は最初か最後に丸める |

`api-put-tristate-input` の 3 状態は、配列（`null`／`[]`／値）の話。`doUpdateTodo` の 3 状態はスカラーなので、この kata を「スカラーの 3 状態」の根拠にはできない。写すのは考え方だけで、コードはそのまま使えない。

[`db-read-list-pager`](../../../../kata/db-read-list-pager.md) の body は `page` `perPage` `count` `totalCount` を持つ。ALPS の `TodoList` が持つのは `page` と `lastPage` だけ。body は ALPS の語彙だけにする。

### 7.3 決めたことの一覧

「実装の前に決めたこと」の主な行を示す。

| 問い | 決めたこと |
|---|---|
| `priority` | `low` `normal` `high` の enum（`TodoPriority`）。省略時は `normal` |
| `dueDate` | 日付だけ（`YYYY-MM-DD`、JSON Schema の `format: date`）。無ければ `null` |
| `completedAt` | RFC 3339 の UTC（`format: date-time`）。未完了は `null` |
| `done` | 列を持たない。`completedAt` が `null` でなければ `true` |
| 見つからないとき | 例外を投げず、404 と `message` の body を返す |
| 一覧の並び | 未完了が先、次に期日の近い順（期日なしは後）、最後に `todoId` |
| `#[Embed]` | 使わない。body はリテラルの配列を代入する |
| link rel | ALPS の遷移の id をそのまま使う |

### 7.4 kata と ALPS が食い違うとき

[`state-transition-resource`](../../../../kata/state-transition-resource.md) の着手前チェックは、既に目標の状態なら 409 を返すと決めさせる。Do not も、同じことを言う。

> 既に目標状態の再遷移を200で成功扱いしない

ALPS の `doCompleteTodo` は `idempotent` で、"repeating changes nothing" と書く。このアプリは ALPS に従う。完了済みに `doCompleteTodo` を送っても 409 にはならない。`Location` へ 303 で答え、行き先の `Todo` が 200 で、`completedAt` は最初の値のままになる。この row は [`Stories.php`](../tests/Story/Stories.php) の `User marks a todo that is already marked`。

ALPS の `type` と `doc` はアプリの約束で、kata は実装の型にすぎない。食い違ったら ALPS を優先し、食い違った事実を `kata.md` に書く。

`api-delete-no-content` の「成功時は 204 と空 body」も、このアプリは採らない。6.3 の応答の形で、削除は 303 + Location で答える。

入力の検査（`json-schema-validation`）は、[6 章](06-json-schema.md)で扱う。

### 7.5 横断する Kata

どの遷移にもかかわる関心ごとがある。ログインと権限、CSRF、キャッシュ、失敗の見せ方、入口のページ、時刻の見せ方である。遷移ごとの kata を選んだあと、それぞれについて、使うか、作らないと決めて [`kata.md`](../kata.md) に残す。使わないものにも、使う日が来たときの kata を書いておく。

[`kata.md`](../kata.md) の「横断する Kata」は次のとおりである（リンクだけ、この章の場所に合わせて相対パスを直した）。

どの遷移にもかかわる関心ごとに、Kata を使うかどうかを決めた。使わないものは、使う日が来たときの Kata を書いておく。

| 関心 | 決めたこと |
|---|---|
| ログインと権限 | 作らない。使うのは 1 人（[stories.md](../stories.md) の「Out of scope」）。人ごとに分けるなら [`admin-session-login`](../../../../kata/admin-session-login.md) と [`resource-permission-authorization`](../../../../kata/resource-permission-authorization.md)。 |
| CSRF | 教材を短くするため、入れていない。手元の `127.0.0.1` で動かしても、同じブラウザで開いた別のサイトからフォームを送信できる。ページが POST するアプリでは、ページの POST を [`csrf-same-origin-protection`](../../../../kata/csrf-same-origin-protection.md) で守る。 |
| キャッシュ | ToDo 1 件（App の `todo` とそのページ）を [`cacheable-leaf`](../../../../kata/cacheable-leaf.md) で期限なしに保存する。一覧とリストは書き込みのたびに変わるので保存しない。完了・再開は、その ToDo を [`cache-purge`](../../../../kata/cache-purge.md) で消す。編集と削除は `Todo` 自身への書き込みなので、`#[Cacheable]` が自分の URI を消し、`#[Purge]` は要らない。一括削除とリストの削除は `todos?listId=` を消し、`#[DependsOn]` でそれに依存する、そのリストの ToDo がまとめて消える。`#[Embed]` の `_self` は依存を引き継がないので、ページは App の `todo?todoId=` への `#[DependsOn]` を宣言し、リストへの依存もそこから受け継ぐ。`todo_id` と書いた GET は別の URI として保存されるので、App の `todo` も同じ `#[DependsOn]` を宣言して一緒に消す。書き込みのあとに新しくなることは [`CacheFreshnessTest`](../tests/Story/CacheFreshnessTest.php) で確かめる。ただし、書き込みの前に DB を読んだ GET が、消したあとで古い ToDo を保存することがある（BEAR.QueryRepository 1.22.0 の限界）。その ToDo は、次に消されるまで古いまま残る。また、`prod` のコンテキストで DB を作り直しても、保存した ToDo は残る。保存先は OS の一時ディレクトリで、見本のデータの id は毎回同じなので、キャッシュも消す。 |
| 失敗の見せ方 | ToDo やリストが見つからない 404 と、名前が使われている 409 は、アプリの body の `message` を、ページが `partial/Message` でリストの一覧へのリンクと一緒に出す。入力の誤り（空の名前、空白だけの名前、必須の引数が無い POST、番号に文字）は 400、無いパスは 404 で、`QiqErrorModule` が `templates/Error.php` を描く。どちらも決まりの 1 文とリストの一覧へのリンクを出し、エラーの JSON とサーバのパスは出さない。空白だけの名前は JSON Schema の `pattern` で断る。 |
| 入口 | `/` のページは作らない（404）。最初に開くのは `/lists`。 |
| 時刻 | 保存と API は UTC（API は RFC 3339）。ページは日本の時刻で分まで出し、`<time datetime>` には UTC の値を残す。期日は日付だけなので変換しない。 |

利用者に聞くのは、[1 章](01-stories.md#4-受け取って校正する)の 8 つ目の観点（使う人と数、ログイン、共有・公開、お金、法律・個人情報）である。このアプリは個人用で、ログインは要件にない。キャッシュ、失敗の見せ方、入口、時刻については既定を決めて `kata.md` に書いた。

CSRF 対策で見るのは、利用者の数ではなく POST の送信元である。手元の `127.0.0.1` だけで動かしても、同じブラウザで開いた別のサイトからフォームを送信できる。ログインがなくても、書き込みページでは同一オリジンからの送信かを検証する。

## 8. BDR の対応表を作る

[BDR パターン](https://github.com/ray-di/Ray.MediaQuery/blob/1.x/BDR_PATTERN-ja.md)は、読み取りの側（状態ごとに読む SQL）と書き込みの側（遷移に対する Command）を分ける。ALPS から表を作ると、SQL とテストの対象が決まる。

表は [`kata.md`](../kata.md) の「BDR の対応表」に置く。表の前に、エンティティとテーブルの形が要る。ALPS の意味 descriptor から決める。

- エンティティ: `TodoList(listId, listName, openCount)`、`Todo(todoId, listId, title, note, dueDate, priority, done, completedAt)`
- テーブル: `lists(id, name UNIQUE)`、`todos(id, list_id FK, title, note, due_date, priority, completed_at)`

テーブルの定義は [`Version20260115000001.php`](../var/db/migrations/Version20260115000001.php)。`lists.name` に一意索引 `uq_lists_name`、`todos.list_id` に外部キー `fk_todos_list`。

### 読み取り側（状態 → 読む SQL）

| 状態 | 読む SQL（Query のメソッド → SQL id） | 持つ値 |
|---|---|---|
| `ListIndex` | `ListQueryInterface::list()` → `list_list` | リストごとに `listId` `listName` `openCount`（`completed_at IS NULL` の件数） |
| `TodoList` | `ListQueryInterface::item()` → `list_item`、`TodoQueryInterface::list()` → `todo_list` | リストの名前、ToDo の一覧（未完了が先・期日順）、`page` |
| `Todo` | `TodoQueryInterface::item()` → `todo_item` | 1 件の全項目。`done` は `completed_at` から導く |
| （状態ではない） | `ListQueryInterface::byName()` → `list_by_name` | `doCreateList` の後に id を読み戻す |

### 書き込み側（遷移 → Command と、DB が守る不変条件）

| 遷移 | Command → SQL id | DB が守ること | 繰り返したとき |
|---|---|---|---|
| `doCreateList` | `ListCommandInterface::add()` → `list_add` | `name` が一意（`uq_lists_name`） | 409 |
| `doRenameList` | `ListCommandInterface::update()` → `list_update` | `name` が一意 | 同じ名前なら同じ結果 |
| `doDeleteList` | `ListCommandInterface::delete()` → `list_delete` | `todos` の外部キー。`list_delete.sql` が ToDo を先に消す | 404 |
| `doCreateTodo` | `TodoCommandInterface::add()` → `todo_add` | `list_id` が実在する（外部キー） | ToDo がもう 1 件できる |
| `doUpdateTodo` | `TodoCommandInterface::update()` → `todo_update` | 無し | 同じ結果 |
| `doCompleteTodo` | `TodoCommandInterface::complete()` → `todo_complete` | `WHERE completed_at IS NULL`。完了日時を上書きしない | `completedAt` は最初の値のまま |
| `doReopenTodo` | `TodoCommandInterface::reopen()` → `todo_reopen` | `WHERE completed_at IS NOT NULL` | 同じ結果 |
| `doDeleteTodo` | `TodoCommandInterface::delete()` → `todo_delete` | 無し | 404 |
| `doClearCompleted` | `TodoCommandInterface::clear()` → `todo_clear` | `WHERE list_id = :listId AND completed_at IS NOT NULL` | 0 件でも成功 |

不変条件の例として、[`todo_complete.sql`](../var/db/sql/todo_complete.sql)。

```sql
UPDATE todos SET completed_at = :completedAt WHERE id = :todoId AND completed_at IS NULL
```

読み取りの後に別の要求が完了させていても、この `WHERE` が上書きを止める。リソースは先に `item()` で存在を確かめ、見つからなければ 404 を返す。

## 確かめる

```bash
cd examples/apps/todo
asd --validate alps.json
```

```
✓ ALPS document is valid (0 warnings, 5 suggestions)
```

タグ語彙の検査は、`validate_alps` に `alps_content` と `vocabulary` を渡し、`[W005]` の行が無いことを見る。

あわせて、手元で次を確かめる。

- 遷移の `rt` が、すべて状態の `id` を指している。
- 遷移の `tag` が、すべて `tags.html` の `id` にある。
- `doRenameList` など、ページが POST する遷移に専用のパスがある。
- `kata.md` の「実装の前に決めたこと」に、選んだ kata の着手前チェックの答えが全部ある。
- `kata.md` の「BDR の対応表」に、状態を変えるすべての遷移がある。
- `kata.md` の「横断する Kata」に、ログインと権限・CSRF・キャッシュ・失敗の見せ方・入口・時刻の答えがある。
- どの遷移にも `flow-*` が付いている。付かない遷移があれば、ストーリーが足りない（[1 章](01-stories.md#4-受け取って校正する)）。

## つまずきやすい所

- `tag` を配列で書くと、`asd --validate` が `E011` で報告する。空白区切りの 1 つの文字列にする。
- `asd --validate` が通っても、タグの綴りは検査されていない。W005 は MCP の `validate_alps` に語彙を渡したときだけ出る。
- Use when だけで kata を選ぶと、1 項目の入力まで DTO にしてしまう。Before を先に読む。
- kata の Do not と ALPS が食い違ったら、ALPS を優先する。黙って kata に合わせると、ALPS の `type` と実装が離れる。
- 「PUT は 200 で更新後の本体を返す」で始めると、ページと row を流す 10 章で、書き込みの応答をすべて直すことになる。

## 次の章へ

次の章（[4 章 セマンティックワイヤーフレーム](04-wireframe.md)）に渡すもの。

- 状態 3 つ、遷移 12、フロータグを持つ `alps.json`
- リソースとパス、書き込みの応答の形
- `kata.md`（遷移ごとの kata と、実装の前に決めたこと）
- `kata.md` の BDR の対応表（SQL id の一覧）
