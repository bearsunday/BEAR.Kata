# 自治会の図書室（`library`） — 遷移と Kata

[alps.json](alps.json) の遷移を、どの [Kata](../../../index.md) で実装するかの対応。

| 遷移 | リソース | Kata |
|---|---|---|
| `goBookList` | `GET app://self/books` | [`db-read-list-pager`](../../../kata/db-read-list-pager.md) [`api-get-hal-resource`](../../../kata/api-get-hal-resource.md) [`json-schema-validation`](../../../kata/json-schema-validation.md) |
| `goBook` | `GET app://self/book` | [`db-read-one-entity`](../../../kata/db-read-one-entity.md) [`not-found-response`](../../../kata/not-found-response.md) [`hal-link`](../../../kata/hal-link.md) |
| `goMyShelf` | `GET app://self/my-shelf` | [`api-get-hal-resource`](../../../kata/api-get-hal-resource.md) |
| `doReserveBook` | `PUT app://self/book-reserve` | [`state-transition-resource`](../../../kata/state-transition-resource.md) [`db-transactional`](../../../kata/db-transactional.md) |
| `doCancelReservation` | `DELETE app://self/reservation-cancel` | [`api-delete-no-content`](../../../kata/api-delete-no-content.md) [`db-transactional`](../../../kata/db-transactional.md) |
| `goCounter` | `GET app://self/counter` | [`api-get-hal-resource`](../../../kata/api-get-hal-resource.md) |
| `goCounterBook` | `GET app://self/counter-book` | [`api-get-hal-resource`](../../../kata/api-get-hal-resource.md) [`not-found-response`](../../../kata/not-found-response.md) |
| `doLendBook` | `PUT app://self/book-lend` | [`state-transition-resource`](../../../kata/state-transition-resource.md) [`db-transactional`](../../../kata/db-transactional.md) [`json-schema-validation`](../../../kata/json-schema-validation.md) |
| `doReturnBook` | `PUT app://self/loan-return` | [`state-transition-resource`](../../../kata/state-transition-resource.md) [`db-transactional`](../../../kata/db-transactional.md) |
| `goLoan` | `GET app://self/loan` | [`db-read-one-entity`](../../../kata/db-read-one-entity.md) [`not-found-response`](../../../kata/not-found-response.md) |
| `goOverdueLoanList` | `GET app://self/overdue-loans` | [`api-get-hal-resource`](../../../kata/api-get-hal-resource.md) |

どの遷移にも共通して使う Kata: [`resource-permission-authorization`](../../../kata/resource-permission-authorization.md) [`guarded-resource-no-http-cache`](../../../kata/guarded-resource-no-http-cache.md) [`error-status-mapping`](../../../kata/error-status-mapping.md) [`alps-reference-integrity`](../../../kata/alps-reference-integrity.md)。
ページ: [`page-resource-list`](../../../kata/page-resource-list.md) [`page-resource-qiq-detail`](../../../kata/page-resource-qiq-detail.md) [`admin-prg-form`](../../../kata/admin-prg-form.md) [`csrf-same-origin-protection`](../../../kata/csrf-same-origin-protection.md)。
ログイン（ALPS の外）: [`admin-auth-boundary`](../../../kata/admin-auth-boundary.md) [`session-cookie-hardening`](../../../kata/session-cookie-hardening.md) [`rate-limit-interceptor`](../../../kata/rate-limit-interceptor.md)。
テストとデータ: [`hypermedia-workflow-test`](../../../kata/hypermedia-workflow-test.md) [`fake-sql-query`](../../../kata/fake-sql-query.md) [`semantic-fake-data`](../../../kata/semantic-fake-data.md) [`json-schema-generated`](../../../kata/json-schema-generated.md)。

## 実装の前に決めたこと

| 問い | 決めたこと |
|---|---|
| 自然キー | 本は `bookId`、利用者は `memberId`（どちらもラベルとカードに書く番号）。貸出と予約には無いので、INSERT の前に UUID を発行する。`lastInsertId` は使わない。 |
| 本の状態 | `availability`（`available`・`onLoan`・`held`）は保存しない。返っていない貸出があれば `onLoan`、無くて生きている予約があれば `held`、どちらも無ければ `available`。 |
| 取り置き | 予約の行が `hold_from`・`hold_until`（日本の日付、両端を含む）を持つ。返却のとき、待っている全員に順番に日を割り当てる（今日〜7 日後、次の人はその翌日〜7 日後…）。日付が変わるだけで次の人の番になるので、定時の処理は要らない。先の人が取り消したら、後ろの人の日を詰める。 |
| 期限を過ぎた予約 | 読むときは `hold_until >= :today` で除く。行は、同じ本への次の貸出か予約のときに消す。 |
| 日付 | 貸した日・期限・返却した日・取り置きは日本の日付（`Y-m-d`）。日時は UTC。今の時刻は注入した `DateTimeInterface` だけから作り、テストでは固定する。 |
| 2 人の係の同時の操作 | 書き込みは `#[Transactional]`。最初の文を本の行の UPDATE（`book_lock`、値は変えない）にして、SQLite の書き込みのロックを読む前に取る。貸出は利用者の行も同じようにする（別の本を同じ人に同時に貸しても 3 冊を超えない）。最後の守りは一意の索引 `uq_loans_open_book`。 |
| 貸せない理由の順 | 貸出中 → ほかの人に取り置き中 → 延滞 → 3 冊。最初に当たった 1 つを出す。 |
| 書き込みの応答 | 遷移の `rt` の状態へ 303 と `Location`（Kata の 204・200 と違う。ページの PRG と同じ流れにするため）。繰り返しても同じ 303。決まりで断るときは 409、無い番号は 404、入力の誤りは 400、係だけの操作は 403。どれも `message` を持つ。 |
| 他人の予約の取り消し | 何も変えず、自分の一覧へ 303。予約があるかどうかを他人に教えない。 |
| ログイン | 利用者番号とパスワード（bcrypt）。外の認証サービスは使わない。ページはセッション、API は `POST /tokens` の Bearer トークン（12 時間、`DELETE /tokens` で終わる）。API は cookie を見ないので CSRF の対象にならない。名前と役割は、要求のたびに DB から読む。トークンは DB に SHA-256 だけを残す。 |
| ログインの失敗 | 同じ接続元から、同じ利用者番号で 5 回、全体で 60 回まで。15 分で戻る。超えたら 429。無い利用者番号にも、同じ時間と同じ文で答える。 |
| 権限 | App のすべての `on*` に `#[RequiredPermission]`（`Anyone`・`Resident`・`Staff`）を付ける。無ければ 403。付け忘れは `tests/Rule/AccessTest` が見つける。 |
| 誰が借りているか | 住民の `book` と係の `counterBook` を別のリソースと別のスキーマに分ける。`book` のスキーマは `additionalProperties: false` で、名前が混ざったら落ちる。 |
| 探す言葉 | 空白（全角も）を除き、`INSTR` で題名か著者の一部と比べる。`%` と `_` も普通の文字。英字は大文字・小文字を区別しない。 |
| 一覧 | 本は 1 ページ 20 冊で、範囲外の `page` は最初か最後に丸める。延滞・取り置き・自分の一覧は 1 ページに全部。 |
| 取り消しの確認 | 画面を分けず、`<details>` を開いてから押す。 |
| `#[Embed]` | App では使わない。Page は `_self` の埋め込みで App の body を受け取る。 |
| パスワードの漏れ | HAL の `self` リンクとエラーのログは要求の query を写す。`Tokens` と `Bootstrap` が、その前に `password` を除く。 |
| データベース | SQLite だけ。部分索引（`WHERE returned_on IS NULL`）を使う。 |

## BDR の対応表

- テーブル: `books`・`members`・`loans`（`uq_loans_open_book`）・`reservations`（`uq_reservations_book_member`・`uq_reservations_queue`）・`tokens`・`attempts`

| 状態 | 読む SQL |
|---|---|
| `BookList` | `book_list`（`#[Pager]`） |
| `Book` | `book_item`、`loan_by_book`、`reservation_by_book_member` |
| `MyShelf` | `loan_list_by_member`、`reservation_list_by_member` |
| `Counter` | `reservation_list_held` |
| `CounterBook` | `book_item`、`loan_by_book`、`reservation_list_by_book` |
| `Loan` | `loan_item`、`reservation_list_by_book` |
| `OverdueLoanList` | `loan_list_overdue` |

| 遷移 | 書く SQL（1 つのトランザクション） | 繰り返したとき |
|---|---|---|
| `doReserveBook` | `book_lock`、`reservation_purge_expired`、`reservation_add`、取り置き中なら `reservation_hold` | 同じ結果 |
| `doCancelReservation` | `book_lock`、`reservation_delete`、棚にあれば `reservation_hold` | 同じ結果 |
| `doLendBook` | `book_lock`、`member_lock`、`reservation_purge_expired`、`loan_add`、`reservation_delete`、`reservation_release_by_book` | 同じ結果（期限も変わらない） |
| `doReturnBook` | `book_lock`、`loan_return`、`reservation_hold` | 同じ結果 |
