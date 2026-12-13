# Kata サンプルアプリ

[Kata 索引](../../index.md) の型を組み合わせて作るアプリの設計例。各アプリは、ユーザーストーリー（`stories.md`）、ALPS プロファイル（`alps.json`）、遷移と Kata の対応（`kata.md`）からなる。ToDo は実装（`src/`、`tests/`）と、入口の `README.md`、作り方のチュートリアル（[tutorial/README.md](todo/tutorial/README.md)）も含む。承認ワークフローは設計だけで、実装コードは含まない。

状態遷移図（`alps.html`）はリポジトリに含めず、`composer doc:apps` で生成する。検査は `npx asd --validate examples/apps/<app>/alps.json` で行う（`npm ci` の後）。

## アプリ一覧

| # | アプリ | 概要 | 語彙 / 状態 / 遷移 / ストーリー |
|---|---|---|---|
| 1 | [ToDo](todo/README.md)（[ストーリー](todo/stories.md)・[ALPS](todo/alps.json)・[Kata](todo/kata.md)・[チュートリアル](todo/tutorial/README.md)） | リストに分けてやることを書き、期日と優先度を付け、終わったら完了にする。 | 12 / 3 / 12 / 7 |
| 2 | [承認ワークフロー](approval/stories.md)（[ALPS](approval/alps.json)・[Kata](approval/kata.md)） | 申請者が稟議を起票して提出し、承認者が承認・却下・差し戻しを行う。誰がいつ何を決めたかを履歴として残す。 | 13 / 6 / 15 / 7 |

## Kata からアプリを引く

| Kata | 使うアプリ |
|---|---|
| [`api-delete-no-content`](../../kata/api-delete-no-content.md) | [todo](todo/kata.md) [approval](approval/kata.md) |
| [`api-post-input-dto`](../../kata/api-post-input-dto.md) | [todo](todo/kata.md) [approval](approval/kata.md) |
| [`db-read-list-pager`](../../kata/db-read-list-pager.md) | [todo](todo/kata.md) [approval](approval/kata.md) |
| [`hal-link`](../../kata/hal-link.md) | [todo](todo/kata.md) [approval](approval/kata.md) |
| [`json-schema-validation`](../../kata/json-schema-validation.md) | [todo](todo/kata.md) [approval](approval/kata.md) |
| [`state-transition-resource`](../../kata/state-transition-resource.md) | [todo](todo/kata.md) [approval](approval/kata.md) |
| [`admin-auth-boundary`](../../kata/admin-auth-boundary.md) | [approval](approval/kata.md) |
| [`admin-confirm-page`](../../kata/admin-confirm-page.md) | [approval](approval/kata.md) |
| [`admin-prg-form`](../../kata/admin-prg-form.md) | [todo](todo/kata.md) |
| [`aop-validation-valid`](../../kata/aop-validation-valid.md) | [approval](approval/kata.md) |
| [`api-get-hal-resource`](../../kata/api-get-hal-resource.md) | [todo](todo/kata.md) |
| [`api-put-tristate-input`](../../kata/api-put-tristate-input.md) | [todo](todo/kata.md) |
| [`db-command-write`](../../kata/db-command-write.md) | [todo](todo/kata.md) |
| [`db-entity-factory`](../../kata/db-entity-factory.md) | [todo](todo/kata.md) |
| [`db-read-by-natural-key`](../../kata/db-read-by-natural-key.md) | [todo](todo/kata.md) |
| [`db-read-one-entity`](../../kata/db-read-one-entity.md) | [todo](todo/kata.md) |
| [`db-transactional`](../../kata/db-transactional.md) | [approval](approval/kata.md) |
| [`defer-resource-request`](../../kata/defer-resource-request.md) | [approval](approval/kata.md) |
| [`error-status-mapping`](../../kata/error-status-mapping.md) | [approval](approval/kata.md) |
| [`event-extraction`](../../kata/event-extraction.md) | [approval](approval/kata.md) |
| [`event-store-persistence`](../../kata/event-store-persistence.md) | [approval](approval/kata.md) |
| [`fake-sql-query`](../../kata/fake-sql-query.md) | [todo](todo/kata.md) |
| [`file-upload-input`](../../kata/file-upload-input.md) | [approval](approval/kata.md) |
| [`json-schema-generated`](../../kata/json-schema-generated.md) | [todo](todo/kata.md) |
| [`not-found-response`](../../kata/not-found-response.md) | [todo](todo/kata.md) |
| [`page-resource-list`](../../kata/page-resource-list.md) | [todo](todo/kata.md) |
| [`page-resource-qiq-detail`](../../kata/page-resource-qiq-detail.md) | [todo](todo/kata.md) |
| [`resource-observation-bridge`](../../kata/resource-observation-bridge.md) | [approval](approval/kata.md) |
| [`resource-permission-authorization`](../../kata/resource-permission-authorization.md) | [approval](approval/kata.md) |
| [`semantic-fake-data`](../../kata/semantic-fake-data.md) | [todo](todo/kata.md) |
