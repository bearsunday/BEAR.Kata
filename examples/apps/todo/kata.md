# ToDo（`todo`） — 遷移と Kata

[alps.json](alps.json) の遷移を、どの [Kata](../../../index.md) で実装するかの対応。

| 遷移 | リソース | Kata |
|---|---|---|
| `goListIndex` | `GET app://self/lists` | [`api-get-hal-resource`](../../../kata/api-get-hal-resource.md) [`hal-link`](../../../kata/hal-link.md) |
| `doCreateList` | `POST app://self/lists` | [`db-command-write`](../../../kata/db-command-write.md) [`db-read-by-natural-key`](../../../kata/db-read-by-natural-key.md) [`json-schema-validation`](../../../kata/json-schema-validation.md) |
| `doRenameList` | `PUT app://self/list-rename` | [`db-command-write`](../../../kata/db-command-write.md) [`db-read-by-natural-key`](../../../kata/db-read-by-natural-key.md) [`not-found-response`](../../../kata/not-found-response.md) [`json-schema-validation`](../../../kata/json-schema-validation.md) |
| `doDeleteList` | `DELETE app://self/todos` | [`api-delete-no-content`](../../../kata/api-delete-no-content.md) [`not-found-response`](../../../kata/not-found-response.md) [`cache-purge`](../../../kata/cache-purge.md) |
| `goTodoList` | `GET app://self/todos` | [`db-read-list-pager`](../../../kata/db-read-list-pager.md) [`db-entity-factory`](../../../kata/db-entity-factory.md) [`db-read-one-entity`](../../../kata/db-read-one-entity.md) [`not-found-response`](../../../kata/not-found-response.md) [`hal-link`](../../../kata/hal-link.md) |
| `doCreateTodo` | `POST app://self/todos` | [`api-post-input-dto`](../../../kata/api-post-input-dto.md) [`json-schema-validation`](../../../kata/json-schema-validation.md) [`db-command-write`](../../../kata/db-command-write.md) [`not-found-response`](../../../kata/not-found-response.md) |
| `goTodo` | `GET app://self/todo` | [`api-get-hal-resource`](../../../kata/api-get-hal-resource.md) [`db-read-one-entity`](../../../kata/db-read-one-entity.md) [`db-entity-factory`](../../../kata/db-entity-factory.md) [`not-found-response`](../../../kata/not-found-response.md) [`hal-link`](../../../kata/hal-link.md) [`cacheable-leaf`](../../../kata/cacheable-leaf.md) |
| `doUpdateTodo` | `PUT app://self/todo` | [`api-put-tristate-input`](../../../kata/api-put-tristate-input.md) [`json-schema-validation`](../../../kata/json-schema-validation.md) [`not-found-response`](../../../kata/not-found-response.md) |
| `doCompleteTodo` `doReopenTodo` | `PUT app://self/todo-complete` `PUT app://self/todo-reopen` | [`state-transition-resource`](../../../kata/state-transition-resource.md) [`not-found-response`](../../../kata/not-found-response.md) [`cache-purge`](../../../kata/cache-purge.md) |
| `doDeleteTodo` | `DELETE app://self/todo` | [`api-delete-no-content`](../../../kata/api-delete-no-content.md) [`not-found-response`](../../../kata/not-found-response.md) |
| `doClearCompleted` | `DELETE app://self/todo-clear` | [`api-delete-no-content`](../../../kata/api-delete-no-content.md) [`db-command-write`](../../../kata/db-command-write.md) [`not-found-response`](../../../kata/not-found-response.md) [`cache-purge`](../../../kata/cache-purge.md) |

どの遷移にも共通して使う Kata: [`semantic-fake-data`](../../../kata/semantic-fake-data.md)、[`json-schema-generated`](../../../kata/json-schema-generated.md)、[`fake-sql-query`](../../../kata/fake-sql-query.md)、[`alps-reference-integrity`](../../../kata/alps-reference-integrity.md)。HTML のページは [`page-resource-list`](../../../kata/page-resource-list.md)、[`page-resource-qiq-detail`](../../../kata/page-resource-qiq-detail.md)、[`admin-prg-form`](../../../kata/admin-prg-form.md)。

## 実装の前に決めたこと

選んだ Kata の「着手前チェック」が問うことへの答え。

| 問い | 決めたこと |
|---|---|
| リストの自然キー | `listName` を一意にする（`lists.name` の一意索引 `uq_lists_name`）。作った直後のリストは `byName()` で読み戻す。別のリストと同じ名前で作る・変えると 409。 |
| ToDo の自然キー | 無い。`todoId` はアプリが INSERT の前に発行する文字列（UUID）にする。作成の応答は `201` と `Location` で、読み戻しは `Location` の GET（`item()`）に任せる。`lastInsertId` は使わない。 |
| `doCreateList` の入力 | `listName` の 1 項目なのでスカラー引数。DTO にしない。 |
| `doCreateTodo` の入力 | 5 項目で省略できる項目があるので DTO（`TodoCreateInput`）。 |
| `doUpdateTodo` の入力 | 省略・空・値の 3 通りを区別する DTO（`TodoUpdateInput`）。送らなかった項目は元のまま、`note` と `dueDate` は空文字で外す（`null` は「送らなかった」と同じ）。ALPS が idempotent なので PUT。PATCH は使わない。 |
| `priority` | `low`・`normal`・`high` の enum（`TodoPriority`）。省略時は `normal`。 |
| `dueDate` | 日付だけ（`YYYY-MM-DD`、JSON Schema の `format: date`）。無ければ `null`。 |
| `completedAt` | RFC 3339 の UTC（`format: date-time`）。未完了は `null`。 |
| `done` | 列を持たない。`completedAt` が `null` でなければ `true`。 |
| 完了・未完了に戻す | フィールドの編集（PUT `todo`）と分け、遷移ごとのリソースにする。ALPS が idempotent なので PUT。繰り返しても 409 にせず、`Location` へ 303 で答え、行き先の `todo` が 200 を返す（ALPS の doc に従う。Kata は 409）。完了済みへの繰り返しは完了日時を上書きしない。 |
| 見つからないとき | 例外を投げず、404 と `message` の body を返す。 |
| 削除 | あれば 303 と `Location`（リストの削除は `/lists`、ToDo の削除と `doClearCompleted` は `/todos?listId=`）、無ければ 404。204 は使わない（Kata は 204）。`doClearCompleted` は完了した ToDo が 0 件でも 303。 |
| リストの削除と ToDo | 外部キーは CASCADE にしない。`list_delete.sql` が ToDo、リストの順に 2 文で消す。Fake も同じ結果にする。 |
| 一覧の並び | 未完了が先、次に期日の近い順（期日なしは後）、最後に `todoId`。 |
| ページング | 1 ページ 20 件で固定。範囲外の `page` は最初か最後のページに丸める。body は `page` と `lastPage` を持つ。 |
| 書き込みの応答 | PUT と DELETE は遷移の `rt` の状態へ `303` と `Location`、body は空。`#[Purge]` を付けたものだけ、消す URI の変数になる id（`todoId` か `listId`）を body に持つ。作成（POST）は `201` と `Location` で、body は作った資源の id と、その親か名前（リストは `listId` と `listName`、ToDo は `todoId` と `listId`）。404 と 409 は `message` を持つ body。 |
| 専用のパス | ページが POST する遷移は専用のパスを持つ。`doRenameList` は `/list-rename`、完了・再開・完了済みの一括削除は `/todo-complete`・`/todo-reopen`・`/todo-clear`。`doDeleteList`・`doDeleteTodo` は `DELETE /todos`・`DELETE /todo` のまま（失敗の行が無い）。 |
| リンクの宣言と出し分け | 各状態から行ける遷移を `#[Link]` ですべて宣言し、どれを見せるかはテンプレートが決める（完了済みの ToDo には Reopen だけ）。ページが出さない `doCompleteTodo`（完了済み）をたどる行は `Stories::apiOnly()` に置く。 |
| `#[Embed]` | 使わない。body はリテラルの配列を代入する。 |
| link rel | ALPS の遷移の id をそのまま使う。 |

## BDR の対応表

- エンティティ: `TodoList(listId, listName, openCount)`、`Todo(todoId, listId, title, note, dueDate, priority, done, completedAt)`
- テーブル: `lists(id, name UNIQUE)`、`todos(id, list_id FK, title, note, due_date, priority, completed_at)`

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

## 横断する Kata

どの遷移にもかかわる関心ごとに、Kata を使うかどうかを決めた。使わないものは、使う日が来たときの Kata を書いておく。

| 関心 | 決めたこと |
|---|---|
| ログインと権限 | 作らない。使うのは 1 人（[stories.md](stories.md) の「Out of scope」）。人ごとに分けるなら [`admin-session-login`](../../../kata/admin-session-login.md) と [`resource-permission-authorization`](../../../kata/resource-permission-authorization.md)。 |
| CSRF | 教材を短くするため、入れていない。手元の `127.0.0.1` で動かしても、同じブラウザで開いた別のサイトからフォームを送信できる。ページが POST するアプリでは、ページの POST を [`csrf-same-origin-protection`](../../../kata/csrf-same-origin-protection.md) で守る。 |
| キャッシュ | ToDo 1 件（App の `todo` とそのページ）を [`cacheable-leaf`](../../../kata/cacheable-leaf.md) で期限なしに保存する。一覧とリストは書き込みのたびに変わるので保存しない。完了・再開は、その ToDo を [`cache-purge`](../../../kata/cache-purge.md) で消す。編集と削除は `Todo` 自身への書き込みなので、`#[Cacheable]` が自分の URI を消し、`#[Purge]` は要らない。一括削除とリストの削除は `todos?listId=` を消し、`#[DependsOn]` でそれに依存する、そのリストの ToDo がまとめて消える。`#[Embed]` の `_self` は依存を引き継がないので、ページは App の `todo?todoId=` への `#[DependsOn]` を宣言し、リストへの依存もそこから受け継ぐ。`todo_id` と書いた GET は別の URI として保存されるので、App の `todo` も同じ `#[DependsOn]` を宣言して一緒に消す。書き込みのあとに新しくなることは [`CacheFreshnessTest`](tests/Story/CacheFreshnessTest.php) で確かめる。ただし、書き込みの前に DB を読んだ GET が、消したあとで古い ToDo を保存することがある（BEAR.QueryRepository 1.22.0 の限界）。その ToDo は、次に消されるまで古いまま残る。また、`prod` のコンテキストで DB を作り直しても、保存した ToDo は残る。保存先は OS の一時ディレクトリで、見本のデータの id は毎回同じなので、キャッシュも消す。 |
| 失敗の見せ方 | ToDo やリストが見つからない 404 と、名前が使われている 409 は、アプリの body の `message` を、ページが `partial/Message` でリストの一覧へのリンクと一緒に出す。入力の誤り（空の名前、空白だけの名前、必須の引数が無い POST、番号に文字）は 400、無いパスは 404 で、`QiqErrorModule` が `templates/Error.php` を描く。どちらも決まりの 1 文とリストの一覧へのリンクを出し、エラーの JSON とサーバのパスは出さない。空白だけの名前は JSON Schema の `pattern` で断る。 |
| 入口 | `/` のページは作らない（404）。最初に開くのは `/lists`。 |
| 時刻 | 保存と API は UTC（API は RFC 3339）。ページは日本の時刻で分まで出し、`<time datetime>` には UTC の値を残す。期日は日付だけなので変換しない。 |
