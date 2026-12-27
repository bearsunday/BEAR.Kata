# 承認ワークフロー（稟議）（`approval`） — 遷移と Kata

[alps.json](alps.json) の遷移を、どの [Kata](../../../index.md) で実装するかの対応。

| 遷移 | リソース | Kata |
|---|---|---|
| `goMyRequestList` | `GET app://self/requests` | [`db-read-list-pager`](../../../kata/db-read-list-pager.md) [`hal-link`](../../../kata/hal-link.md) |
| `goRequest` | `GET app://self/request` | [`api-get-hal-resource`](../../../kata/api-get-hal-resource.md) [`db-read-one-entity`](../../../kata/db-read-one-entity.md) [`not-found-response`](../../../kata/not-found-response.md) [`hal-link`](../../../kata/hal-link.md) |
| `goAttachment` | `GET app://self/attachment` | [`stream-response`](../../../kata/stream-response.md) [`not-found-response`](../../../kata/not-found-response.md) |
| `doCreateRequest` | `POST app://self/requests` | [`db-command-write`](../../../kata/db-command-write.md) [`json-schema-validation`](../../../kata/json-schema-validation.md) |
| `doUpdateRequest` | `PUT app://self/request-edit` | [`db-command-write`](../../../kata/db-command-write.md) [`json-schema-validation`](../../../kata/json-schema-validation.md) [`not-found-response`](../../../kata/not-found-response.md) |
| `doAttachFile` | `POST app://self/request-attach` | [`file-upload-input`](../../../kata/file-upload-input.md) [`db-command-write`](../../../kata/db-command-write.md) [`not-found-response`](../../../kata/not-found-response.md) |
| `doDeleteRequest` | `DELETE app://self/request-discard` | [`api-delete-no-content`](../../../kata/api-delete-no-content.md) [`not-found-response`](../../../kata/not-found-response.md) |
| `doSubmitRequest` `doWithdrawRequest` | `PUT app://self/request-submit` `PUT app://self/request-withdraw` | [`state-transition-resource`](../../../kata/state-transition-resource.md) [`not-found-response`](../../../kata/not-found-response.md) |
| `goApprovalInbox` | `GET app://self/inbox` | [`db-read-list-pager`](../../../kata/db-read-list-pager.md) [`resource-permission-authorization`](../../../kata/resource-permission-authorization.md) [`hal-link`](../../../kata/hal-link.md) |
| `goReview` | `GET app://self/review` | [`api-get-hal-resource`](../../../kata/api-get-hal-resource.md) [`db-read-one-entity`](../../../kata/db-read-one-entity.md) [`not-found-response`](../../../kata/not-found-response.md) [`resource-permission-authorization`](../../../kata/resource-permission-authorization.md) |
| `goApproveConfirm` | `GET app://self/approve-confirm` | [`admin-confirm-page`](../../../kata/admin-confirm-page.md) [`resource-permission-authorization`](../../../kata/resource-permission-authorization.md) [`not-found-response`](../../../kata/not-found-response.md) |
| `doApproveRequest` `doRejectRequest` `doReturnRequest` | `PUT app://self/request-approve` `PUT app://self/request-reject` `PUT app://self/request-return` | [`state-transition-resource`](../../../kata/state-transition-resource.md) [`db-transactional`](../../../kata/db-transactional.md) [`json-schema-validation`](../../../kata/json-schema-validation.md) [`resource-permission-authorization`](../../../kata/resource-permission-authorization.md) |
| `goHistory` | `GET app://self/request-history` | [`api-get-hal-resource`](../../../kata/api-get-hal-resource.md) [`not-found-response`](../../../kata/not-found-response.md) |

どの遷移にも共通して使う Kata: [`admin-session-login`](../../../kata/admin-session-login.md)、[`admin-auth-boundary`](../../../kata/admin-auth-boundary.md)、[`error-status-mapping`](../../../kata/error-status-mapping.md)、[`alps-reference-integrity`](../../../kata/alps-reference-integrity.md)。ページの POST は [`csrf-same-origin-protection`](../../../kata/csrf-same-origin-protection.md)。

## 実装の前に決めたこと

選んだ Kata の「着手前チェック」が問うことへの答え。

| 問い | 決めたこと |
|---|---|
| 稟議の自然キー | 無い。`requestId` はアプリが INSERT の前に発行する文字列（UUID）にする。作成の応答は `201` と `Location` で、読み戻しは `Location` の GET（`item()`）に任せる。`lastInsertId` は使わない。判断の行の id も同じ。 |
| `doCreateRequest` の入力 | `title`・`body`・`amount` の 3 項目で、どれも必須。スカラー引数にし、DTO にしない。 |
| `doUpdateRequest` の入力 | 3 項目とも省略できるスカラー引数。省略（`null`）は元のまま。どれも必須の項目なので、空にして外すことはない。ALPS が idempotent なので PUT。 |
| 入力の決まり | JSON Schema に書く。`title` は 1〜50 文字、`body` は 1〜1,000 文字、`amount` は 0〜1,000,000,000 の整数、`comment` は 500 文字まで。却下と差し戻しの `comment` は必須（`minLength: 1`）、承認では省略できる。 |
| 状態 | `status` は `draft`・`submitted`・`approved`・`rejected`・`returned`・`withdrawn` の enum（`RequestStatus`）。 |
| 状態の遷移 | フィールドの直し（`request-edit`）と分け、遷移ごとのリソースにする。SQL の `WHERE` で今の状態を確かめ、更新が 0 行なら読み直す。すでに行き先の状態なら `Location` へ 303（ALPS が idempotent。Kata は 409）、ほかの状態なら 409、無ければ 404。 |
| 判断と履歴 | 状態の更新と判断の行の追加を、`#[Transactional]` で 1 つのトランザクションにする。判断の行を足すのは、状態の更新が 1 行あったときだけ。判断の行を直す SQL と消す SQL は作らない。 |
| 2 人の承認者が同時に判断したとき | `WHERE status = 'submitted'` を通るのは 1 人だけ。もう 1 人は、同じ判断なら 303（履歴は増えない）、違う判断なら 409。 |
| 確かめたあとに出し直された稟議 | `submittedAt` を提出の版として使う（マイクロ秒まで持ち、出し直すたびに変わる）。`review` が出した `submittedAt` を、`approve-confirm` と判断の 3 つの遷移が受け取る。`approve-confirm` は今の値と違えば 409。判断の SQL は `WHERE submitted_at = :submittedAt` でも比べ、0 行で読み直したときは、303 か 409 かを決める前に `submittedAt` を比べ、違えば 409。 |
| 提出日時 | `request-submit` が `submitted_at` を書く。もう一度提出しても上書きしない。差し戻しのあとの提出では、出し直した日時で上書きする。 |
| 資料 | `#[InputFile]` で 10MB まで、`application/pdf`・`image/png`・`image/jpeg` に限る（SVG は入れない）。中身は `attachments` の行に持つ（Kata はファイルに保存する）。稟議を捨てると、DB が行と一緒に消す。6 つ目と、下書き・差し戻し以外への添付は 409。応答は稟議へ 303（添付したあとは稟議の画面で続けるので。Kata は 201）。 |
| 資料を開く | `Request` と `Review` は、資料ごとに `attachmentId` と `goAttachment` のリンクを出す。`attachment` は `attachment_item` で中身と `media_type` を読み、その `Content-Type` と `Content-Disposition: attachment` で返す。開けるのは、その稟議を開ける人だけで、ほかは 404。 |
| 捨てる | 消す（状態として残さない）。下書きは判断されていないので、消える履歴は無い。`request_delete.sql` は稟議を `WHERE status = 'draft'` の 1 文で消し、資料は外部キーの `ON DELETE CASCADE` で一緒に消える。下書きでなければ 409、無ければ 404。あれば `/requests` へ 303（Kata は 204）。 |
| ほかの人の稟議 | 404 と、見つからないときと同じ `message`（あるかどうかを明かさない。Kata `admin-auth-boundary` は 403）。承認者が、判断待ちでない稟議か自分の稟議を `review`・`approve-confirm` で開いたときも 404。判断の遷移では、自分の稟議と下書きが 404 で、そのほかは「状態の遷移」の決まり（303 か 409）に従う。 |
| 承認者だけの操作 | `inbox`・`review`・`approve-confirm` と判断の 3 つの遷移に、`#[RequiredPermission]` を付ける。付け忘れたメソッドは拒む（fail-closed）。承認者でなければ 403 と「この画面は承認者だけが使えます」。 |
| ログインしていないとき | 401。ページはログインへ送る。 |
| 一覧の並び | 自分の一覧は書いた日時の新しい順、判断待ちの一覧は提出日時の古い順。最後に `requestId` で並べ、ページの境目で並びがぶれないようにする。 |
| ページング | 1 ページ 20 件で固定。範囲外の `page` は最初か最後のページに丸める。 |
| 判断の理由 | `request` は、最後の判断の `comment` を持つ（`decision_last`）。却下・差し戻しのとき、申請者は稟議を開いて理由を見る。 |
| 名前 | `applicantName` と `approverName` は、使う人の表から読む。出すのは、その人が開けるリソースの中だけ。 |
| 書き込みの応答 | 作成（POST `requests`）は `201` と `Location`。そのほかの書き込みは、遷移の `rt` の状態へ `303` と `Location`、body は空。判断の 3 つは `/inbox`、捨てるのは `/requests`、そのほかは `/request?requestId=`。403・404・409 は `message` を持つ body。 |
| 専用のパス | ページが POST する遷移は、すべて専用のパスを持つ（`request-edit`・`request-attach`・`request-discard`・`request-submit`・`request-withdraw`・`request-approve`・`request-reject`・`request-return`）。どれも、状態によって 409 になる失敗がある。 |
| 承認の確認 | 確認は独立したリソース（`approve-confirm`）。ページの POST は `request-approve` に渡し、決まりを書き直さない。409 は、ほかの失敗と同じ見せ方にする（承認者は判断待ちの一覧から開き直す）。 |
| リンクの宣言と出し分け | 各状態から行ける遷移を `#[Link]` ですべて宣言し、どれを見せるかは状態と役割でテンプレートが決める（判断待ちの稟議には取り下げだけ、承認者でなければ判断待ちの一覧へのリンクを出さない）。 |
| `#[Embed]` | 使わない。body はリテラルの配列を代入する。 |
| link rel | ALPS の遷移の id をそのまま使う。 |

## BDR の対応表

- エンティティ: `Request(requestId, applicantName, title, body, amount, status, submittedAt)`、`Attachment(attachmentId, requestId, fileName, mediaType, size)`、`Decision(decisionId, requestId, approverName, decision, comment, decidedAt)`
- テーブル: `users(id, name, is_approver, email, provider, subject)`、`requests(id, applicant_id FK, title, body, amount, status, created_at, submitted_at)`、`attachments(id, request_id FK ON DELETE CASCADE, file_name, media_type, size, content)`、`decisions(id, request_id FK, approver_id FK, decision, comment, decided_at)`

### 読み取り側（状態 → 読む SQL）

| 状態 | 読む SQL（Query のメソッド → SQL id） | 持つ値 |
|---|---|---|
| `MyRequestList` | `RequestQueryInterface::listByApplicant()` → `request_list_by_applicant` | ログインした人の稟議（書いた日時の新しい順）、`page` |
| `Request` | `RequestQueryInterface::item()` → `request_item`、`AttachmentQueryInterface::list()` → `attachment_list`、`DecisionQueryInterface::last()` → `decision_last` | 1 件の全項目、資料、最後の判断の `comment` |
| `ApprovalInbox` | `RequestQueryInterface::listPending()` → `request_list_pending` | `status = 'submitted'` で、申請者がログインした人でない稟議（提出日時の古い順）、`page` |
| `Review` | `request_item`、`attachment_list` | 判断待ちの 1 件と資料 |
| `ApproveConfirm` | `request_item` | 題名・金額・申請者 |
| `History` | `DecisionQueryInterface::list()` → `decision_list` | 判断の行（古い順） |
| `attachment`（`goAttachment` の応答） | `AttachmentQueryInterface::item()` → `attachment_item` | 資料の中身と `media_type` |

### 書き込み側（遷移 → Command と、DB が守る不変条件）

| 遷移 | Command → SQL id | DB が守ること | 繰り返したとき |
|---|---|---|---|
| `doCreateRequest` | `RequestCommandInterface::add()` → `request_add` | `status` は `draft` で始まる | 稟議がもう 1 件できる |
| `doUpdateRequest` | `RequestCommandInterface::update()` → `request_update` | `WHERE status IN ('draft', 'returned')` | 同じ結果 |
| `doAttachFile` | `AttachmentCommandInterface::add()` → `attachment_add` | `request_id` が実在する（外部キー）。5 つまでかはリソースが数える | 資料がもう 1 つ増える（6 つ目は 409） |
| `doDeleteRequest` | `RequestCommandInterface::delete()` → `request_delete` | `WHERE status = 'draft'`。資料は `ON DELETE CASCADE` で一緒に消える | 404 |
| `doSubmitRequest` | `RequestCommandInterface::submit()` → `request_submit` | `WHERE status IN ('draft', 'returned')` | `submittedAt` は最初の値のまま |
| `doWithdrawRequest` | `RequestCommandInterface::withdraw()` → `request_withdraw` | `WHERE status IN ('submitted', 'returned')` | 同じ結果 |
| `doApproveRequest` `doRejectRequest` `doReturnRequest` | `RequestCommandInterface::decide()` → `request_decide`、`DecisionCommandInterface::add()` → `decision_add`（同じトランザクション） | `WHERE status = 'submitted' AND submitted_at = :submittedAt AND applicant_id <> :approverId` | 同じ判断なら同じ結果で、判断の行は増えない |

## 横断する Kata

どの遷移にもかかわる関心ごとに、Kata を使うかどうかを決めた。使わないものは、使う日が来たときの Kata を書いておく。

| 関心 | 決めたこと |
|---|---|
| ログインと権限 | 社内の OAuth で [`admin-session-login`](../../../kata/admin-session-login.md) を使う。使う人と承認者は最初から `users` に入れておき、最初のログインで `(provider, subject)` を結び付ける。ログインの境界と、自分の稟議かどうかは [`admin-auth-boundary`](../../../kata/admin-auth-boundary.md)、承認者だけの操作は [`resource-permission-authorization`](../../../kata/resource-permission-authorization.md)。Kata の Admin は、申請者と承認者に読み替える。 |
| CSRF | ページの POST はすべて [`csrf-same-origin-protection`](../../../kata/csrf-same-origin-protection.md) で守る。App のリソースには付けない。ログインとログアウトでトークンを捨てる。 |
| キャッシュ | 入れない。人によって見える稟議が違う。 |
| 失敗の見せ方 | [`error-status-mapping`](../../../kata/error-status-mapping.md) で、入力の誤り（400）も含めて、理由の 1 文と自分の稟議の一覧へのリンクを出す。403・404・409 は、アプリの body の `message` をページが出す。 |
| 入口 | `/` は `/requests` へ移す。 |
| 時刻 | 保存と API は UTC（API は RFC 3339）。ページは日本の時刻で分まで出し、`<time datetime>` には UTC の値を残す。 |
| アプリの外への知らせ | 作らない（[stories.md](stories.md) の「作らないもの」）。作る日が来たら [`defer-resource-request`](../../../kata/defer-resource-request.md) で、応答を返したあとに送る。判断の記録は失えないので、defer しない。 |
| 判断の履歴 | 状態と同じトランザクションで、`decisions` に行を足す（[`db-transactional`](../../../kata/db-transactional.md)）。[`event-extraction`](../../../kata/event-extraction.md) と [`event-store-persistence`](../../../kata/event-store-persistence.md) は使わない。観察ログから取り出すイベントは、失敗した操作（400 以上）を含まず、状態と同じトランザクションにも乗らない。操作をすべて再生できる記録が要るようになったら使う。 |
