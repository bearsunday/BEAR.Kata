# サンプルアプリを 12 本にする計画

2026-12-25 に、下の 7 本に 5 本を足して 12 本にすると決めた。足す 5 本は「足す 5 本」の節にある。その節のほかは、7 本を決めたときの記録のまま残す。

2026-12-18 に決めた。サンプルアプリを 7 本にし、[Kata 索引](../../index.md) の 74 本のうち 68 本をどれかのアプリで使う。8 本目（イベントソーシングのアプリ）は将来の目標にする。

新しい 4 本の題材は、12-17 に粗いストーリーの形で決めた（下の「新しい 4 本の題材」）。決まりは、作るときに [手順書](../ja/story-driven.md) の手順 1 で決める。1 本ずつ wasm で動くところまで作ってから、次へ進む。

## 新しい 4 本の題材

利用者が最初に書いてくるような、粗いストーリーのまま残す。

- **配信: 商店街のお知らせ** — [MyVendor.StreetNotices](https://github.com/bearsunday/MyVendor.StreetNotices) として 12-18 に作った。12-20 に、商店街のホームページが読み込む新しいお知らせの一覧と、買い物に来る人のページのキャッシュを足した（[PR #8](https://github.com/bearsunday/MyVendor.StreetNotices/pull/8)）。
  - 事務局として、セールやお休みのお知らせを載せたい。チラシを配るのが大変なので。
  - 買い物に来る人として、新しいお知らせを見たい。
  - 買い物に来る人として、お店のページで、そのお店のお知らせも見たい。
  - 事務局として、お知らせを直したり消したりしたい。
  - 1 つのお知らせに何軒もお店が出ることがある。
- **API: 取引先に出す在庫と注文**
  - 取引先として、在庫を自分のところのシステムから見たい。いちいち電話で聞かなくていいように。
  - 取引先として、注文を出したい。あとで数だけ変えることもある。
  - 経理として、その月の注文を CSV でほしい。エクセルで締めるので。
  - 担当として、誰がいつ注文を変えたかをあとで見たい。もめたときのため。
  - 倉庫として、夜に棚卸しの数をまとめて入れたい。
  - AI のアシスタントからも在庫を聞けるといい。
- **合成: 朝の 1 画面（社内ポータル）**
  - 社員として、朝いちばんに、今日やること・承認待ち・今週のイベントを 1 つの画面で見たい。3 つ開くのが面倒なので。
  - 社員として、そこからそれぞれの画面に飛びたい。
  - 部長として、自分が承認しないといけないものをいちばん上に出してほしい。
  - 遅いのはいや。
- **バッチ: 店の売上の取り込み** — [`examples/apps/sales-import`](../../examples/apps/sales-import/README.md) として作った。
  - 店長として、レジから出した売上の CSV を毎日上げたい。手で打ち込むのをやめたい。
  - 店長として、月ごとの売上を見たい。仕入れを決めるため。
  - 店長として、取り込めなかった行を知りたい。直して上げ直すので。
  - 取り込みが終わったら知らせてほしい。
  - 間違えて同じファイルを 2 回上げちゃうかも。

## 7 本と順番

| 順 | アプリ | 受け持つ形 | 防ぐ誤り | 足す Kata |
|---|---|---|---|---|
| 0 | todo（直す） | 1 人で使う、HTML と HAL | — | `cacheable-leaf`、`cache-purge` |
| 0 | approval（直す） | ログインと役割、状態の遷移と履歴 | — | `session-cookie-hardening` |
| 1 | event（実装する） | HTML、ログインする主催者とログインしない参加者、定員 | — | `mysql-integration-test` |
| 2 | 配信 | 公開の読み物を HTML と HAL で出す。自分の DB、多対多、依存が変わるまでキャッシュ | TTL や手書きの消去に頼る | 8 本 |
| 3 | API | HAL・CSV・CLI・Tool で出す。Page を持たない | 要らない Page を作る | 10 本 |
| 4 | 合成 | 自分の DB を持たず、ほかのアプリを読み合わせる | 要らない DB を作る | 3 本 |
| 5 | バッチ | HTTP で受け付け、CLI で実行し、応答のあとに補助の処理をする | 失ってはいけない処理を Defer に載せる | 4 本 |

数え方：既存の 3 本が使う 32 本（[アプリの README](../../examples/apps/README.md) の「Kata からアプリを引く」）に、下の 36 本を足して 68 本。残る 6 本は「使わない Kata」に理由を書いた。

## 足す 5 本（2026-12-25）

役立てる先は LLM の訓練。10 本の候補を「いまのアプリにない判断を教えられるか」で選んだ。題材だけが違うアプリは足さない、という 12-18 の決まりは変えない。

| アプリ | 新しく教える判断 | 防ぐ誤り | 先に書く Kata |
|---|---|---|---|
| 顧客台帳（複数の会社で使う） | 会社ごとのデータの分離、同じ顧客を 2 人が同時に直したときの扱い | ほかの会社の行が見える。先に保存した人の変更が黙って消える | 会社ごとの分離、同時編集の衝突 |
| 注文と支払い | 決済サービスからの通知の検証、同じ通知が 2 回来たときの扱い、購入時の価格の保存 | 偽の通知を信じる。二重に処理する。あとの値上げで過去の注文の金額が変わる | 外からの通知を 1 回だけ受ける |
| 予約（会議室など） | 時間帯の重なりを防ぐ、取り消せる期限 | 調べてから書くまでの間に、同じ時間がもう 1 件入る | 着手前に決める |
| 見積と請求書 | 金額の端数と税、連番、発行したあとは変えない書類 | 金額を小数で計算する。発行した請求書を上書きする | 着手前に決める |
| アンケート | 利用者が決める質問、匿名の回答と集計 | 質問ごとに列を足す。匿名のはずの回答から人が分かる | 着手前に決める |

どれも、作る前に手順書の手順 1 で粗いストーリーと決まりを書く。計画の Kata が要る決まりを、ストーリーに 1 行ずつ入れる（12-19 の試行で分かったこと）。Kata の名前と技術の語は書かない。

順番は、先の 7 本の残り（event、API、合成）を作ってから決める。

### 見送った候補

- 問い合わせ窓口：担当と状態の管理が approval と重なる。
- 在庫の台帳：API のアプリと重なる。
- 経費・家計簿：集計が sales-import と重なる。
- 社内 Wiki：同時編集は顧客台帳で扱う。残りは CMS と重なる。
- ブログ・写真共有：CMS と重なる。

### 本数の根拠と、まだ分からないこと

12 は、教える判断の種類から出した数。訓練の効果は測っていない。

次の 2 つは 12-25 の提案で、まだ決めていない。

- できたアプリに、あとから決まりが変わる変更を 2〜3 回加え、その差分も教材にする。
- 訓練に使わないストーリーを 3 本ほど非公開で残し、評価に使う。その成績が伸びなくなったら、アプリを足すのをやめる。

## 計画の Kata がストーリーから選ばれるか（12-19 の試行）

配信と API に割り当てた Kata の多くは、エージェントがストーリーを読んでも選ばない。配信と API の 3 本で、計画の Kata のうち選ばれたものを数えた。試行の 2 本は、手順 3 の `kata.md` で数えた。

| アプリ | ストーリー | 選ばれた | 選ばれなかった |
|---|---|---|---|
| 商店街のお知らせ（配信、MyVendor.StreetNotices） | 上の粗いストーリー | `db-link-table-sync` | `hal-embed`、`cache-embed-dependency`、`cache-body-derived-dependency`、`cacheable-response`、`donut-cache`、`conditional-request-304`、`crawl-data-loader` |
| レシピ集（配信の試行） | 監督が 12-19 に書いた | `cache-body-derived-dependency`、`db-link-table-sync` | `hal-embed`、`cache-embed-dependency`、`cacheable-response`、`donut-cache`、`conditional-request-304`、`crawl-data-loader` |
| 在庫の台帳（API の試行） | 監督が 12-19 に書いた。上の「取引先に出す在庫と注文」ではない（監督が 12-18 の判断を読み落とした） | `api-patch-partial-update`、`api-options-method`、`apidoc-llms-generated`、`tool-use-instrument` | `content-negotiation`、`cli-resource`、イベントソーシングの 4 本 |

選ばれなかった理由（`kata.md` に書かれた判断）:

- 埋め込み（`hal-embed`・`cache-embed-dependency`・`crawl-data-loader`）: 一覧の行に関連の値（先生の名前）を足すだけなので、JOIN した 1 本の SQL で読んだ。関連の側（先生・お店）を単独で直す話がストーリーに無いので、子ごとに依存を持つ理由が無い。
- `cacheable-response`・`donut-cache`・`conditional-request-304`: HTTP のキャッシュも、ページの一部だけが変わることも、決まりが求めていない。
- `content-negotiation`: 月末の在庫の CSV を、JSON の一覧とは別の専用のパス（`stream-response`）にした。同じものを JSON と CSV の両方で受け取る話が無い。
- `cli-resource`: 夜の棚卸しも HTTP の PUT にした。サーバーの上でネットワークを通さずに流す、という決まりが無い。
- イベントソーシングの 4 本: 誰がいつ数を変えたかを、入出庫の記録（業務のデータ）として表に持った。在庫の台帳では、変えた記録そのものが台帳の中身で、観測のイベントではない。

見直しの案（オーナーの判断を待つ）:

1. 計画の Kata を使わせたいアプリでは、粗いストーリーに、その Kata が要る決まりを 1 行書く。Kata の名前と技術の語は書かない。候補:
   - `hal-embed`・`cache-embed-dependency`: 「お店の名前や営業時間を直したら、そのお店が出ているお知らせにもすぐ出る」
   - `conditional-request-304`: 「教室のホームページは数分ごとに新しい一覧を読みに来る。変わっていないときは、中身を送り直さない」
   - `content-negotiation`: 「同じ月末の在庫を、システムは JSON で、経理は表計算で開ける形で受け取る」
   - `cli-resource`: 「夜の棚卸しの取り込みは、台帳のサーバーの上で、ネットワークを通さずに流す」
   - `donut-cache`・`cacheable-response`・`crawl-data-loader`: 自然に求める決まりが、まだ見つからない。見つからなければ「使わない Kata」に移す
2. イベントソーシングの 4 本は API から外し、8 本目の条件（履歴から状態を作り直すことが要るストーリー）がそろうまで待つ。
3. 68 本の数え方は、1 と 2 が決まってから数え直す。

## 0. 既存のアプリを直す

- todo：キャッシュを入れた（12-25）。ToDo 1 件とそのページを期限なしで保存し、書き込みが消す（`#[Cacheable(expiry: 'never')]`・`#[Purge]`・`#[DependsOn]`）。一覧は保存しない。決めたことは `examples/apps/todo/kata.md` の「横断する Kata」。キャッシュの 2 本を todo に置くのは、オーナーの 12-16 の判断。配信でも使う。
- approval：cookie の属性（secure・SameSite・寿命）を配備に任せず（`examples/apps/approval/README.md:23`）、`session-cookie-hardening` に沿ってアプリで決める。ログアウトで cookie を失効させる。
- `examples/apps/README.md` の冒頭の「承認ワークフローとイベントの告知と参加申込は設計だけ」を直す。approval はもう実装がある。
- `kata/event-extraction.md:9` の Use when を「書き込みを記録し、あとで絞り込んで読みたい」にする。Do not に「時刻・ID・操作した人が params にない操作を、再実行できると言わない」を足す。理由は「8 本目」の節の事実。
- `auth-oauth-flow` の参照実装で state を確かめる。今は `src/Resource/App/Auth.php:35` が state なしで認可 URL を作り、`src/Auth/GoogleAuthProvider.php:37` が `$state` を見ない。Status は showcase のまま。

## 1. event

- 設計（手順 1〜3）はある。手順 4 から作る。
- `mysql-integration-test` を使う。ただし CI に MySQL がない（`.github/workflows` に 0 件）。Kata は MySQL に届かないと suite を飛ばす（`kata/mysql-integration-test.md:15`）。CI に MySQL のジョブを足す（下の 3）。
- キャッシュを今回入れる（下の 4）。`examples/apps/event/kata.md:97` の「次のフェーズ」は、event を作るときに直す。その前に、purge より前に読んだ GET が purge のあとで保存される競合を、BEAR.QueryRepository で止められるかを調べる。

## 2. 配信

- Kata：`hal-embed`、`cache-embed-dependency`、`cache-body-derived-dependency`、`cacheable-response`、`donut-cache`、`conditional-request-304`、`db-link-table-sync`、`crawl-data-loader`。
- `crawl-data-loader` は安定版で使える。`bear/resource` 1.37.1 に DataLoader がある。
- golden はキャッシュなしで取る。キャッシュのある run のログは観測用で、キャッシュのない run が記録しない読み込みも記録する（12-20 のオーナーの前提）。書き込みのあとにページが新しくなることは、golden とは別のテストで確かめる（StreetNotices の `tests/Story/CacheFreshnessTest.php`）。
- purge の競合は、StreetNotices では BEAR.QueryRepository 1.22.0 の限界として `kata.md` に書き、アプリでは直していない。
- 12-20 の StreetNotices の `kata.md` が名を挙げる計画の Kata は、`db-link-table-sync` だけ。キャッシュは、todo に置く `cacheable-leaf`・`cache-purge` で作った。
- StreetNotices で見つかったライブラリの課題の候補（12-20）：skeleton の `Bootstrap` が経路の前に呼ぶ `isNotModified()` は、メソッドも URI も見ない（保存済みの ETag を付けた POST が 304 で終わり、書かれない。`prod-html-app` で再現）。ストアの purge が `false` を返しても、`CommandInterceptor` は失敗にしない。purge が失敗したあとのやり直しが、書き込みを繰り返す。todo・approval・sales-import と CMS の `Bootstrap` も同じ形。

## 3. API

- Kata：`content-negotiation`、`api-patch-partial-update`、`api-options-method`、`apidoc-llms-generated`、`tool-use-instrument`、`cli-resource`、`resource-observation-bridge`、`event-extraction`、`event-store-persistence`、`event-filter-replay`。
- 画面のないアプリの手順 4（ワイヤーフレーム）・5（Fake データの承認）・10（HTML ページ）を手順書に書いた（枝 `story-driven-trial-gaps`）。在庫の台帳の試行で手順 10 まで確かめた。`mock/api/` の見本と、できた応答を比べる手順はまだ無い。
- 2 段で作る。イベントソーシングなしで golden を作り、同じ golden のまま観測のコンテキストを足して記録する。イベントソーシングは記録と絞り込みにだけ使う。
- 削除は 204 を返す（`kata/api-delete-no-content.md`）。
- トランザクションの境目のテスト：2 つ書く操作を途中で失敗させ、状態もイベントも増えないことを確かめる。
- `alps-reference-integrity` はこのアプリで初めて入れ、以後のアプリでも使う。todo と approval は `#[Alps]` を使っていない（0 件）。
- 認証: 外の発行者のトークンを確かめて `UserInterface` に写す Kata を、このアプリの前に足す（12-18 のオーナーの判断）。

## 4. 合成

- Kata：`import-app`、`async-embed-parallel`、`web-context-param-binding`。
- 先の 2 つを確かめた（2027-01-02）。
  - Kata のアプリは composer の path repository で入れられ、`ImportAppModule` で本物の DB を読める。approval と event の `bear/csrf` は、同じ版を入れられるようにそろえる。
  - import したアプリへの `#[Embed]` は、直接書くと HAL では順に動き、自アプリのリソースで包むと並列になる。300ms の GET 3 つで、順に約 910ms、並列 480ms（2 回目から約 305ms）。出力は同じ。
  - 並列の worker ではセッションが使えないので、ログインの要る approval は並列に載せない。各画面へのリンクは、包んだリソースに書く。
- 作る前に、todo にリストをまたいで期限で引く GET を足す。今の `/todos` は `listId` が要る。
- `async-embed-parallel` は ZTS と ext-parallel が要る。wasm では順に動かし、CI では並列に動かして、同じ golden になることを確かめる。

## 5. バッチ

- Kata：`batch-command-resource`、`defer-resource-request`、`defer-conditional`、`db-result-projection`。
- 失ってはいけない処理は、保存してから CLI のリソースで実行する。Defer に載せるのは、応答のあとの補助の処理と、条件つきの補助の処理だけ。
- `db-result-projection` で、1 回の実行の結果を成功・失敗・件数に分ける。

## 横断の 7 本

`wasm-demo`、`app-readme`、`alps-profile-ssot`、`app-resource-test`、`page-resource-test`、`hypermedia-workflow-test`、`alps-reference-integrity`。新しいアプリはどれも使う。Page のない API は `page-resource-test` を使わない。

## 使わない Kata（6 本）

- `db-array-row-comparison`、`db-sqlquery-orchestration`、`db-raw-pdo-comparison`：比べるための Kata で、アプリの型ではない（`index.md:66-68`、comparison-only）。
- `form-validation-webform`：正規形 `admin-prg-form` の別方式で、同じ境界で併用しない（`kata/form-validation-webform.md:11`）。アプリに入れると、正規形が 2 つあるように見える。
- `aop-validation-valid`：正規形は `json-schema-validation`（`kata/aop-validation-valid.md:10`）。理由は上と同じ。
- `auth-oauth-flow`：参照実装の `app://self/auth` を呼ぶのはテスト（`tests/Resource/App/AuthTest.php`）だけで、ページのログインは `admin-session-login` が受け持つ（`kata/auth-oauth-flow.md:191`。`src/Resource/Page/Admin/Login.php` と `Callback.php` は `AuthInterface` を直に注入する）。App の Auth はトークンを捨て（`src/Resource/App/Auth.php:57`）、state を確かめないので、API に置いても state を確かめる場所がない。手本にするなら、先に手順 0 で state の確認を直す。

## 8 本目（イベントソーシング）は将来の目標

次の 2 つがそろったら作る。

1. Kata を 2 本足す。
   - 結果が params だけで決まる書き込み。時刻・ID・操作した人を誰が渡すかを決める。
   - 記録した操作の再実行。
2. 履歴から状態を作り直すことが要るストーリーがある。

今作らない理由（コードで確かめた事実）：

- BEAR.EventSourcing 0.5.0 の README：再実行は使う側のアプリのコード（5 行目）。イベントになるのは一番外側のリクエストだけ（93 行目）。ハンドラは決定的でなければならず、時計・乱数・外部の読み取りは params で渡す（112 行目）。1 つのリクエストがトランザクションの境目（113 行目）。outbox はない（115 行目）。
- 記録されるのはリクエストの query だけ（`src/Resource/SemanticLogInvoker.php:60`）。todo と approval は ID と時刻を注入した生成器と時計から、操作した人を session から得るので、どれもイベントに残らない。
- イベントソーシングの Kata 4 本（`resource-observation-bridge`・`event-extraction`・`event-store-persistence`・`event-filter-replay`）に、記録した操作の再実行は出てこない（`newRequest|replayable|再実行|re-execut` の grep が 0 件）。`event-filter-replay` の replay は、記録したイベントを絞り込んで状態の変化を投影すること。

## オーナーの判断

12-18 に決まったもの:

1. 外の発行者のトークンを確かめ、`UserInterface` に写す Kata を、API の前に足す。
2. 削除の応答は API だけ 204 にする。todo と approval は 303 のまま（`examples/apps/todo/src/Resource/App/Todo.php:83`・`Todos.php:111`・`TodoClear.php:30`、`examples/apps/approval/src/Resource/App/RequestDiscard.php:38`）。

12-25 に決まったもの:

3. CI に MySQL のジョブを足す。`mysql-integration-test` は外さず、68 本のまま。
4. event のキャッシュは、次のフェーズに回さず今回入れる。

## 選んだ経緯

### 始まり

2026-12-16 に Claude のセッションが 7 本を出した。todo・approval・event に、キャッシュで読む配信、API だけのアプリ、取り込みと集計、履歴を正とするアプリを足す案。違いを測る軸は 5 つ。出力の形、使う人、状態の持ち方、読み書きの比、実行の形（HTTP・CLI・応答のあと）。

### オーナーの求め

アプリは次の 5 つの役に立つこと。

1. エージェントの正規の手本
2. ガードレール（誤った形を選ばせない）
3. ファインチューニングの材料
4. ストーリー → ALPS → Fake → SQL → リソースの道具を試す台
5. リリース前の結合試験（wasm で動かす）

委員会に渡した決まり：何でも入った大きなアプリを作らない。題材だけが違うアプリを足さない。1 本ずつ wasm まで作る。どの Kata もどこかのアプリで自然に使う。比べるための Kata は外す。

### 委員会

2026-12-18、3 社の最上位のモデル（Claude Fable 5.2、OpenAI gpt-6.3-astra、Google gemini-4-neon）に同じ依頼文を渡した。議長（Claude Opus 5.5）が互いの答えを渡し、割れた点はコードで確かめた事実を添えて訊き直した。

| 回 | 訊いたこと | 結果 |
|---|---|---|
| 1 | 7 本はよいか、ほかの案は | Fable は 5 本と条件つきのイベントソーシング、Astra は 8 本、Gemini は 7 本 |
| 2 | ほかの 2 人の案を読んで | 配信・API・合成・バッチを足すこと、比べるための 3 本と WebForm・Valid を外すこと、既存の直しを先にすることがそろった |
| 3 | 残った A〜G | 順番（既存の直し → event → 配信 → API → 合成 → バッチ）、`db-result-projection` はバッチ、`alps-reference-integrity` は API から横断、トークンの Kata は API の前に足す |
| 4 と追加の問い | イベントソーシングと `auth-oauth-flow` | どちらも下の事実で決まった |

### 割れた点と決め手

- **イベントソーシングを独立の 8 本目にするか**：Astra と Gemini は 8 本目を求めた（決定的なハンドラとトランザクションの境目は、コンテキストの差し替えでは試せない）。Fable は API の観測のコンテキストにして 7 本を求めた。「8 本目」の節の 3 つの事実（再実行の Kata がない、query しか記録しない、外側のリクエストだけがイベントになる）を見て、2 人とも 7 本に移った。独立させると、履歴を見たいだけの話にイベントソーシングを選び、時刻を引数で受ける形を普通のアプリに写す誤りが出る（Fable）。
- **`auth-oauth-flow` をどこで使うか**：event → API → 外す、と動いた。event の主催者のログインは Page の `admin-session-login` と決まっていて（`examples/apps/event/kata.md:95`）、App の認証リソースを呼ぶ人がいない。approval も Page から IdentityProvider を直に呼ぶ。API に置く案は、App の Auth がトークンを捨て state を確かめない事実で消えた。API の認証は、トークンを確かめるだけの新しい Kata（判断 1）が受け持つ。
- **WebForm と Valid**：Astra はバッチで使う案（繰り返す項目は WebForm、項目間の検証は Valid）を出した。Fable と Gemini は外す案で、Kata 自身が正規形の別方式と書いていることから外すことにそろった。
- **キャッシュの 2 本**：Astra と Gemini は配信、Fable は todo を求めた。オーナーの 12-16 の判断（todo にキャッシュを入れる）で todo にし、配信でも使う。

### 結果

「取り込みと集計」を、自分の DB を持たない合成と、受け付けて実行するバッチに分けた。「履歴を正とするアプリ」は、上の条件がそろうまで 8 本目として先に送った。
