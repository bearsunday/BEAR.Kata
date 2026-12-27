# 手順を戻るとき

先へ進んでから、前の成果物を直すことがある。これを戻り（back-edge）と呼ぶ。この付録は、このアプリで起きた 11 件の戻りと、番号を付けない 1 件（リストの名前を直す・消すストーリー）を、見つけた場所、変えたファイル、今の手順で防ぐ規則の順に記す。

手順書では[途中で見つかった欠け](../../../../docs/ja/story-driven.md#gaps)と[ストーリーを変えるとき](../../../../docs/ja/story-driven/change.md#change)にあたる。

## 戻りとは

ある章の作業で、前の章の成果物に足りないものや誤りが見つかる。前の成果物を直し、それに依存する成果物を作り直す。作り直しの量は、戻る先が遠いほど増える。

戻りには、向きが 1 つ増えた。利用者に見えることが決まっていなかったとき、1 章に戻り、`stories.md` の決まりか作らないものに足し、利用者に提案する。技術の判断（409 にするか、どの索引か）は 1 章に戻さず、kata と `kata.md` に置く（[1 章](01-stories.md#4-受け取って校正する)）。

戻りは、章の置き方と規則で減らせる。なくすことはできない。実行して初めて見える失敗（実 DB の挙動、HTML のフォームが送る値）があるからである。

本編は、このアプリで起きた戻りを防ぐ規則を、効く章に置いてある。この付録は、その規則から戻りの原因へ引き返すための一覧である。

| 戻り | 見つけた章 | 戻った先 | 防ぐ規則 |
|---|---|---|---|
| B1 リスト名の一意 | 3 章（kata 選定） | 1 章（`stories.md` の決まり）。どう断るかは 3 章の `kata.md` に記録 | [3 章 5 節](03-alps.md#この章で決めてkatamd-に残す) |
| B2 書き込みの応答スキーマ | 8 章 | 6 章 | [6 章 6 節](06-json-schema.md#6-状態ではない応答のスキーマ) |
| B3 応答の `minLength` | 8 章 | 6 章 | [6 章 3 節](06-json-schema.md#3-minlength-は入力と揃える) |
| B4 期日を外す扱い | 8 章 | 1 章（`stories.md` の決まり）と 3 章 | [4 章 4 節](04-wireframe.md#alps-に戻したもの)、[6 章 5 節](06-json-schema.md#5-空文字の扱い) |
| B5 `lastPage` | 4 章（ワイヤーフレーム） | 3 章・6 章・8 章 | [4 章 1 節](04-wireframe.md#1-なぜ-alps-の直後に作るか) |
| B6 日時の渡し方 | 9 章 | 7 章 | [7 章 5 節](07-skeleton.md#5-現在時刻と-id-を固定できるようにする)、[9 章 1 節](09-sql.md#1-日時は-datetimeinterface-で渡す) |
| B7 書き込みの応答 | 10 章 | 8 章 | [3 章 6.3](03-alps.md#63-書き込みは-303--location-で行き先を示す) |
| B8 リスト名の変更のパス | 10 章 | 8 章 | [3 章 6.4](03-alps.md#64-ページが-post-する遷移は専用のパスを持つ) |
| B9 ページが出さないリンクの row | 10 章 | 8 章 | [3 章 6.5](03-alps.md#65-リンクを出すか出さないかはテンプレートが決める)、[8 章 7 節](08-stories.md#7-どのリンクを出すか) |
| B10 303 の body の警告 | 10 章（HTML ログを読んだ） | 10 章のテンプレート | [10 章 5 節](10-pages.md#5-4xx-は-partialmessagephp-で描く)、[10 章 8-1](10-pages.md#8-1-実-db-のコピーで流す) |
| B11 終わった日時の時間帯 | 完成後（観点 9 を当てた） | 1 章（`stories.md` の決まり）と 10 章のテンプレート | [1 章 4 節](01-stories.md#4-受け取って校正する)の観点 9 |

## B1 リスト名の一意

見つけた場所: 3 章の kata 選定。`db-read-by-natural-key` の着手前チェックが、自然キーの一意制約を求めた。

ALPS にもストーリーにも、リスト名が一意とは書いていなかった。このアプリは `listName` を一意にし、作った直後のリストを `byName()` で読み戻す形にした。「Two lists cannot have the same name」は利用者に見えることなので、1 章に戻って [`stories.md`](../stories.md) の決まりに書いた。

変えたもの: 決めたことを [`kata.md`](../kata.md) の「実装の前に決めたこと」に書いた（どうするか。409 と `uq_lists_name`）。見えることは `stories.md` の決まりに足した（何を）。`alps.json` もストーリーの文も直していない。重複を断る row `User cannot create two lists with the same name` を 8 章で足した（コミット `0320e99`、[`Stories.php`](../tests/Story/Stories.php)）。一意索引は [`Version20260115000001.php`](../var/db/migrations/Version20260115000001.php) の `uq_lists_name`。

防ぐ規則: 利用者に見える値の決まりは、1 章の校正で `stories.md` に書く（[1 章 4 節](01-stories.md#4-受け取って校正する)の観点 2）。kata の着手前チェックの答えを 3 章で決め、`kata.md` と row が持つ。3 章 5 節の「この章で決めて、kata.md に残す」表の先頭が `listName` の一意である。[3 章 5 節](03-alps.md#この章で決めてkatamd-に残す)。kata の Before が決めさせたことは [3 章 7.2](03-alps.md#72-before-が決めさせたこと)。

## B2 書き込みの応答にもスキーマが要る

見つけた場所: 8 章の最初のフロー。`#[JsonSchema(params: 'list_create.json')]` だけを付けると `JsonSchemaNotFoundException` になった。

変えたもの: 6 章に戻り、書き込みの応答用のスキーマを手で足した。リストは `var/json_schema/list.json`（`listId`・`listName`、コミット `0320e99`）、ToDo は `var/json_schema/todoRef.json`（`todoId`・`listId`、コミット `5d01d66`）。どちらも ALPS の状態ではないので、Fake の観察からは作れない。

防ぐ規則: 状態ではない応答のスキーマを、6 章で手書きする。[6 章 6 節](06-json-schema.md#6-状態ではない応答のスキーマ)。`params:` だけでは動かないことは [同章の該当節](06-json-schema.md#params-だけでは動かない)。

## B3 応答の `minLength` が入力より厳しい

見つけた場所: 8 章の `flow-user-write-todo`。1 文字の題名が入力の検査を通り、応答の検査で `JsonSchemaResponseException`（`[title] Must be at least 2 characters long`）になった。

観察した最小長（`title` が 2、`note` が 4、`listName` が 2）が、そのまま応答の `minLength` になっていた。観察で分かるのは「空にならない」ことまでで、下限は入力のスキーマが決める。

変えたもの: [`bin/gen-schemas.php`](../bin/gen-schemas.php) を、観察した最小長が 1 以上なら `minLength` を 1 にするよう直し、`todo.json`・`todoList.json`・`listIndex.json` を作り直した（コミット `5d01d66`）。8 章の最初のフローの row をやり直して緑を確かめた。

防ぐ規則: 応答の `minLength` は入力と揃える。[6 章 3 節](06-json-schema.md#3-minlength-は入力と揃える)。

## B4 期日を外す扱い

見つけた場所: 8 章の `flow-user-edit-todo`。ALPS の `doUpdateTodo` の `doc` は、`null` の `dueDate` で期日を外すと言っていた。`#link=` の query も HTML のフォームも `null` を送れない。送れるのは「送らない」か空文字である。

変えたもの: 利用者に見える決まり「期日とメモは、空にすれば外せる」を、1 章に戻って `stories.md` に書いた。ALPS の `doc` を「空の `note`・`dueDate` で外す」に変えた。入力は [`TodoUpdateInput`](../src/Input/TodoUpdateInput.php) で受ける。[`var/json_validate/todo_update.json`](../var/json_validate/todo_update.json) は空文字を許す形にした（コミット `85849a0`）。

防ぐ規則: 1 章の校正で「空にして消せるか」を問う（観点 2）。4 章でフォームを描くと、日付欄が空文字を送ると分かる。[4 章](04-wireframe.md#alps-に戻したもの)。入力のスキーマの扱いは [6 章 5 節](06-json-schema.md#5-空文字の扱い)。3 章の表にも「空の値で外す」を置いた。

## B5 `lastPage` が無い

見つけた場所: ワイヤーフレームを作ったとき。このアプリでは最初、ワイヤーフレームを 8 章（row とリソース）のあとに作った。`TodoList` のページ送りを描くと、`page` だけでは「次へ」を出してよいか決まらなかった。row はページ送りを 1 度もたどらないので、row からは欠けとして現れなかった。

変えたもの（コミット `2141eab`）: [`alps.json`](../alps.json) に意味 descriptor `lastPage` を足し、`TodoList` に入れた。[`Todos::onGet()`](../src/Resource/App/Todos.php) の body、[`bin/gen-schemas.php`](../bin/gen-schemas.php)、`var/json_schema/todoList.json`、row `User sees the todos that are not done first, nearest due date first`（`lastPage => 2`）、mock を更新した。golden は body を持たないので変わらない。

防ぐ規則: ワイヤーフレームを ALPS の直後に置く。[4 章 1 節](04-wireframe.md#1-なぜ-alps-の直後に作るか)。5 章の Fake データと 6 章のスキーマに、最初から `lastPage` が入る。

## B6 日時の渡し方

見つけた場所: 9 章の実 DB。8 章までは、当時の `ClockInterface::now()` が RFC 3339 の文字列を返し、それをそのまま SQL に渡していた。実 DB では、seed が書く `Y-m-d H:i:s` と、アプリが書く `...T...Z` が 1 つの列に混ざった。MySQL の `DATETIME` なら、後者は入らない。

変えたもの（コミット `eabb205`）: `ClockInterface` の `now()` を `DateTimeImmutable` を返す形に、[`TodoCommandInterface::complete()`](../src/Query/TodoCommandInterface.php) の引数を `DateTimeInterface` にした。`SystemClock`、`FakeClock`、`FakeSqlQuery` も合わせた。読むときは `TodoFactory` が RFC 3339 に戻す。今のアプリに `ClockInterface` は無く、`DateTimeInterface` を直接注入する。

防ぐ規則: 骨組みの時点で、日時は `DateTimeInterface` で渡すと決める。文字列にするのは保存する側。[7 章 5 節](07-skeleton.md#5-現在時刻と-id-を固定できるようにする)、[9 章 1 節](09-sql.md#1-日時は-datetimeinterface-で渡す)。Fake が受け取る値の違いは [9 章 9 節](09-sql.md#9-fake-は-datetime-のオブジェクトを受け取る)。

## B7 書き込みの応答を 303 + Location にする

見つけた場所: 10 章。HTML のストーリーに同じ row を流そうとして、row が `app://` の PUT・DELETE と、書き込みのあとの 1 ホップ（`,self:goTodo` など）を前提にしていると分かった。HTML のフォームは POST し、ページは 303（PRG）で答える。

変えたもの（コミット `32ff7e5`）: `Todo::onPut`・`Todo::onDelete`、`TodoComplete::onPut`、`TodoReopen::onPut`、`TodoClear::onDelete`、`Todos::onDelete` を 303 + Location に変え、body と `#[Link]` を消した。[`Stories.php`](../tests/Story/Stories.php) の約 9 row から末尾のホップを削り、golden 11 本を受け入れ直した。作成の 201 + Location と 404・409 は変えていない。

防ぐ規則: 書き込みは遷移の `rt` の状態へ 303 + Location で答える。作成は 201 + Location。[3 章 6.3](03-alps.md#63-書き込みは-303--location-で行き先を示す)。実装は [8 章 2.3](08-stories.md#23-リソースを実装するgreen)。

## B8 リスト名の変更のパス

見つけた場所: 10 章。row `User cannot rename a list to the name of another list`（409）は `path: /todos` を期待していた。ページは `POST /todos` を `doCreateTodo` に使っているので、名前の変更は別のパスに POST する。その 409 の `path` が API と食い違った。

変えたもの（コミット `7ed092e`）: [`ListRename`](../src/Resource/App/ListRename.php)（`PUT app://self/list-rename`）を作り、`Todos::onPut` を消した。`doRenameList` の `#[Link]` の href と、409 の row の `path` を `/list-rename` に変えた。golden 2 本は uri の 2 行だけ変わった。

`doDeleteList` と `doDeleteTodo` は動かしていない。失敗の row が無く、成功すると 303 で別の状態へ移るので `path` が一致する。

防ぐ規則: ページが POST する遷移は、専用のパスを持つリソースにする。4xx を row にする遷移は必ずそうする。[3 章 6.4](03-alps.md#64-ページが-post-する遷移は専用のパスを持つ)。[8 章](08-stories.md#失敗する書き込みは専用のパスを持つ)にも同じ規則がある。

## B9 ページが出さないリンクをたどる row

見つけた場所: 10 章。row `User marks a todo that is already marked` は、完了済みの ToDo で `doCompleteTodo` をたどる。テンプレートは完了済みの ToDo に Reopen だけを出すので、HTML では `LinkRelException`（`rel:doCompleteTodo`）になった。

変えたもの（コミット `7ed092e`）: この row を `Stories::followable()` から `Stories::apiOnly()` に移した。`ResourceStoryTest` と `PersistedStoryTest` は両方の provider を読み、`HtmlStoryTest` は `followable` だけを読む。

防ぐ規則: `#[Link]` は「この状態から行ける遷移」をすべて言い、テンプレートは「今のデータで出す遷移」を選ぶ。row は、どちらの層の宣言かで置き場所が変わる。[3 章 6.5](03-alps.md#65-リンクを出すか出さないかはテンプレートが決める)、[8 章 7 節](08-stories.md#followable-と-apionly)。骨組みは最初から `followable()` と `apiOnly()` の 2 つを持つ（[7 章](07-skeleton.md)）。

## B10 303 の body に PHP の警告が出る

見つけた場所: 10 章。HTML の row は通っていたが、HTML のログ（`tests/Http/log/html/*.log`）を読むと、303 と 201 の応答の body に `Undefined variable $message` の PHP の警告があった。status code は正しく、row は code と path しか見ないので、`HtmlStoryTest` は通っていた。

原因: `Page/Todo.php`、`Page/Lists.php`、`Page/Todos.php` が、実体が無いとき（303 と 201 の body は実体も `message` も持たない）に `partial/Message` を描いていた。

変えたもの: 3 つのテンプレートを、`$message` があるときだけ `partial/Message` を描き、実体があるときだけページ本体を描く形にした。[`tests/Http/html-index.php`](../tests/Http/html-index.php) に `set_error_handler()` を足し、警告を `ErrorException` にした。古いテンプレートに対して、4 つのストーリーが 500 で落ちる。

防ぐ規則: 303 と 201 の body は、メッセージも実体も持たない前提でテンプレートを書く。[10 章 5 節](10-pages.md#5-4xx-は-partialmessagephp-で描く)。警告は row の失敗にする。[10 章 8-1](10-pages.md#8-1-実-db-のコピーで流す)。

## B11 終わった日時の時間帯

見つけた場所: 完成後。[1 章 4 節](01-stories.md#4-受け取って校正する)の観点 9（時間と日付）を当てた。ToDo のページが、終わった日時を API の値のまま `2026-01-15T09:00:00Z`（UTC）で出していた。期日に過ぎた日を入れられることも、`stories.md` に書かれていなかった。HTML の row は code と path しか見ないので、テストは通っていた。

変えたもの: `stories.md` の決まりに「A date in the past can be a due date.」「Times are shown in Japan time (Asia/Tokyo), to the minute.」を足した。[`templates/Page/Todo.php`](../templates/Page/Todo.php) が日本の時刻に直して出し、`<time datetime>` には UTC の値を残す。保存と API は UTC のまま。[`kata.md`](../kata.md) の「横断する Kata」に「時刻」の行を足した。

防ぐ規則: 受け取った時点で観点 9 を確かめる（[1 章 4 節](01-stories.md#4-受け取って校正する)）。日時を画面に出すアプリは、誰の時計で出すかを決まりに書く。

## 1 章へ戻る: 利用者に見えることが決まっていない

B1、B4、B11 は、利用者に見えることが `stories.md` に無かった例である。もう 1 件、番号を付けない戻りがある。

リストの名前の変更と削除は、遷移も row もあったが、ストーリーも `flow-*` も無かった。8 章の「フローに属さない row」として見つかり、row を `flow` なしで置いていた。今の手順では、フローに属さない row は、ストーリーが足りないしるしである。1 章に戻り、ストーリー「リストの名前を直したい」「要らなくなったリストを消したい」と、その決まりを `stories.md` に足し、`tags.html` に `flow-user-rename-list` と `flow-user-delete-list` を足し、3 本の row に `flow` を付けた（[8 章 5 節](08-stories.md#5-フローに属さない-row)）。

防ぐ規則: 受け取った時点で、9 つの観点（範囲、値の決まり、繰り返し、消したとき、並びと件数、最初の画面、失敗の見せ方、使う人、時間と日付）を確かめる。聞くのは使う人とデータの持ち主だけで、ほかは既定を作って報告する（[1 章 4 節](01-stories.md#4-受け取って校正する)）。

## ワイヤーフレームの置き場所

ワイヤーフレーム（4 章）は、このアプリでは最初、8 章のあと、SQL（9 章）より前に作った。結果として、次の 2 件の戻りで、6 章と 8 章の成果物を作り直す必要が出た。

- B5（`lastPage`）: ワイヤーフレームが見つけた。
- B4（期日を外す扱い）: ワイヤーフレームがあれば 3 章の時点で見つかった。フォームを描くと、日付欄が空文字を送ると分かるため。8 章で row を実行して初めて気づいた。

実測は次のとおり。

| 項目 | 値 |
|---|---|
| 作ったページ | 3 ページ（`ListIndex`・`TodoList`・`Todo`） |
| 所要 | 20 分ほど |
| 見つかった ALPS の修正 | 1 件（B5）。B4 を数えると 2 件 |
| 8 章のあとに置いたときの作り直し | スキーマ 1 ファイル、row 1 つ、リソース 1 行 |

ALPS の直後に置くと、B5 と B4 は、スキーマと row を書く前に済む。8 章のあとに置いたときの作り直しは、スキーマ 1 ファイル、row 1 つ、リソース 1 行だった。

ワイヤーフレームが見つける欠け（画面に要る情報）と、row が見つける欠け（書いたあとに読み戻せるか、失敗時の応答）は、重ならなかった。重なったのは B4 の 1 件だけである。書き込みの応答のスキーマ（B2）と `minLength`（B3）は、ワイヤーフレームからは見えない。row を実行して見つかる。

## 次に自分のアプリを作るとき

戻りは起きる前提で進める。起きたら、戻り先の成果物を直し、そこから下流を順に作り直す。直したあとは、`phpunit` を 2 回続けて流して緑を確かめる（[8 章 2.6](08-stories.md#26-2-回続けて流す)）。
