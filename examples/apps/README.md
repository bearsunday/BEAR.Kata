# Kata サンプルアプリ

[Kata 索引](../../index.md) の型を組み合わせて作るアプリの設計例。各アプリは、ユーザーストーリー（`stories.md`）、ALPS プロファイル（`alps.json`）、遷移と Kata の対応（`kata.md`）からなる。ToDo、承認ワークフロー、イベントの告知と参加申込、店の売上の取り込みは、実装（`src/`、`tests/`）と入口の `README.md` も含む。ToDo には作り方のチュートリアル（[tutorial/README.md](todo/tutorial/README.md)）もある。商店街のお知らせは、別のリポジトリ [MyVendor.StreetNotices](https://github.com/bearsunday/MyVendor.StreetNotices) にある。

状態遷移図（`alps.html`）はリポジトリに含めず、`composer doc:apps` で生成する。検査は `npx asd --validate examples/apps/<app>/alps.json` で行う（`npm ci` の後）。

## アプリ一覧

| # | アプリ | 概要 | 語彙 / 状態 / 遷移 / ストーリー |
|---|---|---|---|
| 1 | [ToDo](todo/README.md)（[ストーリー](todo/stories.md)・[ALPS](todo/alps.json)・[Kata](todo/kata.md)・[チュートリアル](todo/tutorial/README.md)） | リストに分けてやることを書き、期日と優先度を付け、終わったら完了にする。 | 12 / 3 / 12 / 9 |
| 2 | [承認ワークフロー](approval/stories.md)（[ALPS](approval/alps.json)・[Kata](approval/kata.md)） | 申請者が稟議を起票して提出し、承認者が承認・却下・差し戻しを行う。誰がいつ何を決めたかを履歴として残す。 | 19 / 6 / 16 / 13 |
| 3 | [イベントの告知と参加申込](event/README.md)（[ストーリー](event/stories.md)・[ALPS](event/alps.json)・[Kata](event/kata.md)） | 主催者がイベントを下書きして公開し、参加者がログインせずに定員まで申し込む。申込の控えのリンクから取り消せる。 | 21 / 6 / 15 / 14 |
| 4 | [店の売上の取り込み](sales-import/README.md)（[ストーリー](sales-import/stories.md)・[ALPS](sales-import/alps.json)・[Kata](sales-import/kata.md)） | 店長がレジの売上の CSV を毎日上げ、サーバーがあとでまとめて取り込む。取り込めなかった行を結果の画面とメールで知らせ、月ごとに商品の売上を見せる。間違えて上げた取り込みは取り消せる。 | 22 / 4 / 6 / 5 |
| 5 | [商店街のお知らせ](https://github.com/bearsunday/MyVendor.StreetNotices)（別のリポジトリ。[ストーリー](https://github.com/bearsunday/MyVendor.StreetNotices/blob/1.x/stories.md)・[ALPS](https://github.com/bearsunday/MyVendor.StreetNotices/blob/1.x/alps.json)・[Kata][streetnotices-kata]） | 事務局がセールやお休みのお知らせを載せ、直し、消す。1 つのお知らせに何軒もお店を出せる。買い物に来る人は新しいお知らせとお店ごとのお知らせを見て、商店街のホームページは新しいお知らせの一覧を読み込む。 | 12 / 7 / 10 / 6 |

## Kata からアプリを引く

| Kata | 使うアプリ |
|---|---|
| [`api-get-hal-resource`](../../kata/api-get-hal-resource.md) | [todo](todo/kata.md) [approval](approval/kata.md) [event](event/kata.md) [StreetNotices][streetnotices-kata] [sales-import](sales-import/kata.md) |
| [`db-command-write`](../../kata/db-command-write.md) | [todo](todo/kata.md) [approval](approval/kata.md) [event](event/kata.md) [StreetNotices][streetnotices-kata] [sales-import](sales-import/kata.md) |
| [`db-read-list-pager`](../../kata/db-read-list-pager.md) | [todo](todo/kata.md) [approval](approval/kata.md) [event](event/kata.md) [StreetNotices][streetnotices-kata] [sales-import](sales-import/kata.md) |
| [`db-read-one-entity`](../../kata/db-read-one-entity.md) | [todo](todo/kata.md) [approval](approval/kata.md) [event](event/kata.md) [StreetNotices][streetnotices-kata] [sales-import](sales-import/kata.md) |
| [`hal-link`](../../kata/hal-link.md) | [todo](todo/kata.md) [approval](approval/kata.md) [event](event/kata.md) [StreetNotices][streetnotices-kata] [sales-import](sales-import/kata.md) |
| [`json-schema-validation`](../../kata/json-schema-validation.md) | [todo](todo/kata.md) [approval](approval/kata.md) [event](event/kata.md) [StreetNotices][streetnotices-kata] [sales-import](sales-import/kata.md) |
| [`not-found-response`](../../kata/not-found-response.md) | [todo](todo/kata.md) [approval](approval/kata.md) [event](event/kata.md) [StreetNotices][streetnotices-kata] [sales-import](sales-import/kata.md) |
| [`alps-reference-integrity`](../../kata/alps-reference-integrity.md) | [todo](todo/kata.md) [approval](approval/kata.md) [event](event/kata.md) [sales-import](sales-import/kata.md) |
| [`csrf-same-origin-protection`](../../kata/csrf-same-origin-protection.md) | [approval](approval/kata.md) [event](event/kata.md) [StreetNotices][streetnotices-kata] [sales-import](sales-import/kata.md) |
| [`db-transactional`](../../kata/db-transactional.md) | [approval](approval/kata.md) [event](event/kata.md) [StreetNotices][streetnotices-kata] [sales-import](sales-import/kata.md) |
| [`page-resource-list`](../../kata/page-resource-list.md) | [todo](todo/kata.md) [event](event/kata.md) [StreetNotices][streetnotices-kata] [sales-import](sales-import/kata.md) |
| [`state-transition-resource`](../../kata/state-transition-resource.md) | [todo](todo/kata.md) [approval](approval/kata.md) [event](event/kata.md) [sales-import](sales-import/kata.md) |
| [`api-delete-no-content`](../../kata/api-delete-no-content.md) | [todo](todo/kata.md) [approval](approval/kata.md) [event](event/kata.md) |
| [`db-entity-factory`](../../kata/db-entity-factory.md) | [todo](todo/kata.md) [event](event/kata.md) [StreetNotices][streetnotices-kata] |
| [`error-status-mapping`](../../kata/error-status-mapping.md) | [approval](approval/kata.md) [event](event/kata.md) [sales-import](sales-import/kata.md) |
| [`fake-sql-query`](../../kata/fake-sql-query.md) | [todo](todo/kata.md) [event](event/kata.md) [StreetNotices][streetnotices-kata] |
| [`json-schema-generated`](../../kata/json-schema-generated.md) | [todo](todo/kata.md) [event](event/kata.md) [StreetNotices][streetnotices-kata] |
| [`semantic-fake-data`](../../kata/semantic-fake-data.md) | [todo](todo/kata.md) [event](event/kata.md) [StreetNotices][streetnotices-kata] |
| [`admin-auth-boundary`](../../kata/admin-auth-boundary.md) | [approval](approval/kata.md) [event](event/kata.md) |
| [`admin-prg-form`](../../kata/admin-prg-form.md) | [todo](todo/kata.md) [StreetNotices][streetnotices-kata] |
| [`admin-session-login`](../../kata/admin-session-login.md) | [approval](approval/kata.md) [event](event/kata.md) |
| [`alps-profile-ssot`](../../kata/alps-profile-ssot.md) | [event](event/kata.md) [sales-import](sales-import/kata.md) |
| [`api-post-input-dto`](../../kata/api-post-input-dto.md) | [todo](todo/kata.md) [StreetNotices][streetnotices-kata] |
| [`app-readme`](../../kata/app-readme.md) | [event](event/kata.md) [sales-import](sales-import/kata.md) |
| [`app-resource-test`](../../kata/app-resource-test.md) | [event](event/kata.md) [sales-import](sales-import/kata.md) |
| [`cache-purge`](../../kata/cache-purge.md) | [todo](todo/kata.md) [StreetNotices][streetnotices-kata] |
| [`cacheable-leaf`](../../kata/cacheable-leaf.md) | [todo](todo/kata.md) [StreetNotices][streetnotices-kata] |
| [`file-upload-input`](../../kata/file-upload-input.md) | [approval](approval/kata.md) [sales-import](sales-import/kata.md) |
| [`hypermedia-workflow-test`](../../kata/hypermedia-workflow-test.md) | [event](event/kata.md) [sales-import](sales-import/kata.md) |
| [`page-resource-qiq-detail`](../../kata/page-resource-qiq-detail.md) | [todo](todo/kata.md) [StreetNotices][streetnotices-kata] |
| [`page-resource-test`](../../kata/page-resource-test.md) | [event](event/kata.md) [sales-import](sales-import/kata.md) |
| [`src-layout`](../../kata/src-layout.md) | [event](event/kata.md) [sales-import](sales-import/kata.md) |
| [`stream-response`](../../kata/stream-response.md) | [approval](approval/kata.md) [event](event/kata.md) |
| [`wasm-demo`](../../kata/wasm-demo.md) | [event](event/kata.md) [sales-import](sales-import/kata.md) |
| [`admin-confirm-page`](../../kata/admin-confirm-page.md) | [approval](approval/kata.md) |
| [`api-put-tristate-input`](../../kata/api-put-tristate-input.md) | [todo](todo/kata.md) |
| [`batch-command-resource`](../../kata/batch-command-resource.md) | [sales-import](sales-import/kata.md) |
| [`db-link-table-sync`](../../kata/db-link-table-sync.md) | [StreetNotices][streetnotices-kata] |
| [`db-read-by-natural-key`](../../kata/db-read-by-natural-key.md) | [todo](todo/kata.md) |
| [`db-result-projection`](../../kata/db-result-projection.md) | [sales-import](sales-import/kata.md) |
| [`defer-conditional`](../../kata/defer-conditional.md) | [sales-import](sales-import/kata.md) |
| [`defer-resource-request`](../../kata/defer-resource-request.md) | [sales-import](sales-import/kata.md) |
| [`guarded-resource-no-http-cache`](../../kata/guarded-resource-no-http-cache.md) | [event](event/kata.md) |
| [`markdown-to-html`](../../kata/markdown-to-html.md) | [event](event/kata.md) |
| [`mysql-integration-test`](../../kata/mysql-integration-test.md) | [event](event/kata.md) |
| [`rate-limit-interceptor`](../../kata/rate-limit-interceptor.md) | [event](event/kata.md) |
| [`resource-permission-authorization`](../../kata/resource-permission-authorization.md) | [approval](approval/kata.md) |
| [`signed-url-verification`](../../kata/signed-url-verification.md) | [event](event/kata.md) |

[streetnotices-kata]: https://github.com/bearsunday/MyVendor.StreetNotices/blob/1.x/kata.md
