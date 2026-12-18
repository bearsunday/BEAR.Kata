# 店の売上の取り込み（`sales-import`） — 遷移と Kata

[alps.json](alps.json) の遷移を、どの [Kata](../../../index.md) で実装するかの対応。

| 遷移 | リソース | Kata |
|---|---|---|
| `goImportList` | `GET app://self/imports` | [`api-get-hal-resource`](../../../kata/api-get-hal-resource.md) [`db-read-list-pager`](../../../kata/db-read-list-pager.md) [`hal-link`](../../../kata/hal-link.md) |
| `doUploadSales` | `POST app://self/imports` | [`file-upload-input`](../../../kata/file-upload-input.md) [`db-command-write`](../../../kata/db-command-write.md) [`db-transactional`](../../../kata/db-transactional.md) |
| `goImport` | `GET app://self/import` | [`api-get-hal-resource`](../../../kata/api-get-hal-resource.md) [`db-read-one-entity`](../../../kata/db-read-one-entity.md) [`db-result-projection`](../../../kata/db-result-projection.md) [`not-found-response`](../../../kata/not-found-response.md) |
| `doCancelImport` | `DELETE app://self/import-cancel` | [`db-command-write`](../../../kata/db-command-write.md) [`db-transactional`](../../../kata/db-transactional.md) [`state-transition-resource`](../../../kata/state-transition-resource.md) |
| `goMonthList` | `GET app://self/months` | [`api-get-hal-resource`](../../../kata/api-get-hal-resource.md) [`db-read-list-pager`](../../../kata/db-read-list-pager.md) |
| `goMonth` | `GET app://self/month` | [`api-get-hal-resource`](../../../kata/api-get-hal-resource.md) [`db-result-projection`](../../../kata/db-result-projection.md) [`not-found-response`](../../../kata/not-found-response.md) [`json-schema-validation`](../../../kata/json-schema-validation.md) |

ALPS に無い、サーバーが自分でする仕事（店長がたどる遷移ではないので、ALPS には置かない）:

| 仕事 | リソース | Kata |
|---|---|---|
| 取り込みの実行（cron が 5 分おき） | `Resource/Command/RunImports::onPost`（`php bin/command.php post /run-imports`） | [`batch-command-resource`](../../../kata/batch-command-resource.md) [`db-transactional`](../../../kata/db-transactional.md) [`db-result-projection`](../../../kata/db-result-projection.md) [`defer-conditional`](../../../kata/defer-conditional.md) [`defer-resource-request`](../../../kata/defer-resource-request.md) |
| 1 件の取り込み（`RunImports` が 1 件ずつ呼ぶ） | `Resource/Command/ImportSales::onPost`（`importId`） | [`db-transactional`](../../../kata/db-transactional.md) |
| 終わったお知らせのメール（実行の応答のあと） | `Resource/Command/SendImportNotice::onPost`（`importId`） | [`defer-conditional`](../../../kata/defer-conditional.md) の follow-up |
| 終わった取り込みのファイルの中身を消す（実行の応答のあと） | `Resource/Command/PurgeImportFiles::onPost` | [`defer-resource-request`](../../../kata/defer-resource-request.md) の follow-up |

どの遷移にも共通して使う Kata: [`error-status-mapping`](../../../kata/error-status-mapping.md)、[`alps-profile-ssot`](../../../kata/alps-profile-ssot.md)、[`alps-reference-integrity`](../../../kata/alps-reference-integrity.md)、[`app-resource-test`](../../../kata/app-resource-test.md)、[`page-resource-test`](../../../kata/page-resource-test.md)、[`hypermedia-workflow-test`](../../../kata/hypermedia-workflow-test.md)、[`app-readme`](../../../kata/app-readme.md)、[`src-layout`](../../../kata/src-layout.md)、[`wasm-demo`](../../../kata/wasm-demo.md)。ページの POST は [`csrf-same-origin-protection`](../../../kata/csrf-same-origin-protection.md)。ページの一覧は [`page-resource-list`](../../../kata/page-resource-list.md)。

## 実装の前に決めたこと

選んだ Kata の「着手前チェック」が問うことへの答え。

| 問い | 決めたこと |
|---|---|
| 失ってはいけない処理と、Defer に載せる処理 | 失ってはいけないのは、受け付けたファイルと、取り込み（売上を入れること）。上げたファイルは、`doUploadSales` の応答の前に、取り込みの行と一緒に 1 つのトランザクションで DB に保存する。取り込みは Defer に載せず、cron が起動する `RunImports` が DB から読んで行う（`#[Defer]` は at-most-once で、失敗すると再実行の機会が無い）。Defer に載せるのは、失っても売上と結果が変わらない補助の処理だけ: お知らせのメール（決まり「お知らせが届かなくても、取り込んだ売上と結果は画面で見られる。お知らせは送り直さない」）と、終わった取り込みのファイルの中身を消すこと。 |
| バッチの形 | `src/Resource/Command/RunImports.php` の `onPost`。cron が 5 分おきに `php bin/command.php post /run-imports`（`composer run-imports`）で起動する。`src/Resource/Command` には `command://self` のスキームで届く（`CommandSchemeCollectionProvider` が `app`・`page` に足す。どのコンテキストでも同じ）。バッチ専用のコンテキストは `command-cli-api-app`（本番は `prod-command-cli-api-app`）で、`CommandModule` が既定のスキームを `command://self` にし、応答を `CommandResponder` に渡す。`CommandResponder` は `bear/defer` の `DeferTransfer`（`CliResponder` で書いてから `flush()`）を呼ぶ。`DeferModule` そのものは使わない。`DeferModule` が包むのは `BEAR\Resource\TransferInterface` で、アプリが応答に使う `BEAR\Sunday\Extension\Transfer\TransferInterface` ではないため。キューと割り込み（`SyncDefer`、`DeferInterceptor`）は `AppModule` で束縛する。処理の実体は `SalesImporter` に置き、Command のリソースは起動点だけにする。テストは同じリソースを `ResourceInterface` で呼び、`DeferInterface::flush()` を自分で呼ぶ。 |
| 実行が重ならないこと | `RunImports` は、コンテキストの tmp ディレクトリの `run-imports.lock` を `flock(LOCK_EX \| LOCK_NB)` で取る。取れなければ、何もせずに 200 で終わる（前の回が続いている）。 |
| 取り込みの順と、止まったときの取り込み直し | 鍵を取ったあと、`running` と `waiting` の取り込みを、上げた日時の古い順、次に `importId` の順に 1 件ずつ行う。鍵を持っている間に `running` のものは、前の回が途中で止まったもので、もう一度最初から行う。 |
| 1 件の取り込みのトランザクション | まず `import_start`（`waiting` か `running` を `running` に）を単独でコミットし、一覧に「取り込み中」と出す。次に、売上の行（`sale_add`）、行ごとの結果（`import_line_add`）、`import_finish`（`finished` にする）を、`ImportSales::onPost` の `#[Transactional]` の 1 つのトランザクションにする（境目はリソースのメソッドに置く）。`test` のコンテキストでは、`#[Transactional]` は空のメモリ上の SQLite で始めて終える（データは `FakeSqlQuery` にある）。途中で止まると全部が戻り、売上は半分だけ入らない（決まり「取り込み中のファイルの売上は、終わってからまとめて入る」）。トランザクションの中でメールを送らない。 |
| 同じ明細 | 一意の索引 `uq_sales_line (sale_date, receipt_number, receipt_line_number)`。`sale_add` は `INSERT … ON CONFLICT DO NOTHING` で、0 行なら「取り込み済みだった行」（`duplicate`）。同じファイルの中の 2 回目は、DB に行く前に、実行中のキーの集合で見つけて「取り込めなかった行」（`failed`）にする。 |
| 番号の比べ方 | 数字だけのレシート番号・明細番号は、前の 0 を除いて保存する（`0012` → `12`、`000` → `0`）。数字以外を含む番号は、前後の空白を除いてそのまま。 |
| 文字コードと行 | 受け付けるときに UTF-8 に直して保存する。先頭の BOM を除き、UTF-8 として正しくなければ CP932（Excel の Shift_JIS）から直す。改行は CRLF と LF。ファイルを行に分けてから、1 行ずつ `str_getcsv` で読む（項目の中の改行は扱わず、その行は列の数が違って取り込めない行になる）。空の行は飛ばし、数えない。`rowNumber` は見出しを 1 とした物理的な行の番号。 |
| 受け付けないファイル | `#[InputFile(maxSize: 2_097_152, allowedExtensions: ['csv'])]`。MIME 型はブラウザと OS で違う（`text/csv`、`application/vnd.ms-excel` など）ので、`allowedTypes` に頼らず、拡張子と中身で決める。リソースでも、ファイルが無い・空・見出しが違う・明細が 1 万行を超える、を確かめて 400。違反は `ErrorFileUpload` で届き、400 にする。400 の body は、どれに当たったかを `reason`（`noFile`・`notCsv`・`empty`・`badHeader`・`tooLarge`）で返し、ページは `reason` ごとに [stories.md](stories.md) の決まりの文を出す。見出しは前後の空白を除いて 6 つの名前と比べる。 |
| 上げたファイルの置き場所 | ファイルのディレクトリには置かない。直した UTF-8 の文字列を `import_files.body` に、取り込みの行と同じトランザクションで入れる（DB とファイルの 2 か所に分けると、片方だけ残ることがある）。 |
| 行の検査 | 売上日は `YYYY-M-D` か `YYYY/M/D`（月と日は 1 桁か 2 桁）で、正しい日付で、実行した日（日本の時刻）より後でない。番号と商品名は前後の空白を除いて空でない。商品名は `mb_strlen` で 50 文字まで。数量は 0 でない整数、金額は整数で、どちらも先頭の `-` と、3 桁ごとの `,`（Excel が付ける）を許す。理由の文は [stories.md](stories.md) の「取り込めない行」の言葉で、当たった最初の 1 つを出す。 |
| 1 回の実行の結果（`db-result-projection`） | 取り込んだ行は `sales`（`import_id`・`row_number` 付き）に、取り込み済みだった行と取り込めなかった行は `import_lines` に残す。`import_lines` は `fail_reason` が `NULL` なら取り込み済みだった行、あれば取り込めなかった行。結果の種類を列に持たないので、表（と Fake の表）の項目はどれも ALPS の名前になる。`import_line_list` は 2 つの表を合わせ、行ごとの結果を `imported`・`duplicate`・`failed` の式で返す。`ImportLineQueryInterface::list()` は `ImportOutcome`（`PostQueryInterface`）を返し、`imported()`・`duplicates()`・`failed()` と 3 つの数を持つ。結果の画面、お知らせのメール（最初の 10 行）、`RunImports` の応答が、同じ `ImportOutcome` を読む。テンプレートとリソースで同じ絞り込みを書かない。中身（`rowText`）と理由は取り込めなかった行だけに残す。 |
| 取り込みの一覧の数 | 3 つの数は保存せず、`import_list` が `sales` と `import_lines` を数える。終わるまでは `null` で、画面は数を出さない。 |
| お知らせのメール（`defer-conditional`） | `RunImports` が 1 件を終えるたびに、`DeferInterface::add()` で `SendImportNotice`（`importId`）を積む。その回に終わった取り込みが無ければ、何も積まない。実行の応答を書いたあと、`DeferTransfer` が `flush()` で送る。件名と本文は `ImportOutcome` で決め、取り込めなかった行があるときだけ、件名に「取り込めなかった行があります」と付け、最初の 10 行と理由を書く。送れなかったら、`SyncDefer::flush()` が残りのお知らせとファイルの後始末を終えてから `DeferFlushException` を投げる。`bin/command.php` は応答のあとにエラーの本文を出して終了コード 1 で終わるので、cron のログに残る。送り直さない（at-most-once）。取り込んだ売上は、その前にコミットしてある（`tests/Rule/NoticeFailureTest`。届かない `MAILER_DSN` で `bin/command.php` を流し、終了コード 1 と、取り込みと後始末が済むことも確かめた）。 |
| ファイルの中身を消す（`defer-resource-request`） | `RunImports::onPost` に `#[Defer(['doPurgeImportFiles'])]` と `#[Link(rel: 'doPurgeImportFiles', href: 'command://self/purge-import-files', method: 'post')]`。`command://` の rel は店長がたどる遷移ではないので、ALPS には置かない（`tests/Alps/AlpsReferenceTest` は App のリソースの rel だけを ALPS と照らす）。毎回の実行の応答のあとで、終わった取り込みの `import_files` を全部消す。消し損ねても、次の回で消える。 |
| メールの送り方と宛先 | アプリの `NoticeMailerInterface` 越しに送る。`MAILER_DSN` があれば `symfony/mailer` で送る（`SymfonyNoticeMailer`）。差出人は `SALES_NOTICE_FROM`、宛先は `SALES_NOTICE_TO` の 1 つ、結果の画面へのリンクは `SALES_APP_URL` + `/import?importId=…`。`MAILER_DSN` が無い開発では、コンテキストのログのディレクトリの `notice.log` に書く（`LogNoticeMailer`）。テストでは、送った内容を記録する `FakeNoticeMailer` に束縛する。 |
| 取り込みの番号 | 自然キーは無い。`importId` はアプリが INSERT の前に発行する UUID（`IdGeneratorInterface`）。`lastInsertId` は使わない。上げた日時は注入した時計（`ClockInterface`、`DateTimeImmutable`）から読む。 |
| `doUploadSales` の応答 | 201 と `Location`（`/import?importId=…`）。ページは 303 でその画面へ移し、待っている状態の「受け付けました」を出す。ALPS が unsafe なので、同じファイルをもう一度上げると、もう 1 つの取り込みとして受け付ける（行は取り込み済みに数える）。 |
| 取り消し（`doCancelImport`） | 遷移の専用のパス `import-cancel`。App は DELETE、ページは同じパスに POST。`#[Transactional]` の中で、`import_cancel`（`WHERE status = 'finished'`）が 1 行なら、その取り込みの `sales`・`import_lines`・`import_files` を消す。外部キーの CASCADE に頼らない。待っている・取り込み中なら 409。もう無いとき（取り消したあと、または無い番号）は、ALPS が idempotent で「もう一度取り消しても同じ結果」なので、409 にも 404 にもせず、成功と同じく `/imports` へ 303。 |
| 書き込みの応答 | 作成は 201 と `Location`。取り消しは `rt` の `ImportList` へ 303 と `Location: /imports`。303 の body は空。400・404・409 は `message` を持つ body。 |
| 取り込みの一覧 | 上げた日時の新しい順、次に `importId`。1 ページ 20 件で固定（`#[Pager]`）。範囲外の `page` は最初か最後のページに丸める。body のキーは ALPS の `page`・`lastPage`。 |
| 月の一覧 | `substr(sale_date, 1, 7)` でまとめ、月の新しい順。1 ページ 20 か月で固定。範囲外の `page` は丸める。売上が 1 行も無ければ空の一覧。 |
| 月の売上 | `month` は JSON Schema で `^[0-9]{4}-(0[1-9]\|1[0-2])$`、違えば 400。商品名ごとに数量と金額を足し、金額の多い順（同じ金額の並びは決めない）。`MonthSales`（`PostQueryInterface`）が商品の行と `total()` を持つ。行が無ければ 404。 |
| 1 件の取り込み | `import_item` が無ければ 404。取り消した取り込みも行が無いので 404。 |
| 日時 | 保存と API は UTC（API は RFC 3339）。ページは日本の時刻で分まで出す。「今日」は日本の時刻の日付で、実行した時の時計で決める。 |
| リンクの宣言と出し分け | 各状態から行ける遷移を `#[Link]` で全部宣言し、どれを見せるかは状態でテンプレートが決める（終わった取り込みにだけ取り消しの form を出す）。link rel は ALPS の遷移の id。 |
| `#[Embed]` | 使わない。body はリテラルの配列を代入する。 |
| ALPS の置き場所 | 意味の SSOT はアプリのディレクトリ直下の `alps.json`。Kata 本体もリポジトリ直下の `alps.json` に置く。`#[Alps]` の参照の検査（`alps-reference-integrity`）は、このファイルを読む。 |
| デモ（`wasm-demo`） | ブラウザの中には cron もメールも無い。cron の代わりに、`bin/wasm.php` が、受け付けた上げる要求（`POST /imports` が 303）の応答を書いたあとで `command://self/run-imports` を 1 回呼び、積んだもの（お知らせ、ファイルの中身を消す）を `flush()` する。上げたファイルは先に保存され、取り込みはその保存したファイルから行う。`MAILER_DSN` を付けずに compile するので、お知らせは `notice.log` に書かれ、メールは出ない。`#[InputFile]` は `allowedTypes` を使わないので `mime_content_type()` を呼ばず、`fileinfo` の代わりは要らない。DB は `/persist/sales-import.sqlite3`、セッションは `/persist/sales-import-sessions` に置き、`/?reset` はこの 2 つだけを戻す。 |

## BDR の対応表

- エンティティ: `Import(importId, fileName, uploadedAt, importStatus, importedCount, duplicateCount, failedCount)`、`ImportLine(rowNumber, outcome, rowText, failReason)`（`outcome` は SQL の式で、表には無い）、`MonthTotal(month, monthTotal)`、`ProductSales(productName, quantity, amount)`
- Result: `ImportOutcome`（`ImportLine` の集まり）、`MonthSales`（`ProductSales` の集まりと `total()`）
- テーブル: `imports(id, file_name, uploaded_at, status)`（`CHECK (status IN ('waiting', 'running', 'finished'))`）、`import_files(import_id, body)`、`import_lines(import_id, row_number, row_text, fail_reason)`（主キー `(import_id, row_number)`）、`sales(sale_date, receipt_number, receipt_line_number, product_name, quantity, amount, import_id, row_number)`（`uq_sales_line (sale_date, receipt_number, receipt_line_number)`、`CHECK (quantity <> 0)`）

### 読み取り側（状態 → 読む SQL）

| 状態 | 読む SQL（Query のメソッド → SQL id） | 持つ値 |
|---|---|---|
| `ImportList` | `ImportQueryInterface::list()` → `import_list`（`#[Pager]`） | 取り消していない取り込み（新しい順）と、終わったものの 3 つの数、`page`、`lastPage` |
| `Import` | `ImportQueryInterface::item()` → `import_item`、`ImportLineQueryInterface::list()` → `import_line_list` | 1 件と 3 つの数、取り込めなかった行（行の順） |
| `MonthList` | `MonthQueryInterface::list()` → `month_list`（`#[Pager]`） | 月（新しい順）と月の合計、`page`、`lastPage` |
| `Month` | `MonthQueryInterface::item()` → `month_item` | 商品ごとの数量と金額（金額の多い順）と、月の合計 |

### 書き込み側（遷移 → Command と、DB が守る不変条件）

| 遷移 | Command → SQL id | DB が守ること | 繰り返したとき |
|---|---|---|---|
| `doUploadSales` | `ImportCommandInterface::add()` → `import_add`、`ImportFileCommandInterface::add()` → `import_file_add`（同じトランザクション） | `status` は `waiting` で始まる。ファイルの中身は取り込みの行と一緒にしか入らない | もう 1 つの取り込みとして受け付ける（行は取り込み済みに数える） |
| `doCancelImport` | `ImportCommandInterface::cancel()` → `import_cancel`、`SaleCommandInterface::deleteByImport()` → `sale_delete_by_import`、`ImportLineCommandInterface::deleteByImport()` → `import_line_delete_by_import`、`ImportFileCommandInterface::delete()` → `import_file_delete`（同じトランザクション） | `import_cancel` は `WHERE status = 'finished'`。あとの 3 文は `import_cancel` が 1 行消したときだけ走る | 同じ結果（`/imports` へ 303） |

## 取り込みの実行（ALPS の外の書き込み）

店長の遷移ではないので、上の表に入れない。手順 9 では、この表からも SQL を書く。

| 仕事 | Command → SQL id | DB が守ること | 繰り返したとき |
|---|---|---|---|
| 取り込みを始める | `ImportCommandInterface::start()` → `import_start` | `WHERE status IN ('waiting', 'running')` | 鍵の中なので、同じ取り込みを 2 つの実行が同時に行わない |
| 行を入れて終える | `SaleCommandInterface::add()` → `sale_add`、`ImportLineCommandInterface::add()` → `import_line_add`、`ImportCommandInterface::finish()` → `import_finish`（同じトランザクション） | `uq_sales_line` と `ON CONFLICT DO NOTHING`。`import_finish` は `WHERE status = 'running'` | 途中で止まると全部が戻り、次の回に最初から行う |
| ファイルの中身を消す | `ImportFileCommandInterface::purgeFinished()` → `import_file_purge_finished` | 終わった取り込みのものだけ | 何度消しても同じ |
| 読むもの | `ImportQueryInterface::listPending()` → `import_list_pending`（取り込みの番号だけ）、`ImportFileQueryInterface::item()` → `import_file_item`、`ImportLineQueryInterface::list()` → `import_line_list` | `running` と `waiting` を、上げた日時の古い順、次に `importId` | — |

## 横断する Kata

どの遷移にもかかわる関心ごとに、Kata を使うかどうかを決めた。使わないものは、使う日が来たときの Kata を書いておく。

| 関心 | 決めたこと |
|---|---|
| ログインと権限 | 作らない。使うのは店長 1 人で、お店は 1 つ（[stories.md](stories.md) の「作らないもの」）。人やお店で分けるなら [`admin-session-login`](../../../kata/admin-session-login.md)、[`admin-auth-boundary`](../../../kata/admin-auth-boundary.md)、[`resource-permission-authorization`](../../../kata/resource-permission-authorization.md)。 |
| CSRF | ページの POST（ファイルを上げる、取り消す）を [`csrf-same-origin-protection`](../../../kata/csrf-same-origin-protection.md) で守る。ログインは無いが、同じブラウザで開いた別のサイトから送らせない。App のリソースと CLI のリソースには付けない。付け忘れを見つけるテストを入れる。 |
| キャッシュ | 入れない。取り込みのたびに一覧と月の売上が変わり、読むのも 1 人だけ。月の売上を速くしたい日が来たら、取り込みと取り消しで消す [`cacheable-leaf`](../../../kata/cacheable-leaf.md) と [`cache-purge`](../../../kata/cache-purge.md)。 |
| 失敗の見せ方 | [`error-status-mapping`](../../../kata/error-status-mapping.md)。受け付けないファイルの 400 は `reason` ごとに、404・409 は状態ごとに、[stories.md](stories.md) の「失敗したときの見せ方」の文を、ページが `partial/Message` で取り込みの一覧へのリンクと一緒に出す。入力の誤り（JSON Schema に合わない月や番号、番号が無い）の 400、CSRF で断った 403、無いパスの 404 は、`QiqErrorModule` が `templates/Error.php` を描き、`$code` ごとに stories.md の文を出す。エラーの JSON とサーバのパスは出さない（`tests/Http/ErrorPageTest`）。 |
| 入口 | `/` は `/imports` へ 303。`/` のページはテンプレートを持たない。 |
| 時刻 | 保存と API は UTC（API は RFC 3339）。ページは日本の時刻で分まで出し、`<time datetime>` には UTC の値を残す。売上日は日付だけなので変換しない。 |
| 実行の形 | HTTP で受け付け（`doUploadSales`）、CLI で実行し（`RunImports`）、実行の応答のあとに補助の処理をする（Defer）。失ってはいけない処理を Defer に載せない。 |
