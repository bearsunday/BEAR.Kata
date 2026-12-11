# ToDo（`todo`） — 遷移と Kata

[alps.json](alps.json) の遷移を、どの [Kata](../../../index.md) で実装するかの対応。

| 遷移 | リソース | Kata |
|---|---|---|
| `goListIndex` | `GET app://self/lists` | [`api-get-hal-resource`](../../../kata/api-get-hal-resource.md) [`hal-link`](../../../kata/hal-link.md) |
| `doCreateList` | `POST app://self/lists` | [`db-command-write`](../../../kata/db-command-write.md) [`db-read-by-natural-key`](../../../kata/db-read-by-natural-key.md) [`json-schema-validation`](../../../kata/json-schema-validation.md) |
| `doRenameList` | `PUT app://self/todos` | [`db-command-write`](../../../kata/db-command-write.md) [`not-found-response`](../../../kata/not-found-response.md) [`json-schema-validation`](../../../kata/json-schema-validation.md) |
| `doDeleteList` | `DELETE app://self/todos` | [`api-delete-no-content`](../../../kata/api-delete-no-content.md) [`not-found-response`](../../../kata/not-found-response.md) |
| `goTodoList` | `GET app://self/todos` | [`db-read-list-pager`](../../../kata/db-read-list-pager.md) [`db-entity-factory`](../../../kata/db-entity-factory.md) [`db-read-one-entity`](../../../kata/db-read-one-entity.md) [`not-found-response`](../../../kata/not-found-response.md) [`hal-link`](../../../kata/hal-link.md) |
| `doCreateTodo` | `POST app://self/todos` | [`api-post-input-dto`](../../../kata/api-post-input-dto.md) [`json-schema-validation`](../../../kata/json-schema-validation.md) [`db-command-write`](../../../kata/db-command-write.md) |
| `goTodo` | `GET app://self/todo` | [`api-get-hal-resource`](../../../kata/api-get-hal-resource.md) [`db-read-one-entity`](../../../kata/db-read-one-entity.md) [`db-entity-factory`](../../../kata/db-entity-factory.md) [`not-found-response`](../../../kata/not-found-response.md) [`hal-link`](../../../kata/hal-link.md) |
| `doUpdateTodo` | `PUT app://self/todo` | [`api-put-tristate-input`](../../../kata/api-put-tristate-input.md) [`json-schema-validation`](../../../kata/json-schema-validation.md) [`not-found-response`](../../../kata/not-found-response.md) |
| `doCompleteTodo` `doReopenTodo` | `PUT app://self/todo-complete` `PUT app://self/todo-reopen` | [`state-transition-resource`](../../../kata/state-transition-resource.md) [`not-found-response`](../../../kata/not-found-response.md) |
| `doDeleteTodo` | `DELETE app://self/todo` | [`api-delete-no-content`](../../../kata/api-delete-no-content.md) [`not-found-response`](../../../kata/not-found-response.md) |
| `doClearCompleted` | `DELETE app://self/todo-clear` | [`api-delete-no-content`](../../../kata/api-delete-no-content.md) [`db-command-write`](../../../kata/db-command-write.md) [`not-found-response`](../../../kata/not-found-response.md) |

どの遷移にも共通して使う Kata: [`semantic-fake-data`](../../../kata/semantic-fake-data.md)、[`json-schema-generated`](../../../kata/json-schema-generated.md)、[`fake-sql-query`](../../../kata/fake-sql-query.md)。HTML のページは [`page-resource-list`](../../../kata/page-resource-list.md)、[`page-resource-qiq-detail`](../../../kata/page-resource-qiq-detail.md)、[`admin-prg-form`](../../../kata/admin-prg-form.md)。

## 実装の前に決めたこと

選んだ Kata の「着手前チェック」が問うことへの答え。

| 問い | 決めたこと |
|---|---|
| リストの自然キー | `listName` を一意にする。作った直後のリストは `byName()` で読み戻す。同じ名前で作る・同じ名前に変えると 409。 |
| ToDo の自然キー | 無い。`todoId` はアプリが INSERT の前に発行する文字列（UUID）にし、`item()` で読み戻す。`lastInsertId` は使わない。 |
| `doCreateList` の入力 | `listName` の 1 項目なのでスカラー引数。DTO にしない。 |
| `doCreateTodo` の入力 | 5 項目で省略できる項目があるので DTO（`TodoCreateInput`）。 |
| `doUpdateTodo` の入力 | 省略・空・値の 3 通りを区別する DTO（`TodoUpdateInput`）。ALPS が idempotent なので PUT。PATCH は使わない。 |
| `priority` | `low`・`normal`・`high` の enum（`TodoPriority`）。省略時は `normal`。 |
| `dueDate` | 日付だけ（`YYYY-MM-DD`、JSON Schema の `format: date`）。無ければ `null`。 |
| `completedAt` | RFC 3339 の UTC（`format: date-time`）。未完了は `null`。 |
| `done` | 列を持たない。`completedAt` が `null` でなければ `true`。 |
| 完了・未完了に戻す | フィールドの編集（PUT `todo`）と分け、遷移ごとのリソースにする。ALPS が idempotent なので PUT。繰り返しても 200 を返す（ALPS の doc に従う。Kata は 409）。 |
| 見つからないとき | 例外を投げず、404 と `message` の body を返す。 |
| 削除 | あれば 204 と空の body、無ければ 404。`doClearCompleted` は完了した ToDo が 0 件でも 204。 |
| リストの削除と ToDo | 外部キーの `ON DELETE CASCADE` で ToDo も消す。Fake も同じ結果にする。 |
| 一覧の並び | 未完了が先、次に期日の近い順（期日なしは後）、最後に `todoId`。 |
| ページング | 1 ページ 20 件で固定。範囲外の `page` は最初か最後のページに丸める。 |
| `#[Embed]` | 使わない。body はリテラルの配列を代入する。 |
| link rel | ALPS の遷移の id をそのまま使う。 |
