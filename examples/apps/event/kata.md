# イベントの告知と参加申込（`event`） — 遷移と Kata

[alps.json](alps.json) の遷移を、どの [Kata](../../../index.md) で実装するかの対応。

| 遷移 | リソース | Kata |
|---|---|---|
| `goEventList` | `GET app://self/events` | [`api-get-hal-resource`](../../../kata/api-get-hal-resource.md) [`hal-link`](../../../kata/hal-link.md) |
| `goEvent` | `GET app://self/event` | [`api-get-hal-resource`](../../../kata/api-get-hal-resource.md) [`db-read-one-entity`](../../../kata/db-read-one-entity.md) [`not-found-response`](../../../kata/not-found-response.md) |
| `doApplyEvent` | `POST app://self/applications` | [`db-command-write`](../../../kata/db-command-write.md) [`json-schema-validation`](../../../kata/json-schema-validation.md) [`db-transactional`](../../../kata/db-transactional.md) [`rate-limit-interceptor`](../../../kata/rate-limit-interceptor.md) [`signed-url-verification`](../../../kata/signed-url-verification.md) |
| `goApplication` | `GET app://self/application` | [`signed-url-verification`](../../../kata/signed-url-verification.md) [`api-get-hal-resource`](../../../kata/api-get-hal-resource.md) [`guarded-resource-no-http-cache`](../../../kata/guarded-resource-no-http-cache.md) |
| `doCancelApplication` | `DELETE app://self/application-cancel` | [`signed-url-verification`](../../../kata/signed-url-verification.md) [`db-transactional`](../../../kata/db-transactional.md) |
| `goOrganizerEventList` | `GET app://self/organizer-events` | [`db-read-list-pager`](../../../kata/db-read-list-pager.md) [`hal-link`](../../../kata/hal-link.md) [`guarded-resource-no-http-cache`](../../../kata/guarded-resource-no-http-cache.md) |
| `goOrganizerEvent` | `GET app://self/organizer-event` | [`api-get-hal-resource`](../../../kata/api-get-hal-resource.md) [`db-read-one-entity`](../../../kata/db-read-one-entity.md) [`not-found-response`](../../../kata/not-found-response.md) [`guarded-resource-no-http-cache`](../../../kata/guarded-resource-no-http-cache.md) |
| `doCreateEvent` | `POST app://self/organizer-events` | [`db-command-write`](../../../kata/db-command-write.md) [`json-schema-validation`](../../../kata/json-schema-validation.md) |
| `doUpdateEvent` | `PUT app://self/event-edit` | [`db-command-write`](../../../kata/db-command-write.md) [`json-schema-validation`](../../../kata/json-schema-validation.md) [`not-found-response`](../../../kata/not-found-response.md) |
| `doDeleteEvent` | `DELETE app://self/event-discard` | [`api-delete-no-content`](../../../kata/api-delete-no-content.md) [`not-found-response`](../../../kata/not-found-response.md) |
| `doPublishEvent` `doCloseEvent` `doCancelEvent` | `PUT app://self/event-publish` `PUT app://self/event-close` `PUT app://self/event-cancel` | [`state-transition-resource`](../../../kata/state-transition-resource.md) [`not-found-response`](../../../kata/not-found-response.md) |
| `goApplicantList` | `GET app://self/applicants` | [`api-get-hal-resource`](../../../kata/api-get-hal-resource.md) [`not-found-response`](../../../kata/not-found-response.md) [`guarded-resource-no-http-cache`](../../../kata/guarded-resource-no-http-cache.md) |
| `goApplicantCsv` | `GET app://self/applicants-csv` | [`stream-response`](../../../kata/stream-response.md) [`not-found-response`](../../../kata/not-found-response.md) [`guarded-resource-no-http-cache`](../../../kata/guarded-resource-no-http-cache.md) |

どの遷移にも共通して使う Kata: [`error-status-mapping`](../../../kata/error-status-mapping.md)、[`alps-profile-ssot`](../../../kata/alps-profile-ssot.md)、[`alps-reference-integrity`](../../../kata/alps-reference-integrity.md)、[`db-entity-factory`](../../../kata/db-entity-factory.md)、[`semantic-fake-data`](../../../kata/semantic-fake-data.md)、[`json-schema-generated`](../../../kata/json-schema-generated.md)、[`fake-sql-query`](../../../kata/fake-sql-query.md)、[`app-resource-test`](../../../kata/app-resource-test.md)、[`page-resource-test`](../../../kata/page-resource-test.md)、[`hypermedia-workflow-test`](../../../kata/hypermedia-workflow-test.md)、[`mysql-integration-test`](../../../kata/mysql-integration-test.md)、[`app-readme`](../../../kata/app-readme.md)、[`src-layout`](../../../kata/src-layout.md)、[`wasm-demo`](../../../kata/wasm-demo.md)。ページの一覧は [`page-resource-list`](../../../kata/page-resource-list.md)。主催者の遷移は [`admin-session-login`](../../../kata/admin-session-login.md) と [`admin-auth-boundary`](../../../kata/admin-auth-boundary.md)。ページの POST は [`csrf-same-origin-protection`](../../../kata/csrf-same-origin-protection.md)。説明の Markdown は、ページで [`markdown-to-html`](../../../kata/markdown-to-html.md)。

## 実装の前に決めたこと

選んだ Kata の「着手前チェック」が問うことへの答え。

| 問い | 決めたこと |
|---|---|
| イベントと申込の自然キー | 無い。`eventId` と申込の id は、アプリが INSERT の前に発行する文字列（UUID）にする。`lastInsertId` は使わない。申込の id を連番にしないので、取り消して空いた番号が、古い控えのリンクから別の人の申込を指すことはない。 |
| `doCreateEvent` の入力 | `title`・`startsAt`・`endsAt`・`place`・`capacity`・`description` の 6 項目で、どれも必須。スカラー引数にし、DTO にしない。 |
| `doUpdateEvent` の入力 | 6 項目とも省略できるスカラー引数。省略（`null`）は元のまま。どれも必須の項目なので、空にして外すことはない。ALPS が idempotent なので PUT。 |
| 入力の決まり | JSON Schema に書く。`title` は 1〜60 文字、`place` は 1〜100 文字、`description` は 1〜4,000 文字、`capacity` は 1〜500 の整数、`attendeeName` は 1〜50 文字、`email` は `format: email`。15 分刻み、始まりと同じ日（日本の時刻）、終わりが始まりより後、はリソースが確かめて 400。 |
| 日時 | ページは日本の時刻（`datetime-local`）で受け取り、App には RFC 3339 で渡す。保存は UTC。「同じ日」は日本の時刻で比べる。今の時刻は注入した `DateTimeInterface` を使い、テストでは固定した時刻を束縛する。 |
| 状態 | `status` は `draft`・`published`・`closed`・`cancelled` の enum（`EventStatus`）。始まったかどうかは状態に持たず、`starts_at` と今の時刻で決める。 |
| 受付の状態 | `availability`（`open`・`full`・`closed`・`started`・`cancelled`）は保存せず、`status`・`starts_at`・`taken`・`capacity`・今の時刻から作る。いくつも当たるときは、中止 > 始まった > 締切 > 満席 > 受付中 の順で 1 つを出す。 |
| 状態の遷移 | フィールドの直し（`event-edit`）と分け、遷移ごとのリソースにする。SQL の `WHERE` で今の状態を確かめ、そのあと読み直す。すでに行き先の状態なら `Location` へ 303（ALPS が idempotent。Kata は 409）、ほかの状態なら 409、無ければ 404。直しで日時の片方だけを送られたら、もう片方が読んだときのままであることも `WHERE` で確かめ、変わっていたら 409。送った値がもう入っているときは 303（同時の直しで、終わりが始まりより前になったり、ほかの人の直しが消えたりしない）。 |
| 直せる状態 | 下書きと、受付中・締切で始まる前のもの。公開したあと（下書きでないとき）に日時を変える入力は 409。定員を、今の申込の数より少なくする入力は 409 と、今の申込の数。 |
| 定員と同時の申込 | `events.taken`（受け付けた申込の数）を持つ。申込は `#[Transactional]` の中で、まず `event_take`（`taken < capacity` のときだけ 1 増やす）、1 行増えたときだけ `application_add`。0 行なら読み直して、無ければ 404、あれば 409 と理由（読み直すまでに席が空いて受付中に戻っていたら、理由は満席）。`CHECK (taken BETWEEN 0 AND capacity)` が最後の守り。 |
| 同じメールアドレス | 小文字にしてから保存して比べる。前後に空白のある値は、入力の誤りとして 400。先に `application_by_event_email` で探し、あれば 409。同時に来た 2 件目は、一意の索引 `uq_applications_event_email (event_id, email)` が止め、トランザクションが取り消されたあと（`RollbackException`）に読み直して、あれば 409 にする。 |
| 申込の応答 | `201` と `Location`（`/application?applicationToken=…`）。ページは 303 で `Location` へ移す。繰り返すと 409（もう申し込まれている）。同じ `idempotencyKey` の再送だけは、同じ控え。 |
| 控えのリンク | `applicationToken` は、申込の id・`eventId`・期限（イベントの始まる日時）と、その署名（HMAC-SHA256）をつないだ文字列。暗号化はしない。中の値は、リンクを持つ人が控えの画面で見るものだけで、申込の id は UUID なので、ほかの控えのリンクは作れない。鍵は環境変数 `EVENT_TOKEN_KEY`（32 バイト以上）から、使うたびに読む。鍵が無ければ、申込を書き込む前に 503。読めない・書き換えたもの は 404「このリンクは使えません」、期限が過ぎたものは 410「イベントが始まったため、このリンクは使えません」、正しいが申込の行が無いものは 410「この申込は取り消されています」。公開したあとは日時を変えられないので、期限はずれない。 |
| 控えのリンクが届かなかったとき | 申込は残り、同じメールアドレスでは 409 になる。メールアドレスを知っているだけの人に控えを渡さないため、409 は控えのリンクを返さない。ページは、申込の form に推測できない番号（`idempotencyKey`、UUID）を埋め込む。申込の id を、番号・`eventId`・メールアドレスの SHA-256 から作るので、番号を保存する列は要らない。もう申し込まれているとき、id が同じなら再送なので同じ控えのリンクを 201 で返し、違えば 409。番号の無い API の申込も、2 回目は 409。 |
| ほかの人のメールアドレスでの申込 | 防がない。持ち主かどうかを確かめるには確認のメールが要り、メールは送らない（[stories.md](stories.md) の「作らないもの」）。先に使われた人は、そのアドレスでは同じイベントに申し込めない。 |
| 取り消し | `application_delete` と、行が消えたときだけ `event_release`（`taken` を 1 減らす）を、1 つのトランザクションにする。応答は `/event?eventId=` へ 303。行が無いとき（もう取り消した）も同じ 303。名前とメールアドレスは行と一緒に消える。主催者が先に受け取った CSV からは消えない。 |
| 捨てる | 消す（状態として残さない）。`event_delete` は `WHERE status = 'draft'` の 1 文で消す。下書きでなければ 409、無ければ 404。あれば `/organizer-events` へ 303（Kata は 204）。下書きには申込が無いので、消える申込は無い。 |
| 公開・締切・中止の条件 | 公開は下書きで、始まる日時が今より後かつ 1 年先まで。締切は受付中で始まる前。中止は受付中か締切で始まる前。どれも条件を `WHERE` に書く。 |
| 書き込みの応答 | 作成（POST `organizer-events`・`applications`）は `201` と `Location`。そのほかの書き込みは、遷移の `rt` の状態へ `303` と `Location`。捨てるのは `/organizer-events`、取り消しは `/event?eventId=`、そのほかは `/organizer-event?eventId=`。303 の body は空。400・404・409・410・429 は `message` を持つ body。 |
| 専用のパス | ページが POST する遷移は、すべて専用のパスを持つ（`applications`・`application-cancel`・`organizer-events`・`event-edit`・`event-discard`・`event-publish`・`event-close`・`event-cancel`）。 |
| 参加者の一覧 | `status IN ('published', 'closed') AND starts_at > :now`。始まる日時の近い順、次に `eventId`。全部を 1 ページに出す（ページングしない）。 |
| 主催者の一覧 | すべての状態。始まる日時の新しい順、次に `eventId`。1 ページ 20 件で固定。範囲外の `page` は最初か最後のページに丸める。 |
| 申込者の一覧と CSV | 申し込んだ日時（マイクロ秒まで持つ）の古い順、次に申込の id。全員を 1 ページに出す。CSV は同じ SQL を読む。 |
| CSV | `text/csv; charset=UTF-8` と `Content-Disposition: attachment`。先頭に UTF-8 の BOM、改行は CRLF、すべての項目を `"` で囲む。`=`・`+`・`-`・`@`（全角も）・タブ・CR・LF で始まる値は、先頭に `'` を足す。JSON Schema は付けない。 |
| 参加者が下書きを開いたとき | `event` は下書きで 404 と、見つからないときと同じ `message`。主催者は `organizer-event` で開く。 |
| 主催者だけの操作 | 主催者の遷移のメソッドに `#[OrganizerOnly]` を付ける。ログインしていなければ、入力の中身を確かめる前に 401（必須の引数が無いときだけは、引数を渡す前の 400 が先）。付け忘れは、ALPS の `actor-organizer` と比べるテスト（`OrganizerOnlyTest`）が見つける。ページはログインへ送る。どの主催者もすべてのイベントを扱えるので、持ち主は比べない。 |
| ページの直しの form | 送られた項目のうち、form を開いたときから変わったものだけを App に渡す。開いたときの値のハッシュを、隠した項目 `shown` に入れておく。全部を渡すと、開いている間にほかの主催者が直した項目を、元の値に戻してしまう。`shown` は利用者が書き換えられるが、その人が直せる項目の選び方が変わるだけなので、署名しない。 |
| ページの書き込みの応答 | App の 201 と 303 は、どちらも `Location` への 303 にして body を空にする。4xx は、App のコードと `message` をそのまま使う。 |
| 入口 | `/` は `/events` へ 303。主催者がログインしたあとは `/organizer-events` へ移す。 |
| 控えの画面 | 外へのリンクを置かない。`applicationToken` が `Referer` で外に漏れないようにする。 |
| リンクの宣言と出し分け | 各状態から行ける遷移を `#[Link]` ですべて宣言し、どれを見せるかは状態でテンプレートが決める（受付中でなければ申込の form を出さない、下書きにだけ公開と捨てるを出す）。 |
| `#[Embed]` | 使わない。body はリテラルの配列を代入する。 |
| link rel | ALPS の遷移の id をそのまま使う。`#[Alps]` の id と、リンクの rel・行き先・メソッドが `alps.json` からずれたら、`tests/Alps/AlpsReferenceTest` が落ちる（[`alps-reference-integrity`](../../../kata/alps-reference-integrity.md)）。 |

## BDR の対応表

- エンティティ: `Event(eventId, title, startsAt, endsAt, place, description, capacity, taken, status)`、`Application(applicationId, eventId, attendeeName, email, appliedAt)`
- テーブル: `organizers(id, name, email, provider, subject)`、`events(id, title, starts_at, ends_at, place, description, capacity, taken, status, created_at)`（`CHECK (capacity BETWEEN 1 AND 500)`・`CHECK (taken BETWEEN 0 AND capacity)`・`CHECK (ends_at > starts_at)`）、`applications(id, event_id FK, attendee_name, email, applied_at)`（`uq_applications_event_email (event_id, email)`）、`attempts(id, throttle_key, expires_at)`（回数の制限）

### 読み取り側（状態 → 読む SQL）

| 状態 | 読む SQL（Query のメソッド → SQL id） | 持つ値 |
|---|---|---|
| `EventList` | `EventQueryInterface::listUpcoming()` → `event_list_upcoming` | 受付中・締切で始まる前のイベント（近い順）と、それぞれの `availability` |
| `Event` | `EventQueryInterface::item()` → `event_item` | 下書きでない 1 件の全項目、`remainingSeats`（`capacity - taken`）、`availability` |
| `Application` | `ApplicationQueryInterface::item()` → `application_item`、`event_item` | 申込の 1 件と、イベントの題名・日時・場所・`availability` |
| `OrganizerEventList` | `EventQueryInterface::list()` → `event_list`（`#[Pager]`） | すべてのイベント（新しい順）、`applicationCount`（`taken`）、`page`、`lastPage` |
| `OrganizerEvent` | `event_item` | 1 件の全項目、`applicationCount`、`started`（始まったかどうか） |
| `ApplicantList` | `ApplicationQueryInterface::list()` → `application_list` | 申込者（申し込んだ順） |
| `applicantCsv`（`goApplicantCsv` の応答） | `application_list` | 申込者（申し込んだ順） |

### 書き込み側（遷移 → Command と、DB が守る不変条件）

| 遷移 | Command → SQL id | DB が守ること | 繰り返したとき |
|---|---|---|---|
| `doCreateEvent` | `EventCommandInterface::add()` → `event_add` | `status` は `draft`、`taken` は 0 で始まる | 下書きがもう 1 件できる |
| `doUpdateEvent` | `EventCommandInterface::update()` → `event_update` | `WHERE status IN ('draft', 'published', 'closed') AND starts_at > :now AND taken <= COALESCE(:capacity, capacity)`、`status = 'draft'` でなければ日時は元と同じ値だけ | 同じ結果 |
| `doDeleteEvent` | `EventCommandInterface::delete()` → `event_delete` | `WHERE status = 'draft'` | 404 |
| `doPublishEvent` | `EventCommandInterface::publish()` → `event_publish` | `WHERE status = 'draft' AND starts_at > :now AND starts_at <= :latestStart` | 同じ結果 |
| `doCloseEvent` | `EventCommandInterface::close()` → `event_close` | `WHERE status = 'published' AND starts_at > :now` | 同じ結果 |
| `doCancelEvent` | `EventCommandInterface::cancel()` → `event_cancel` | `WHERE status IN ('published', 'closed') AND starts_at > :now` | 同じ結果 |
| `doApplyEvent` | `EventCommandInterface::take()` → `event_take`、`ApplicationCommandInterface::add()` → `application_add`（同じトランザクション） | `WHERE status = 'published' AND starts_at > :now AND taken < capacity`、`CHECK (taken BETWEEN 0 AND capacity)`、`uq_applications_event_email` | 同じ `idempotencyKey` なら同じ控え、ほかは 409（もう申し込まれている） |
| `doCancelApplication` | `ApplicationCommandInterface::delete()` → `application_delete`、`EventCommandInterface::release()` → `event_release`（同じトランザクション） | `event_release` は `application_delete` が 1 行消したときだけ走る | 同じ結果（席は 1 つしか空かない） |

## 横断する Kata

どの遷移にもかかわる関心ごとに、Kata を使うかどうかを決めた。使わないものは、使う日が来たときの Kata を書いておく。

| 関心 | 決めたこと |
|---|---|
| ログインと権限 | 主催者だけがログインする。Google の OAuth で [`admin-session-login`](../../../kata/admin-session-login.md) を使う。Google が保証しないメールアドレスでは結び付けない。パスワードの要らない試用のログイン（`/dev-sign-in`）は、`dev-`・`fake-` と、ブラウザのデモの `demo-` の context だけに束縛し、環境変数では開かない。主催者は最初から `organizers` に入れておき、最初のログインで `(provider, subject)` を結び付ける。ログインの境界は [`admin-auth-boundary`](../../../kata/admin-auth-boundary.md)。Kata の Admin は主催者に読み替える。参加者の操作は、控えのリンク（[`signed-url-verification`](../../../kata/signed-url-verification.md)）だけで本人を確かめる。 |
| CSRF | ページの POST はすべて [`csrf-same-origin-protection`](../../../kata/csrf-same-origin-protection.md) で守る。ログインしない参加者の申込と取り消しも同じ。App のリソースには付けない。ログインとログアウトでトークンを捨てる。 |
| キャッシュ | 入れない。`event` は、申込のたびに変わる残りの席と、始まる時刻で変わる受付の状態を持つ。次のフェーズで、時刻で変わる値を外した App の `event` を、期限なしの [`cacheable-leaf`](../../../kata/cacheable-leaf.md) と [`cache-purge`](../../../kata/cache-purge.md) で入れる。その前に、purge より前に読んだ GET が purge のあとで保存する競合を、BEAR.QueryRepository で止められるかを調べる。 |
| 個人の情報 | 名前とメールアドレスを返すリソース（`application`・主催者の 5 つ）に `#[NoHttpCache]` を付ける（[`guarded-resource-no-http-cache`](../../../kata/guarded-resource-no-http-cache.md)）。取り消した申込の名前とメールアドレスは、行と一緒に消す。 |
| 回数の制限 | `applications` の POST に `#[RateLimiter(limit: 10, interval: '1 hour')]`（[`rate-limit-interceptor`](../../../kata/rate-limit-interceptor.md)）。キーは URI と `REMOTE_ADDR` を `EVENT_TOKEN_KEY` で HMAC-SHA256 にしたもので、アドレスそのものは残さない。`X-Forwarded-For` は信じない。先に `attempt_add` で記録してから `attempt_list` で数え、超えていれば自分の記録を消して断る。同時に来た申込も互いの記録が見えるので、上限を超えて通さない（重なったときに早めに断ることはある）。期限の過ぎた記録は、次の申込のときに古いものから 20 件まで消す（残っていても数えない）。409 で断った申込も数える（知っているメールアドレスが申し込んだかを、際限なく試させない）。400 の入力の誤りは数えない（`#[JsonSchema]` を `#[RateLimiter]` より前に置く）。超えると 429。 |
| 失敗の見せ方 | [`error-status-mapping`](../../../kata/error-status-mapping.md) で、入力の誤り（400）も含めて、理由の 1 文と戻るリンクを出す。リソースが答える前の失敗（400・403・404・503）は `ErrorPageHandler` が受け、400 は、どの項目をどう直すかの文にする。例外の中身はログだけに書く。参加者にはイベントの一覧へ、主催者には主催者の一覧へ戻す。404・409・410・429 は、アプリの body の `message` をページが出す。 |
| 時刻 | 保存と API は UTC（API は RFC 3339）。時差の付いた日時を受け取り、UTC に直して保存する。ページは日本の時刻で分まで出し、`<time datetime>` には UTC の値を残す。 |
| Markdown | 説明は Markdown のまま保存し、ページで HTML にする（[`markdown-to-html`](../../../kata/markdown-to-html.md)。`html_input: escape`、`allow_unsafe_links: false`）。App の `description` は Markdown のまま返す。 |
| アプリの外への知らせ | 作らない（[stories.md](stories.md) の「作らないもの」）。作る日が来たら [`defer-resource-request`](../../../kata/defer-resource-request.md) で、応答を返したあとに送る。 |
| 本物の DB のテスト | DB を使うテストは、`EVENT_TEST_DSN` があれば MySQL で、無ければ SQLite で流す（[`mysql-integration-test`](../../../kata/mysql-integration-test.md)）。Kata と違い、MySQL に届かなくてもテストを飛ばさない。CI は両方を流す。 |
| デモ | ブラウザの中には Google のログインも鍵も無い（[`wasm-demo`](../../../kata/wasm-demo.md)）。デモは専用の context `prod-demo-html-app` で動かす。`DemoModule` が、試用のログインを束縛し、`Origin` の確かめを外す（php-cgi-wasm は `Origin` を PHP に渡さない。CSRF のトークンは確かめる）。環境変数では切り替えないので、`prod-html-app` にどの値を渡しても試用のログインは開かない（`SignInContextTest`）。`EVENT_TOKEN_KEY` は `bin/wasm.php` に書いた公開の値で、それで作れるリンクは、そのブラウザの DB の申込だけを開く。見本の日時は、初めて開いた日とリセットした日に、`composer sqlite:up` と同じだけずらす。ずらさないと、公開したあと日がたつにつれて、申し込めるイベントが無くなる。DB は `/persist/event.sqlite3`、セッションは `/persist/event-sessions` に置き、`/?reset` はこの 2 つだけを戻す。 |
