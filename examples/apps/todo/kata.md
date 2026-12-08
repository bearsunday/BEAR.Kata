# ToDo（`todo`） — 遷移と Kata

[alps.json](alps.json) の遷移を、どの [Kata](../../../index.md) で実装するかの対応。

| 遷移 | Kata |
|---|---|
| `goListIndex` `doCreateList` `doRenameList` `doDeleteList` | [`api-get-hal-resource`](../../../kata/api-get-hal-resource.md) [`api-post-input-dto`](../../../kata/api-post-input-dto.md) [`db-command-write`](../../../kata/db-command-write.md) |
| `doCreateTodo` `goTodo` | [`api-post-input-dto`](../../../kata/api-post-input-dto.md) [`json-schema-validation`](../../../kata/json-schema-validation.md) [`db-command-write`](../../../kata/db-command-write.md) |
| `goTodoList` | [`db-read-list-pager`](../../../kata/db-read-list-pager.md) [`db-entity-factory`](../../../kata/db-entity-factory.md) |
| `doUpdateTodo` | [`api-put-tristate-input`](../../../kata/api-put-tristate-input.md) [`api-patch-partial-update`](../../../kata/api-patch-partial-update.md) |
| `doCompleteTodo` `doReopenTodo` | [`state-transition-resource`](../../../kata/state-transition-resource.md) [`hal-link`](../../../kata/hal-link.md) |
| `doDeleteTodo` `doClearCompleted` | [`api-delete-no-content`](../../../kata/api-delete-no-content.md) [`not-found-response`](../../../kata/not-found-response.md) |
