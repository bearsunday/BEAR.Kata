# ストーリーから BEAR.Sunday アプリを作る（エージェント向け手順）

利用者（開発者とは限らない）から渡されたストーリーを、動く BEAR.Sunday アプリにするための、コーディングエージェント向けの手順書である。人間向けの解説は [`examples/apps/todo/tutorial/`](../../examples/apps/todo/tutorial/README.md)（10 章 + 付録）にあり、この文書の手順 1〜10 はその章 1〜10 に 1 対 1 で対応する。この文書は「何を受け取り、何を作り、どこで止まり、何を利用者に聞くか」だけを書く。コードや出力の全文は章に任せる。

- **入力**: 利用者のストーリー（散文。`stories.md` の形）。技術の知識は前提にしない。
- **出力**: 同じ row（ストーリーの 1 件を実行するテスト）が、Fake・実 SQLite・HTML の 3 つの土台で通る BEAR.Sunday アプリ。途中の成果物（`stories.md`、`tags.html`、`alps.json`、`kata.md`、Fake データ、JSON Schema、`Stories.php`、golden、SQL、テンプレート）はすべてリポジトリに残る。手順 1〜4 で作るファイル（`stories.md`、`tags.html`、`alps.json`、`kata.md`、`mock/`）はアプリの直下に、手順 5 から作る材料（`var/fake/`、`var/json_schema/`、`var/json_validate/`、`var/db/sql/`、`var/db/migrations/`）は `var/` に置く。
- **実例**: [`examples/apps/todo`](../../examples/apps/todo/)。9 本のストーリー、9 つのフロー、12 の遷移、85 のテスト。コマンドと件数は、この例で実行して確かめたものである。文中の件数（17 tests など）は todo の値で、自分のアプリでは自分の数に読み替える。
- **使う部品**: Kata の索引（[`index.md`](../../index.md)）、asd 2.6.0（ALPS の検査と図、利用者が ALPS を直すエディタ）、BEAR.Skeleton 1.20 以上（手順 7 で作るプロジェクトの元。`bear/devtools` 1.11 以上の `story-accept`、`story-docs` が入る）。PHP 8.5 以上が要る。

この文書は日本語だけである。作るアプリと成果物の言語は、利用者に合わせる（[始める前に](#before)）。

<a id="layers"></a>
## 7 つの層

成果物は次の 7 つの層に分かれ、おおむね上から順に作る。どの層でも ALPS の descriptor id を同じ名前で使い、層ごとに言い換えない。

| 層 | 中身 | 手順 |
|---|---|---|
| 情報設計 | 決まり（`stories.md`）、フローの目的と根拠（`tags.html`）、状態・遷移・意味（`alps.json`）。コードより先に決める | [1](#step-1)〜[3](#step-3) |
| 意味の層 | ALPS の descriptor id。mock の `class`、Fake の項目名、スキーマ、row の `#link=`、golden のリンク名が、この名前を使う | [3](#step-3)・[4](#step-4) |
| Fake JSON | ALPS の名前で書いた、何度作っても同じデータ。利用者はこのデータを入れた画面を見て承認する。Fake の SQL（手順 7）と実 DB の seed（手順 9）も同じデータを読む | [5](#step-5) |
| JSON Schema | 入力と応答の形。応答のスキーマは Fake を観察して生成し、入力のスキーマは決まりから書く。リソースは `#[JsonSchema]` で、入力と応答をこのスキーマに照らす | [6](#step-6) |
| ハイパーメディア | row はリンクの名前をたどって状態を移る。followable の row は、ページが出すリンクだけをたどる。row がたどっていない遷移を Story Docs が数え、0 にする | [8](#step-8)・[10](#step-10) |
| 意味的ログ | golden。row の実行を、たどったリンク・送った値・状態コードで書いた木。クラス名や SQL は入らない。読んでから承認する | [8](#step-8) |
| HTTP ログ | 同じ row を実際のサーバーに流したときの要求と応答。API と HTML の 2 つがある | [9](#step-9)・[10](#step-10) |

Story Docs（手順 10）は、row ごとのページに 2 つのログを並べる。

<a id="before"></a>
## 始める前に

この文書の URL とストーリーだけを渡されたときも、次のとおりに始める。利用者には聞かない。

- BEAR.Kata を clone し、この文書とリンク先（`examples/apps/todo`、`kata/`）を手元で読む。clone は、アプリを作るディレクトリの外（一時ディレクトリなど）に置く。手元に BEAR.Kata の checkout が既にあっても、それは読まずに clone する。手元の checkout は持ち主の作業中の枝や変更のままのことがあり、そこで `git fetch` を流すと、持ち主の remote の ref も変わる。
- アプリは、エージェントを起動したディレクトリに作る。
- 手順のコマンドは、clone の中の例（`cd examples/apps/todo`）で流して確かめたものである。自分のアプリでは `cd` を除き、アプリのディレクトリで流す。
- 足りないツールはインストールし、入れたものと版を報告する。要るのは PHP 8.5 以上、Composer、asd 2.6.0、`jq`、`rsync`（手順 7）、ヘッドレス Chrome（スクリーンショットと、画面を数える `mock-check`）である。入れ方はチュートリアルの[前提](../../examples/apps/todo/tutorial/README.md#前提)にある。最初に `php -v` で 8.5 以上かを確かめる。PATH の先頭の `php` が古くても、8.5 以上が別の場所に入っていることがある（Homebrew なら `/opt/homebrew/opt/php@8.5/bin`）。以降の `php` と `composer` は、その版で流す。
- 成果物（`stories.md`、`tags.html`、`kata.md`、row の名前と `description`、見本データ、画面の文言）と報告は、利用者がストーリーを書いた言語で書く。`alps.json` の `title` と `doc` もストーリーの言語で書き、その言語で良いかを[手順 3](#step-3) の確認で聞く。README は英語で書く（[`app-readme`](../../kata/app-readme.md)）。検査の `grep` が読む印は、言語ごとに次のとおりである。ほかの言語では、同じ役の印をその言語で決め、`grep` をその印に替える。`kata.md` の BDR の表の見出しは、どの言語でも `BDR` で始める（[手順 3](#step-3) の検査が `## BDR` で探す）。

| 印 | 日本語 | 英語（todo） |
|---|---|---|
| ストーリーの行 | `- 利用者として、〜たい。〜ため。` | `- As a user, I want to … so that ….` |
| 決まりの行 | `  - 決まり: …` | `  - Rule: …` |
| 数える `grep` | `'^- .*として、.*たい。.*ため。$'`、`'^  - 決まり:'` | `'^- As .*, I want .* so that .*\.$'`、`'^  - Rule:'` |

ストーリーの行の末尾に注釈（「（補った）」など）を付けない。`grep` の `$` で数えられなくなる。補ったストーリーは報告に書く。

## 進め方の原則

利用者は、ストーリーを書く人であって、BEAR.Sunday を知る人とは限らない。次の 4 つを、手順より先に守る。

<a id="principle-1"></a>
### 原則 1: 技術レベルに合わせて技術の話をする

使う語は、利用者が分かるもの（[見せ方を利用者に合わせる](#audience)の問いの答え）の範囲にする。答えが来るまでは、どれも分からないものとして話す。

| 分かるもの | 使ってよい語 |
|---|---|
| どれも無し | 技術の語を使わない。HTTP の status code、URL、テーブル、JSON、フレームワーク、kata の名前、ライブラリの選び方、DB の種類と動かし方（DB は SQLite を使う）は、話にも問いにも出さない。利用者は答えられないし、答えさせても得るものがない |
| JSON | JSON の語（キー、値、配列） |
| ALPS | ALPS の語（状態、遷移、意味の項目、`id`、`title`） |
| HTML | HTML の語（フォーム、リンク、`class`） |
| PHP | HTTP、コード、DB の語。作り方の選び方も、下の 2 つを満たすなら聞いてよい |

聞くのは、次の 2 つを両方満たすものだけである。

1. **利用者にしか決められない。**
2. **あとから変えるのが高くつく。**

それ以外は、もっともらしい既定を先に実装し、結果を平易な言葉で報告する。変えたいときに言ってもらう。

### 原則 2: 何と どう を分ける

| | 例 | 置き場所 |
|---|---|---|
| **何**（利用者に見えること） | 同じ名前のリストは 2 つ作れない。消した ToDo は戻せない。 | [`stories.md`](../../examples/apps/todo/stories.md) の「決まり」。平易な言葉で書く。HTTP の番号、URL、テーブル名、JSON は書かない |
| **どう**（実現の方法） | 409 で断る。一意索引を張る。303 で戻す。 | kata と規約が決める。[`kata.md`](../../examples/apps/todo/kata.md) に記録する |

利用者が読む文書に「どう」を書かない。利用者に見えることが決まっていないのに「どう」を選ぶと、あとで作り直す。

### 原則 3: 校正が手順 1 である

ストーリーを受け取ったら、実装より先に、次の 9 つの観点で穴を探す（[手順 1](#step-1)）。見つけた穴は、既定を「決まり」と「作らないもの」に書き、利用者に報告する。利用者が `stories.md` を承認したら手順 1 は完了である。

実装中に穴が見つかったときも、同じ場所に戻る（[途中で見つかった欠け](#gaps)）。穴を実装の中だけで黙って埋めない。

ストーリーは 2 段で書く。校正するのは上の段である。

| 段 | ファイル | 書くこと | 読む人 |
|---|---|---|---|
| 立案の概要 | `stories.md` | 誰が何のために使うか、決まり、作らないもの | 利用者が読んで承認する |
| 運用の詳細 | `tests/Story/Stories.php` の row | 具体的なデータ、たどる画面、着いた画面で見えるもの | エージェントが書き、テストが流す |

決まりが 2 つの段をつなぐ。row は、決まりを具体的なデータで 1 件ずつ確かめる（[手順 8](#step-8)）。概要の段で決まりが足りないと、ALPS の遷移（[手順 3](#step-3)）も row も、エージェントの推測で決まる。

<a id="confirm"></a>
### 原則 4: 利用者に確認するのは 5 回だけ

| 確認する時 | 見せるもの |
|---|---|
| 手順 1 の終わり | `stories.md`（決まりと作らないもの込み）。分かるもの（JSON・ALPS・HTML・PHP）も、ここで一緒に聞く（[見せ方を利用者に合わせる](#audience)） |
| 手順 3 の終わり | ALPS のドキュメント（図、状態、遷移、意味の項目）。言葉、まとまり、つながり、決まりが合っているかを聞く。書いた言語で良いかも、ここで聞く |
| 手順 4 の終わり | ワイヤーフレームのスクリーンショット（ALPS の id のラベル付き）と、数えた結果。要るものが全部あって、大事な順に、ふだんの言葉で並んでいるかを聞く。利用者が画面を見る最初の機会 |
| 手順 5 の終わり | 画面のスクリーンショット（ワイヤーフレーム（手順 4）に Fake データ（手順 5）を入れたもの）と、見本の JSON（JSON が分かる利用者だけ）。利用者がデータを見る最初の機会 |
| ストーリーに戻ったとき | 変えた決まりと、既に実装した既定 |

画面のないアプリでは、手順 4 で応答の形（`mock/api/`）を、手順 5 で見本のデータを入れた応答を見せる（[手順 4](#step-4)・[手順 5](#step-5) の「画面のないアプリ」）。

5 回とも、利用者が承認の言葉を返すまで止まり、次の手順に進まない。返事は、いま聞いている確認への答えかを確かめてから承認として扱う。前の確認への返事が遅れて届くことがある。内容が合わないときは、何への承認かを 1 文で聞き直す。「ストーリーに戻ったとき」は、利用者が変更を頼んだとき（[ストーリーを変えるとき](#change)）と、観点 8 の答え（使う人、ログイン、名前を見せる範囲）を変えなければならない欠けが見つかったときである。それ以外の欠け（[途中で見つかった欠け](#gaps)）は止まらない。既定を実装し、最終報告に書く。

それ以外の手順の途中では聞かない。止まって待たない。

各手順の成果物は、前の確認のあとに作る。手順 4（ワイヤーフレーム）は手順 3 の、手順 5（Fake データ）は手順 4 の、手順 6 から先（スキーマ、骨組み、リソース）は手順 5 の確認のあとである。差し戻されたときに作り直すものを少なくするためである。

<a id="report"></a>
### 報告の書き方

利用者の分かる範囲の語で（[原則 1](#principle-1)）、「何にしたか」と「変えたいときは言ってください」を書く。次の例は、どれも分からない利用者に向けたものである。

> 同じ名前のリストは作れないことにしました。同じ名前で作ろうとすると、「その名前は使われています」と出ます。変えたいときは言ってください。

> 一覧は、終わっていない ToDo が先、その中は期日の近い順にしました。期日のない ToDo は後ろです。同じ期日の ToDo の並びは決めていません（日によって入れ替わることがあります）。決めたいときは言ってください。

> 消したリストは元に戻せません。リストを消すと、中の ToDo も一緒に消えます。「ごみ箱」は作っていません。必要なら言ってください。

承認したスクリーンショット（手順 5）から変えたことがあれば、最終報告の最初に書く。既定の一覧の中に混ぜない。

> 承認していただいた画面から 1 つ変えました。<画面>には<フォーム>を出していません。<外した理由>。戻したいときは言ってください。

最初の 1 文は、本文をまとめたものにする。送る前に、最初の文で挙げたことが本文にあるかを読み直す。

利用者に、コマンドの実行やファイルの削除を頼まない。要る操作はエージェントがする。できなかった操作は、何ができなかったかと、利用者にどう見えるかを書く。

見せるファイルは、ワークスペースからのパスを文字で書き、同じパスへのリンクも付ける（`[var/fake/listIndex.json](var/fake/listIndex.json)`）。アプリがワークスペースの下のディレクトリにあるときは、そのディレクトリをパスの前に付ける。リンクを押せないクライアントでも、利用者はパスを見てファイルブラウザで開ける。どのファイルが何かは、名前に任せず表で案内する。見本の JSON の名前は ALPS の id なので、利用者は名前から画面を当てられない。

ボタンを出せるクライアント（Paseo など）と、利用者の端末から開けるエディタ（VS Code Web など）があるときは、確認のとき（[原則 4](#confirm)）に次のボタンを出す。最終報告でも、見せるファイルの「VS Code で開く」と「直してほしい」を出す。

| ボタン | 押したとき |
|---|---|
| VS Code で開く（[見せ方](#audience)で見せると決めたファイルごと） | そのファイルを開いたエディタが、利用者の端末で開く |
| 承認して次へ | 何を承認したかを含む文（「手順 5 の画面と見本のデータを承認します」）が返る。承認の言葉が返ったのと同じに扱い、次の手順に進む。手順 1 で観点 8 の答えがまだ無いときは、このボタンを出さず、問いの答えを先に受ける |
| 直してほしい | 直したいところを書く欄が開き、書いた文が返る |

- VS Code Web（`code serve-web`）では、`?folder=<アプリのディレクトリ>&payload=[["openFile","vscode-remote://<ホスト>:<ポート><ファイルの絶対パス>"]]` の URL で、そのファイルが開く。`folder` と `payload` の値は URL エンコードする（パスに `#` や `&` があると、そのあとが切れる）。接続の token が要る設定なら、最初の 1 回だけ `tkn=<token>` も付ける。開いたブラウザは cookie で通る。
- 上のパスとリンクの案内も残す。ボタンを押せないときや、エディタに届かないときも、利用者はパスで開ける。
- どちらも無い環境では、ボタンを出さず、パスとリンクで案内する。

<a id="audience"></a>
### 見せ方を利用者に合わせる

手順 1 の確認で、`stories.md` の承認と一緒に、利用者が分かるものを聞く。確認の回は増やさない。

> 見せ方を合わせるためにお聞きします。次のうち、分かるものはありますか（いくつでも。どれも分からなくて大丈夫です）: JSON、ALPS、HTML、PHP

答えで変えるのは、見せるものと、利用者に直してもらうものだけである。作る成果物、手順、確認の回数は変えない。この答えで、話に使う語の範囲（原則 1）も決まる。問い自体は作り方を決めさせるものではないので、技術の質問に当たらない。答えが来るまでは「どれも無し」の見せ方で進める。途中で「JSON も見せて」などと言われたら、その見せ方に変える。

| 分かるもの | 見せ方 |
|---|---|
| どれも無し（既定） | 画面のスクリーンショットと、平易な言葉の表だけを見せる。手順 3 は ALPS の図（`alps.html`）だけを見せ、直したいことは言葉で聞いて、エージェントが `alps.json` を直す。手順 5 は、見本のデータを画面の中で見てもらい、JSON は見せない |
| JSON | 手順 5 で、見本の JSON も見せ、キーごとの意味を添える |
| ALPS | 手順 3 で、`asd --edit` のエディタの URL を渡し、自分で直してもらう |
| HTML | 手順 4 で、`mock/html/` のファイルも案内し、直してもらってよい。`class` は ALPS の名前のままにしてもらい、直されたら手順 4 の完了条件を流す |
| PHP | 完成のときに、コード、golden、Story Docs を案内し、コードのレビューを頼める |

### 聞くもの・先に作るもの

| 聞く（利用者にしか決められず、あとで高くつく） | 先に作る（既定を実装して報告する） |
|---|---|
| 使う人は誰で、何人か | 入力の長さの上限と、空を許すか |
| ログインは要るか | 同じ操作を 2 回したときの結果 |
| データは人と共有するか、公開するか | 消したときに一緒に消えるもの、戻せるか |
| お金（決済・課金）を扱うか | 一覧の並び順と 1 ページの件数 |
| 法律・個人情報にかかわるか | 最初に開く画面 |
| | 失敗したときの見せ方 |
| | ストーリーに無いが当然ありそうな操作（変更・削除） |

「あとで高くつく」の目安: 答えが変わると、データの持ち方（人ごとの切り分け）や公開の範囲（認証・CSRF）が変わり、ほぼ全部の成果物に響くもの。並び順や件数のように、変えても数ファイルで済むものは先に作る。

<a id="step-1"></a>
## 手順 1 受け取って校正する

**入力**: 利用者のストーリー。

**出力**: [`stories.md`](../../examples/apps/todo/stories.md)。次の 4 つと、必要なら 5 つ目を持つ。

1. 1 行の説明
2. アクター行（例: 「利用者。使うのは 1 人で、ログインはない。」）
3. ストーリーごとの「決まり」（平易な言葉）
4. 「作らないもの」の一覧
5. 失敗したときの見せ方の節（観点 7 の既定。利用者に見える文言や戻り先を決まりにするとき。todo では `kata.md` の「失敗の見せ方」に置いた）

観点 8 が未回答の間は、アクター行は「回答待ち」の仮の行になり、「確認中」の節（例: 見出し「確認中」の下に「ログインは要るか。ほかの人のものを変えられるか」）が加わる。回答が揃ったら、仮の行を決定の行に直し、「確認中」の節を消す。

**やること**:

1. ストーリーを 1 本ずつ「アクター、したいこと、理由」に分ける。箇条書きの外にある前置きの文（「やることを忘れたくない」）は、1 行の説明にし、ストーリーには数えない。理由のないストーリーは、利用者に理由を聞くのではなく、文脈から補い、報告に「理由を補ったもの」の一覧として載せる（「違っていたら教えてください」と添える）。
2. 動詞が違い、確かめる事実（決まり）が別なら分ける。理由が同じでも分ける（例: 「予約を変えたり取り消したりしたい」は、変更と取り消しの 2 本。変更は時間の重なりを確かめ、取り消しは戻せないことを確かめる）。
3. 下の表の 9 つの問いを、全ストーリーに当てる。穴ごとに既定を決め、「決まり」か「作らないもの」に書く。
4. 「聞く」と書かれた問い（観点 8）だけ、利用者の答えを待つ。ほかは既定を書いて進める。待つ間の `stories.md` には、アクター行に仮の想定を書いて「回答待ち」と印を付け、「確認中」の節に聞くことを書く。仮の想定は決定として書かない（報告でも「想定です」と言う）。
5. 校正の結果を、「報告の書き方」の形で報告する。聞くことを先に書き、そのあとに既定を書く。聞く問いは 1 回に 3 つまで、関連する問いは 1 つにまとめる。回答と承認の両方が揃うまで手順 2 に進まない。同じ報告の最後で、分かるもの（JSON・ALPS・HTML・PHP）も聞く（[見せ方を利用者に合わせる](#audience)）。この問いは 3 つの数に入れず、答えが無くても承認があれば進む。

| 観点 | 問い（利用者の言葉で） | 既定（先に作るもの） | 聞くか先に作るか | todo の実例 |
|---|---|---|---|---|
| 1 範囲 | 「作る」「見る」「直す」「消す」は、それぞれのものについて要りますか。ストーリーに出てくるが誰も登録しないもの（部屋、カテゴリなど）は、誰が用意しますか | ストーリーに無くても、あるものの変更と削除は付ける。付けないなら「作らないもの」に書く。誰も登録しないものは、最初から入れておく一覧にして、登録・変更・削除は「作らないもの」に書く | 先に作る | リストの名前変更と削除は、遷移と row があったのにストーリーが無かった。8 章の途中、row がどのフローにも属さないことで見つかった。ストーリー「リストの名前を直したい」「要らなくなったリストを消したい」で解消 |
| 2 値の決まり | 必ず書くものはどれですか。文字数の上限は。同じ値は 2 つあってよいですか。あとから空にできますか | 題名など名前は必須、50 文字まで。名前は重複不可。メモや期日は任意で、空にすれば外せる | 先に作る | リスト名の重複（B1）は kata を選ぶ段で、期日を空にして外す扱い（B4）は row を書く段で見つかった。どちらも決まりに書いた |
| 3 繰り返しの操作 | 同じ操作を 2 回したらどうなりますか | 2 回目も失敗にせず、1 回目と同じ結果にする（時刻などは上書きしない） | 先に作る | 完了済みの ToDo にもう一度印を付けても、完了日時は変わらない。kata は 409、ALPS の説明は 200 と食い違っていた。決まりに書いて決着 |
| 4 消したとき | 消すと、中身も消えますか。元に戻せますか。消した（取り消した）ものは、一覧や履歴に残りますか | 中身も一緒に消す。戻せない。どこにも残さず、履歴は作らない。戻せる機能と履歴は「作らないもの」に書く。「取り消した」状態を残すのは、消すこととは別の決めなので、残すかどうかも既定を書く。使われている最中のものは消せない | 先に作る | リストを消すと中の ToDo も消える（9 章の SQL）。戻せない |
| 5 並びと件数 | 一覧は何の順ですか。1 ページに何件出しますか。同じ値のものの並びは | 終わっていないものが先、次に期日の近い順、期日なしは後ろ。件数が増え続ける一覧は 1 ページ 20 件。範囲が日や持ち主で絞られる一覧（例: 今日の予約）は全件を 1 ページに出す。同順位の並びは決めないと明記する | 先に作る | 同じ期日の ToDo の並びは決まっていない。ID が乱数のため、実質ランダム。優先度は並びに使わない |
| 6 最初の画面 | アプリを開いて最初に見えるのは何ですか | 一覧のうち最もよく使うもの。入口専用のページは作らない。`/` を開いたら、その一覧へ移す | 先に作る | 最初のページは `/lists`（`kata.md` の「入口」）。todo の `/` は 404 のままで、開いた人はどこから入るかが分からない。新しいアプリでは倣わない |
| 7 失敗の見せ方 | 見つからないとき、名前がぶつかったとき、入れたものが足りないとき、何と出しますか | 理由の 1 文と、一覧に戻るリンクを出す。入力の誤り（空の名前、形の違う番号）も同じ | 先に作る | 「見つからない」「名前が使われている」は、メッセージと一覧へのリンク（`kata.md` の「失敗の見せ方」）。入力の誤り（空の名前、形の違う番号）と無いパスは、`templates/Error.php` の 1 文と一覧へのリンク（[手順 10](#step-10)） |
| 8 使う人とデータの持ち主 | ログインは要りますか。ほかの人のものを変えられますか。使う人の数は、ストーリーの言い回し（アクターの書き方、「自分の」）から読める間は聞かない。共有・公開と、お金・個人情報は、ストーリーや前提（社外の人、決済の語）が示すときだけ聞く | 使う人とログインは既定を置かず、答えを待つ。共有・公開と、お金・個人情報は、示すものが無ければ「社内だけ、お金も個人情報も扱わない」と書いて報告する | **聞く** | 1 人で使い、ログインなし。stories.md のアクター行に書いた。答えが「複数人」だと、認証・権限・データの切り分け・CSRF が要る（`kata.md` の「横断する Kata」） |
| 9 時間と日付 | 日時はどこの時刻で出しますか。何時から何時まで使えますか。時刻の刻みは。どのくらい先まで予約・登録できますか。1 回の長さの上限は。過ぎた日や時刻を選べますか。「今日」はいつを指しますか | 画面の日時は利用者の国の時刻、30 分刻み、9:00〜18:00（その会社の現地時間）、過ぎた時刻は選べない、先は決めた期間まで、1 回の長さに上限あり。日数で決まる期限は 14 日 | 先に作る | todo では、過ぎた日も期日にできること、終わった日時を日本の時刻で出すことを決まりに書いた。予約のように時間を扱うアプリでは、刻み・営業時間・過去日・上限を決まりに書く |

答えの費用は、利用者の分かる範囲の語で伝える。どれも分からない利用者への例: 「複数人なら、誰のものかを覚える必要があり、あとで変えると作り直しが大きくなります」。

観点 8 を聞くときに、次の 2 つも同じ問いに束ねる。

- **役割が 2 つ以上あるとき**（管理する人と使う人など）: 誰が何をできるか（誰が登録できるか）。ログインの問いと一緒に聞く。ログインは要らないという答えなら、役割で操作を分けられないことを報告に書く（「ログインがないので、<役割>だけができる操作は作れません。誰でも<操作>ができます。分けたいときは言ってください」）。
- **ストーリーの理由が人の名前を要るとき**（「返してと声をかけるため」）: 名前を誰に見せてよいか。個人情報にかかわるので、既定を置かずに聞く。

観点 8 の答えが「複数人」「公開」「お金」のどれかなら、この文書の範囲を超える。`kata.md` の「横断する Kata」の表に挙げた Kata（`admin-session-login`、`resource-permission-authorization`、`csrf-same-origin-protection`、`error-status-mapping`）を、手順 3 で使うかどうかを決め直す。

**完了条件**:

- 利用者が `stories.md` を承認した（会話の中で明示的な承認の言葉があること）。観点 8 を聞いたなら、その答えも揃った。
- ストーリー数と、`stories.md` の「決まり」の行数を数えた。

```bash
cd examples/apps/todo
grep -c '^- As .*, I want .* so that .*\.$' stories.md   # 9（「As a user, I want …, so that ….」の行）
grep -c '^  - Rule:' stories.md      # 20
```

数と、「作らないもの」と「失敗の見せ方」の節の有無は、報告に書く。

- 「作らないもの」が空でない。何も作らないものが無いストーリーは、校正していない可能性が高い。

**兆候と戻り先**:

| 兆候 | 戻り先 |
|---|---|
| 「決まり」に URL・番号・テーブル名・JSON が入っている | 手順 1 で書き直す。技術の語は `kata.md` へ |
| 利用者が「その並びは困る」と言った | 手順 1。決まりを変える（[ストーリーを変えるとき](#change)） |
| 先の手順で、ストーリーに無い操作が必要になった | → 手順 1、利用者に提案 |

**実例**: [`stories.md`](../../examples/apps/todo/stories.md)、[1 章](../../examples/apps/todo/tutorial/01-stories.md)。

<a id="step-2"></a>
## 手順 2 フローにする

**入力**: 承認済みの `stories.md`。

**出力**: [`tags.html`](../../examples/apps/todo/tags.html)。アクター 1、フロー（1 ストーリー = 1 フロー、9）、機能領域 3 のタグ語彙。各フローが「目的（goal）」と「根拠（evidence）」を持つ。

**やること**:

1. ストーリー 1 本につき `<dt id="flow-...">` を 1 つ置く。名前は機能ではなく目的（`flow-user-split-lists`）。`flow-list`・`flow-todo` のような機能名にしない。
2. 目的は「終わった状態」を 1 文で書く。根拠は、画面や応答で観察できる事実を書く。目的の言い換えにしない。
3. 根拠に、利用者の決まり（手順 1 の「決まり」）のうち、画面や応答で確かめられるものを入れる。
4. `data-actor` と `data-spans`（機能領域）を付ける。読まれるのは `<dt>` の `id` だけである。アクターが 2 つ以上なら、ログインがなくても全員分のアクターを置く。遷移の `tag` には主に使う側を付け、どちらも使う遷移は両方を付ける。
5. `id` はブラウザに表示されないので、アクターと機能領域も含めて、すべての `<dt id="...">` のすぐ前に、タグ名を書いた `<dt>` を置く。タグ名は、そのタグだけの図へのリンクにする。手順 3 で `asd` が `alps.html` を作ると開ける。

```html
<dt><a href="alps.html?tag=flow-user-split-lists&amp;tagOnly=1&amp;label=title"><code>flow-user-split-lists</code></a></dt>
<dt id="flow-user-split-lists" data-actor="user" data-spans="feature-list">Split todos into lists</dt>
```

**完了条件**:

```bash
cd examples/apps/todo
grep -c '^- As .*, I want .* so that .*\.$' stories.md   # 9
grep -c '<dt id="flow-' tags.html          # 9（ストーリーと同数）
```

2 つの数が同じであること。数えるのは人（あなた）である。機械の検査はない（[同期の検査](#sync)）。

**兆候と戻り先**:

| 兆候 | 戻り先 |
|---|---|
| フローの名前が機能の名前になる | 手順 2。目的ごとに分ける |
| 根拠が目的の言い換えになる | 手順 2。観察できる事実に書く |
| 1 つのフローに目的が 2 つ入る | → 手順 1、ストーリーを分けることを利用者に提案 |

**実例**: [`tags.html`](../../examples/apps/todo/tags.html)、[2 章](../../examples/apps/todo/tutorial/02-flows.md)。

<a id="step-3"></a>
## 手順 3 ALPS・kata・BDR の対応表を決める

**入力**: `stories.md`、`tags.html`。

**出力**:

- [`alps.json`](../../examples/apps/todo/alps.json): 状態（画面）、遷移、意味 descriptor、フロータグ。
- [`kata.md`](../../examples/apps/todo/kata.md): 遷移ごとのリソースと kata、「実装の前に決めたこと」、「BDR の対応表」（読み取りと書き込みを分けるパターン。状態ごとに読む SQL と、遷移ごとの Command）、「横断する Kata」。

**やること**:

1. `alps.json` の `title` と `doc` は、ストーリーの言語で書く。descriptor の `id` は、どの言語でも英語の camelCase にする（mock の `class`、Fake の項目名、スキーマが同じ名前を使う）。
2. ストーリーが見る画面ごとに状態を 1 つ置く。遷移は `go`（読むだけ）と `do`（書き換え）で名前を付け、`type`（safe / idempotent / unsafe）と `rt`（行き先の状態）を持たせる。遷移の `tag` は空白区切りの 1 つの文字列。
   - アプリの中のどの状態もリンクを出さない遷移（ほかのサイトのページが読む一覧、メールのリンクで開く画面）は、どの状態の `descriptor` にも入れない。番号を入れて読むもの（受付番号で記録を読む、など）は、それを出す状態（API なら入口の状態）に、テンプレートのリンクとして入れる。asd は、どの状態にも入っていない遷移を `UnknownState` から出る矢印で描く。`UnknownState` は「アプリの外」の意味である。利用者に図を見せるときは、どこがアプリの外から入るところかを 1 文で伝える。外から入るところは、`kata.md` の「横断する Kata」の入口の行にも書く。
3. リソースのパス、メソッド、書き込みの応答の形を決める。[conventions.md §4](conventions.md#status-code) の表は CMS の形（PUT 200、DELETE 204、入力の誤りは 422 で再描画）なので使わない。ストーリーから作るアプリは、次の形と、入力の誤りの 400（手順 10）にする。
   - 作成（POST）は 201 + `Location`。
   - 書き換え（PUT・DELETE）と、作成ではない POST（「完了にする」など）は、行き先の状態へ 303 + `Location`。
   - ページが POST する遷移は、専用のパスを持つリソースにする。HTML のフォームは GET と POST しか送れず、DevTools は `_method` で PUT・DELETE に変える POST を `LinkException` で拒む。ページから消す・直す遷移には、最初からページの専用のパス（todo の `/list-delete`）を置く。その遷移の失敗（「使われているものは消せない」など）を row にするなら、App も同じ専用のパスにする。パスが違うと、着いたパスが API と HTML で食い違う。専用のパスには、手順 10 でテンプレートも作る（`templates/Page/ListDelete.php`）。
   - 同じ操作の 2 回目: ALPS の `type` を `idempotent` にし、`doc` で「繰り返しても変わらない」と約束した遷移は、2 回目も 303 で返す（観点 3 の既定）。2 回目を断る決まりがある遷移（「予約済みの枠はもう予約できない」）は `unsafe` にし、409 で断る。
4. 遷移ごとに kata を選ぶ。[`index.md`](../../index.md) の Use when だけで選ばず、選んだ kata の「着手前チェック」（Before）と Do not を全部読み、答えを `kata.md` の「実装の前に決めたこと」に書く。ぴったりの kata が無い場面は、いちばん近い kata に従い、自分で決めたこと（ページの境目で並びを安定させる最後の鍵、現在時刻の注入など）を `kata.md` に書く。
5. 手順 1 の「決まり」を、`kata.md` の決めたことの行に写す。決まり 1 つにつき、少なくとも 1 行が、どう実現するかを持つ（例: 「同じ名前のリストは 2 つ作れない」→ 一意索引 `uq_lists_name`、409）。
6. `kata.md` の「BDR の対応表」に、状態ごとに読む SQL（Query のメソッドと SQL id）と、状態を変える遷移ごとの Command を書く。メソッド・SQL id・リソースのクラス名は [conventions.md §3](conventions.md#3-命名) で決め、推測で付けない。§3 に規則が無い名前は、`kata.md` に理由と一緒に書き、最終報告にも書く。遷移の行は最初の列に遷移の id をコードの書式（`doCreateList`）で書き、DB が守る不変条件と、繰り返したときの結果も書く。手順 9 は、この表から SQL を書く。
7. 「横断する Kata」の表を作る。ログイン・権限、CSRF、キャッシュ、失敗の見せ方、入口の 5 つについて、使うか使わないかと、使う日が来たときの Kata を書く。失敗の見せ方は、入力の誤り（400）と無いパス（404）も、`QiqErrorModule` と `templates/Error.php` で 1 文と一覧へのリンクにする（手順 10）。ページが POST するアプリは、ログインの有無にかかわらず、ページの POST を [`csrf-same-origin-protection`](../../kata/csrf-same-origin-protection.md) で守り、付け忘れを見つけるテストと、よその origin からの POST が 403 になるテストを入れる。属性が付いていても、許す origin が束縛されていなければ検査は働かず、付け忘れのテストでは見つからない。todo の `kata.md` は教材を短くするために CSRF を省いている。この判断は写さない。
8. 状態と遷移を書いたあとの決めごとを洗い出す。kata の「着手前チェック」の答えが、ストーリーにも ALPS にも無いなら、それは穴である。利用者に見えることなら → 手順 1、利用者に提案（既定は実装して報告）。見えないことなら `kata.md` に書く。
9. **利用者に ALPS を見せる**（原則 4）。`asd --label title alps.json` で `alps.json` の隣に作ったドキュメント（`alps.html`）を、パスとリンクで渡し（[報告の書き方](#report)）、書いた言語で良いかも聞く。`--label title` で、図に `title` を出す（付けないと `id` が出る）。利用者が開発機のファイルを開けないときは、図を画像で渡す（`asd -f svg --label title -o var/tmp/alps.svg alps.json` の SVG を添える）。ALPS が分かる利用者には、日本語なら「ALPS ダイアグラムを日本語で作成しました。日本語で良いですか？」と聞く。ALPS が分からない利用者には、ALPS の名前を出す前に、何の図かを 1〜2 文で伝え、公式サイト（ https://alps.io/ ）を添える。例:「アプリにある画面と、どの画面からどの画面へ移れるか、画面に出る項目の意味を、1 枚の図にまとめました。ALPS という書き方で書いています（説明: https://alps.io/ ）。日本語で作りましたが、日本語で良いですか？」別の言語を選ばれたら、`title` と `doc` をその言語で書き直して見せ直す。`alps.json` を直したら（言語、エディタから返ってきた直し、頼まれた直し）、`alps.html` を作り直してから見せ直す。SVG で渡していたなら、SVG も作り直して渡し直す。

   ALPS はアプリの意味の本体で、あとの画面もデータもその写しである。図の見た目ではなく、次の 4 つを確かめてもらう。

   - 言葉: ふだん使っている呼び方と合っているか。この言葉が、画面、データ、テストまで同じ名前で通る。
   - まとまり: 一緒に見たい情報が、同じ画面（状態）にそろっているか。
   - つながり: やりたいことが、始めから終わりまでつながっているか。
   - 決まり: 画面を見ても分からない決まり（もう一度押したらどうなるか、消したら戻せるか、どんなときに断るか、誰に見えるか）。`doc` から抜き出して、メッセージにも書く。

   ALPS が分かる利用者には（[見せ方](#audience)）、自分で直せるように、`asd --edit` で ALPS エディタを開き、その URL も渡す。エディタで保存すると `alps.json` に書き戻され、`-o` に渡した `alps.html` も作り直される。開く前に `alps.json` の写しを取る。`asd --edit` は止めるまで終わらないので、バックグラウンドで動かし、出力をファイルに残す。
   ```bash
   mkdir -p var/tmp && cp alps.json var/tmp/alps.before-edit.json
   asd --edit alps.json -o alps.html --label title > var/tmp/asd-edit.log 2>&1 &
   echo $! > var/tmp/asd-edit.pid
   sleep 2 && cat var/tmp/asd-edit.log
   ```
   ```
   Editing alps.json at http://127.0.0.1:<ポート>/?token=<token>
   ```
   - 渡すのは、表示された URL の末尾に `&label=title` を足した URL（図と表に `title` を出す）。`token` の無い URL は 403（`Open the editor from the URL that asd --edit printed.`）になる。一度開いたブラウザは、cookie で通る。
   - 渡す前に、渡す URL を自分で開いて確かめる。`curl -s -o /dev/null -w '%{http_code}\n' '<渡す URL>'` が `200` なら開ける。`token` が無いと `403`、エディタが止まっていると `000` になる。`--listen` を付けたときは、利用者に渡す VPN のアドレスの URL で確かめる。
   - 既定では、同じ機械からしか開けない。利用者がほかの端末から開くときは、`--listen <VPN のアドレス>:<ポート>` を付ける。条件は[開発機のアプリを、利用者の端末から開いてもらう](#remote)と同じで、`0.0.0.0` で待たない。
   - 利用者には「Preview で開きます。変えたいところがあれば、F8 で編集に切り替えて直し、Save を押してください。変えたいことを言ってもらえれば、こちらで直すこともできます」と伝える。
   - 保存されると、`var/tmp/asd-edit.log` に `Saved alps.json` が出る。`diff var/tmp/alps.before-edit.json alps.json` で変わった行を読む。遷移や状態が増えたり消えたりしたら、`kata.md` の遷移の表と「BDR の対応表」の行も同じように足し、消してから、完了条件の検査を流す。決まりが変わる直しなら → 手順 1。
   - 利用者の返事（承認か直し）が来るまで止めない。止めると URL は開けなくなる。返事が来たら `kill "$(cat var/tmp/asd-edit.pid)"` で止める。保存で置き換えた版は、ログの `Backups:` のディレクトリに残る。
   - 開けないと言われたら、確かめた URL と同じかを聞き、それでも開けなければ、`kill "$(cat var/tmp/asd-edit.pid)"` でエディタを止めてから、下の Share URL の形に切り替える。止める前に保存された直しは、`alps.json` に残っている。

   開発機に届かない利用者には、`alps.json` を圧縮して入れたエディタの URL を渡し、直したら **Share URL** で URL を返してもらう。渡す版の写しを `var/tmp/alps.shared.json` に取り、URL はその写しから作る。返ってきた URL は、`#profile=` のあとを戻して、写しとの差を見る。変わった行を `alps.json` に写し、上と同じく `kata.md` も直す。
   ```bash
   mkdir -p var/tmp && cp alps.json var/tmp/alps.shared.json &&
   php -r 'echo "https://editor.app-state-diagram.com/?view=preview&label=title#profile=", rtrim(strtr(base64_encode(gzdeflate(file_get_contents("var/tmp/alps.shared.json"), 9)), "+/", "-_"), "="), "\n";'
   php -r 'echo gzinflate(base64_decode(strtr($argv[1], "-_", "+/")));' '<#profile= のあと>' | diff var/tmp/alps.shared.json -
   ```

   ALPS が分からない利用者には、エディタを渡さない。直したいことを言葉で聞き、エージェントが `alps.json` を直して、上と同じく `kata.md` も直す。

**完了条件**:

```bash
cd examples/apps/todo
asd --validate alps.json
```

```
✓ ALPS document is valid (0 warnings, 5 suggestions)
```

`asd --validate` はタグの綴りを検査しない。遷移の `tag` が `tags.html` の語彙にあるかは、語彙の差を取る次のコマンドで確かめる。

```bash
comm -23 <(jq -r '.alps.descriptor[]|select(.tag)|.tag' alps.json | tr ' ' '\n' | grep '^flow-' | sort -u) \
  <(grep -o '<dt id="flow-[a-z-]*"' tags.html | sed 's/<dt id="//;s/"//' | sort -u) | wc -l   # 0
```

状態を変える遷移が、すべて「BDR の対応表」にあることを確かめる。

```bash
comm -23 <(jq -r '.alps.descriptor[]|select(.type=="unsafe" or .type=="idempotent")|.id' alps.json | sort) \
  <(awk -F'|' '/^## /{b=/^## BDR/} b && /^\|/{print $2}' kata.md | grep -o '`[^`]*`' | tr -d '`' | sort -u) | wc -l   # 0
```

逆に、「BDR の対応表」の最初の列の名前が、すべて `alps.json` の `id` にあることを確かめる。エディタで消した遷移や状態の行が残っていると、ここで出る。

```bash
comm -13 <(jq -r '..|objects|.id? // empty' alps.json | sort -u) \
  <(awk -F'|' '/^## /{b=/^## BDR/} b && /^\|/{print $2}' kata.md | grep -o '`[^`]*`' | tr -d '`' | sort -u) | wc -l   # 0
```

どの状態にも入っていない遷移を一覧にする。出てくるのが、アプリの外から入るところとして決めた遷移だけであることを確かめる。状態に入れ忘れた遷移も、ここに出る。

```bash
comm -23 <(jq -r '.alps.descriptor[]|select(.type=="safe" or .type=="unsafe" or .type=="idempotent")|.id' alps.json | sort -u) \
  <(jq -r '.alps.descriptor[]|select((.type // "semantic")=="semantic")|.descriptor[]?.href // empty' alps.json | sed 's/^#//' | sort -u)   # todo は出力なし
```

利用者が ALPS のドキュメントを確認し、承認した。

**兆候と戻り先**:

| 兆候 | 戻り先 |
|---|---|
| `E011`（`tag` を配列で書いた） | 手順 3。空白区切りの 1 つの文字列にする |
| kata の着手前チェックが、ストーリーに無い決まりを求める | → 手順 1、利用者に提案 |
| kata と ALPS の説明が食い違う（409 と 200 など） | 手順 3 で決め、決まりと `kata.md` に書く |
| 利用者が ALPS の画面や遷移を直したいと言った | 手順 3 で直す。決まりが変わるなら → 手順 1 |
| 「BDR の対応表」に、`alps.json` に無い名前が残る（上の 2 つ目の `comm`） | 手順 3。消えた遷移や状態の行を `kata.md` から消す。手順 9 はこの表から SQL を書く |

**実例**: `alps.json`、`kata.md`、[3 章](../../examples/apps/todo/tutorial/03-alps.md)。

<a id="step-4"></a>
## 手順 4 ワイヤーフレームを作る

**入力**: `alps.json`。

**出力**: [`mock/`](../../examples/apps/todo/mock/)。状態ごとの HTML、CSS 3 段階、HAL+JSON の見本、`i18n/labels.json`、`mock-switch`、`mock-check`、`README.md`。画面のないアプリは、HAL+JSON の見本と `README.md` だけ。

**何が、どの順で出るかを、実際の言葉で書く。配置は決めない。** これは情報設計である。配置、大きさ、色は、データのそろった画面を見て決める（[手順 5](#step-5)）。先に見せると、話が見た目に引っぱられる。デザインの世界で[プライオリティガイド](https://alistapart.com/article/priority-guides-a-content-first-alternative-to-wireframes/)と呼ばれるものに近い。

**やること**:

1. Claude Code のスキル `alps-to-mock`（alps-skills プラグイン）で、`alps.json` から `mock/` を作る。依頼の例: 「alps.json から mock/ にモックを生成して」。スキルは生成の規則で、HTML はエージェントが書く。スキルは段階・ラベル・出力先を質問するが、利用者には聞かず、level2・ラベルあり・`mock/` を選ぶ。スキルが使えないときは、完成版の `mock/` をコピーする。
2. HTML の `class` は、すべて ALPS の descriptor id にする。見た目のための class を足さない。項目は大事なものから順に書く。ALPS は順番を決めないので、ここで決める。利用者がその画面で見たいもの、したいことを上に、めったにしない操作と、消す操作を下に置く。仮の文字は使わない。見出し、ボタン、一覧が空のときの文に加えて、項目にも実際にありそうな値を 1 つずつ書く（「物の名前」ではなく「たこ焼き器」）。一覧は 2 行でよい。値を思いつかない要素は、空のままにすると灰色の棒で出る。まだ決まっていない印なので、利用者に聞く。
3. `mock/README.md` に、このディレクトリが何かを数行で書く（ALPS から作ったワイヤーフレームで、`class` は ALPS の id、`html/*.html` をブラウザで開くと見られ、アプリは読まない）。リポジトリを開いた人が、トップの `mock/` を見て迷わないようにする（[`examples/apps/todo/mock/README.md`](../../examples/apps/todo/mock/README.md)）。
4. 画面に出る値が、すべて ALPS にあるか確かめる。無ければ ALPS に足す（`lastPage`、空文字で外す扱い、など）。一覧が空のときの文（「ありません」）を出す要素にも descriptor を置き、空の状態の画面も描く。逆に、ALPS にあるものが全部画面に出ているかは、`mock-check` で数える（完了条件）。項目が 1 つ抜けた画面は、見ても気づけない。
5. **利用者にワイヤーフレームを見せる**（原則 4）。`mock/html/` の全部の画面を、`level2.css` のまま（ALPS の id のラベル付き）`var/tmp/wire/` に撮り、画面ごとの表（画面の名前、スクリーンショットのパス）で渡す（[報告の書き方](#report)）。ラベルは、承認した ALPS のどの項目とリンクが、画面に出るかを示す。聞くことは「要るものが全部あって、大事な順に、ふだんの言葉で並んでいますか」である。画面ごとに、何をいちばん上に置いたかと、数えた結果（ALPS の <N> 項目のうち、抜け 0）を書く。`mock-check` の一覧に出た、隠した項目、入力欄にしか無い項目、画面によって違う項目も、理由を 1 行ずつ添えて書く。書き忘れでも最後の行は `OK` になるので、理由を書けない項目は抜けとして直す。直したいことが出たら、足りない項目は ALPS（手順 3）に戻って直す。ワイヤーフレームは、リンクとボタンを押して画面を移れる（データは変わらない）。利用者がファイルを開けるときは、最初の画面の HTML も渡し、「やりたいことを、画面を押して最後までたどれますか」と聞く。途中で行き止まりになる、戻れない、といったつながりの欠けは、1 枚ずつのスクリーンショットでは見つけにくい。見せる画面はできるだけ多くする。全部の状態に加えて、一覧が空のときや、ページ送りの 2 ページ目など、見え方が変わる場面も撮る。撮り方は手順 5 と同じで、ページの下まで入る高さで撮る。

**画面のないアプリ**（ストーリーに画面が無く、使うのがほかのシステムや AI アシスタントだけのアプリ）では、やること 1〜5 の代わりに、応答の形を `mock/api/` に作る。

- 状態ごとに、HAL+JSON の見本を `mock/api/<状態の id を小文字にした名前>.json` に置く（todo の [`mock/api/`](../../examples/apps/todo/mock/api/) と同じ形）。`html/`・`css/`・`i18n/`・`mock-switch` は作らない。
- JSON ではない応答（表計算で開く CSV など）は、同じ名前で拡張子を変えたファイルにする。失敗の応答の body は `mock/api/error-<失敗の名前>.json` に置く。一覧が空のときや、探して 0 件のときなど、形や値の変わる場面も 1 ファイルずつ置く。
- キーは ALPS の id にする。ALPS に無い名前で書いてよいのは、HAL の語（`_links`・`_embedded`・`href`・`templated`）、IANA のリンクの名前（`self`・`next`・`prev`）、失敗の body の `message`、一覧の配列の名前（todo の `lists`）だけである。
- `mock/README.md` には、画面が無いので `api/` がワイヤーフレームの代わりであることを書く。
- 利用者には、状態ごとの表（状態の名前、ファイルのパス）と JSON を見せ、キーごとに意味を 1 行添える。意味は `alps.json` の `title` と `doc` から書く。JSON が分からない利用者には、JSON の代わりに、状態ごとに項目の `title` を並べた表を見せる。

**完了条件**:

ALPS にあるものが全部画面に出ていることと、`class` が ALPS の id だけであることを、機械で確かめる。`mock-check` の最後の行が `OK` で始まることに加えて、その上の一覧（隠した項目、入力欄にしか無い項目、画面によって違う項目）が意図どおりかを読む。

```bash
cd examples/apps/todo
mock/mock-check alps.json mock/html/*.html   # OK
classes() { for f in mock/html/*.html; do grep -o 'class="[^"]*"' $f; done \
  | sed 's/class="//;s/"//' | tr ' ' '\n' | sort -u; }
comm -23 <(classes) <(jq -r '.alps.descriptor[].id' alps.json | sort -u) | wc -l   # 0
```

画面のないアプリでは、`mock/api/` のキーが、ALPS の id と上の例外だけであることを確かめる。値が配列のキー（一覧の配列の名前）は除き、ほかは出てくるところごとに見る。

```bash
jq empty mock/api/*.json || echo 'mock/api に JSON として読めないファイルがある'
keys() { jq -r '..|objects|to_entries[]|select(.value|type!="array")|.key' mock/api/*.json | sort -u; }
comm -23 <(keys) <(sort -u <(jq -r '..|objects|.id? // empty' alps.json) \
  <(printf '%s\n' _links _embedded href templated self next prev message)) | wc -l   # 0
```

利用者がワイヤーフレームを確認し、承認した。

**兆候と戻り先**:

| 兆候 | 戻り先 |
|---|---|
| 画面に出したい値が ALPS に無い | 手順 3 で ALPS に足す |
| `mock-check` が `MISSING` を出す | 手順 4 で画面に足す。その画面に要らない項目なら、手順 3 で状態から外す |
| 利用者が並びを直したいと言った | 手順 4 で HTML の順を直す |
| 押してたどると、行き止まりになる、戻れない | 手順 3 で ALPS に遷移を足す |
| 利用者が画面の項目やリンクを直したいと言った | 手順 4 で直す。ALPS が変わるなら手順 3、決まりが変わるなら → 手順 1 |
| フォームが空文字を送る項目の扱い（外すのか、変えないのか）が決まっていない | 手順 3。決まりにも書く（→ 手順 1） |
| 画面が、ストーリーに無い操作を求める | → 手順 1、利用者に提案 |

**実例**: [`mock/`](../../examples/apps/todo/mock/)、[4 章](../../examples/apps/todo/tutorial/04-wireframe.md)。

<a id="step-5"></a>
## 手順 5 Fake データを作る

**入力**: `alps.json`、`mock/`。ページ送りが見える件数と、全部完了のリストなど、row が要る場面。

**出力**: [`bin/gen-fake.php`](../../examples/apps/todo/bin/gen-fake.php)（手書き）と、それが作る `var/fake/*.jsonl`（表）と `var/fake/*.json`（応答の見本）（生成）。Fake データを入れた `mock/html/`。利用者が承認したスクリーンショット（`mock/approved/`）。

**やること**:

1. ALPS の意味 descriptor と同じ名前のフィールドで、何度作っても同じ代表データを生成するスクリプトを書く。乱数は固定、「今日」も固定する。
2. 決まり（手順 1）の境目が見える行を入れる。ページ送りが見えるなら 21 件以上のリスト、空リスト、全部完了のリスト。
3. `openCount` や `done` のように書き込みで嘘になる値を、表（`.jsonl`）に入れない。
4. `.jsonl` は表の行（Fake の SQL と seed が読む）、`.json` は応答の見本（docs と schema の検査に使う）。見本は schema ごとに `var/fake/<schema 名>.json` に置き、同名の `.jsonl` と並んでよい。
5. `mock/html/` の画面に出る値を、見本（`var/fake/<schema 名>.json`）の値にそろえる。一覧の画面には、見本の一覧の行を全部（1 ページ分）並べる。間引くと、1 ページの件数が利用者に見えず、手順 10 でできた画面と長さが合わなくなる。一覧が空の画面は、空の行（空リストなど）の値で描く。配置、大きさ、色は、値の入ったこの画面で決めて `level3.css` に書く。
6. **利用者に画面を見せる。** 利用者がデータを見る最初の機会である（原則 4）。見せ方: `mock/html/*.html` の全部の画面のスクリーンショットを撮って渡す。利用者がブラウザで開けるときも撮る。手順 10 で、できた画面と比べるからである。スクリーンショットはページの下まで入る高さで撮り、撮った画像を開いて、下が切れていないことを確かめる。一覧が空のときの画面も撮る。承認までのスクリーンショットは `mock/preview/` に置く。利用者の承認と手順 10 の見比べには、ラベルのない `level3.css` に差し替えた一時コピーを、`mock/html/` の中に作って撮り（相対パスの CSS・画像が変わらない）、撮ったら消す。一時コピーからは、mock にだけある `<footer>` も消す。残すと、手順 10 でどの画面も違って見える。CSS が隠した項目を見つけるため、消す前にこの一時コピーも `mock/mock-check` で数える。`mock/preview/` と `mock/approved/` に置くのは、このラベルなしの画面である。ブラウザの headless 実行（`--headless=new --screenshot=<出力先> <html のパス>`）で撮れる。利用者が違和感を言ったら、手順 1 に戻る。
7. **見本のデータも見せる。** JSON が分かる利用者だけに見せる（[見せ方](#audience)）。ほかの利用者には、画面ごとの表（画面の名前、スクリーンショットのパス）だけで案内し、データは画面の中で見てもらう。JSON が分かる利用者には、画面ごとに 1 行の表（画面の名前、スクリーンショットのパス、見本の JSON `var/fake/<schema 名>.json` のパス）で案内する（[報告の書き方](#report)）。一覧と 1 件の画面など代表の JSON は、メッセージにも載せ、キーごとに意味を 1 行添える。長い一覧は最初の 1 件に縮める。キーは ALPS の id なので、意味は `alps.json` の `title` と `doc` から書く。画面と見え方が違う値（世界標準時の日時など）と、見なくてよいファイル（`.jsonl` など）も書く。
8. 利用者が承認したら、見せたスクリーンショットを `mock/preview/` から `mock/approved/` に移す。手順 10 と最終報告で、できた画面をこのスクリーンショットと比べる。どちらもコミットしない（アプリの `.gitignore` に `/mock/preview/` と `/mock/approved/` を足す）。見比べが済んだあとの画面の記録は、Story Docs のスクリーンショットが受け持つ。

**画面のないアプリ**では、5〜8 の代わりに次のようにする。

- `mock/api/` の見本の値を、`var/fake/<schema 名>.json` の値にそろえる（5 と同じ）。
- スクリーンショットは撮らない。`mock/preview/` と `mock/approved/` も作らない。
- 利用者には、見本の JSON（7 と同じ表とキーの意味）と、JSON ではない応答のファイル（CSV など）を見せる。JSON が分からない利用者には、見本の値を、状態ごとに項目の `title` を見出しにした表で見せる。
- 承認したあとに見本を変えたら、変えたファイルを最終報告の最初に書く（承認したスクリーンショットから画面を変えたときと同じ）。

**完了条件**:

```bash
cd examples/apps/todo
rm -rf var/tmp/fake && mkdir -p var/tmp && cp -R var/fake var/tmp/fake
regen() {  # 作られなくなったファイルを残さないよう、消してから作る
  rm -f var/fake/*.jsonl var/fake/*.json && TZ=$1 php bin/gen-fake.php && diff -r var/tmp/fake var/fake
}
regen UTC          # diff の出力なし
regen Asia/Tokyo   # diff の出力なし（時間帯を変えても同じ）
```

利用者が画面を確認し、承認したスクリーンショットが `mock/approved/` にある。空の一覧のスクリーンショットもある。画面のないアプリでは、利用者が `mock/api/` の見本を確認し、承認した。

**兆候と戻り先**:

| 兆候 | 戻り先 |
|---|---|
| ページ送りや空の場合を見せる行が足りない | 手順 5 で行を足す。足りなさが決まりの不足なら → 手順 1 |
| 翌日に生成物の差分が出る | 手順 5。「今日」を固定する |
| 画面に入れたい値が、見本に無い | 手順 5 で行を足す。値の欄が無いなら手順 4、ALPS に無いなら手順 3 |
| 利用者が「こんな画面ではない」と言った | → 手順 1、ストーリーに戻る |

**実例**: `bin/gen-fake.php`、`var/fake/`、[5 章](../../examples/apps/todo/tutorial/05-fake-data.md)。

<a id="step-6"></a>
## 手順 6 JSON Schema を作る

**入力**: `var/fake/*.jsonl`・`var/fake/*.json`、手順 1 の決まり（長さ・必須・空にできるか）。

**出力**:

- 応答スキーマ（状態ごと）: [`bin/gen-schemas.php`](../../examples/apps/todo/bin/gen-schemas.php)（手書き）が `var/json_schema/` に生成する。
- 状態ではない応答のスキーマ（`list.json`、`todoRef.json`）と、入力のスキーマ（`var/json_validate/` の 4 本）。手書き。

**やること**:

1. Fake を観察して応答スキーマを生成する。`enum`・`format`・null かどうかは生成スクリプトに宣言する。
2. 入力のスキーマに、手順 1 の決まり（必須・文字数・空にできるか）を写す。決まりが変わるとここが変わる。必須の名前は `"pattern": "\\S"` も付け、空白だけの文字列を断る（`minLength: 1` は通す）。検証器は `u` 修飾子付きで照合するので、全角の空白だけの文字列も断る。
3. 応答の `minLength` は、入力が許す下限に揃える（観察した最小長をそのまま使わない）。
4. フォームの空欄は空文字で届く。入力のスキーマでは通し、入力クラスで null に直す。
5. `#[JsonSchema(params:)]` を使うときは `schema:` を組にする。

**完了条件**:

```bash
cd examples/apps/todo
rm -rf var/tmp/json_schema && mkdir -p var/tmp && cp -R var/json_schema var/tmp/json_schema
php bin/gen-schemas.php
diff -r var/tmp/json_schema var/json_schema   # 出力なし
for f in var/json_schema/*.json var/json_validate/*.json; do
  php -r 'json_decode(file_get_contents($argv[1]), false, 512, JSON_THROW_ON_ERROR); echo "ok ", $argv[1], "\n";' "$f"
done
```

全部が `ok`（todo は 9 本）。

**兆候と戻り先**:

| 兆候 | 戻り先 |
|---|---|
| 1 文字の題名が入力を通り、応答の検査で落ちる | 手順 6。`minLength` を揃える |
| 書き込みの応答で `JsonSchemaNotFoundException` | 手順 6。状態ではない応答のスキーマを足す |
| 長さの上限・必須が、決まりと食い違う | 手順 6 のスキーマを直す。決まりが足りなかったなら → 手順 1 |

**実例**: `bin/gen-schemas.php`、`var/json_schema/`、`var/json_validate/`、[6 章](../../examples/apps/todo/tutorial/06-json-schema.md)。

<a id="step-7"></a>
## 手順 7 骨組みを作る

**入力**: Fake データ、スキーマ、`kata.md`。

**出力**: BEAR.Skeleton 1.20 から作ったプロジェクト（`composer.json`、`src/Bootstrap.php`、`src/Module/App.php`、`phpcs.xml`、`phpunit.xml.dist` など）、`src/Module/`（`AppModule`、`FakeModule`）、`src/Query/`（読み書きの interface）、`src/Entity/`、`tests/Fake/`（`FakeSqlQuery`、`FakeIdGenerator`、`FakePages`）、命名テスト（`tests/Architecture/NamingTest.php`）、row の土台（`tests/Story/ResourceStoryTest.php`、`tests/Story/Stories.php`）。`src/` の直下は閉じた一覧（[`src-layout`](../../kata/src-layout.md)）で、`Bootstrap.php`、`Injector.php`、`Types.php` と、`Resource`、`Entity`、`Result`、`Input`、`Query`、`Service`、`Module`、`Provider`、`Factory`、`Attribute`、`Interceptor`、`Provide`、`Exception` のディレクトリだけを置く。

**やること**:

1. PHP 8.5 以上で、BEAR.Skeleton からプロジェクトを作り、アプリのディレクトリに重ねる。`VENDOR` と `PACKAGE` が namespace（`MyVendor\Todo`）になる。

   ```bash
   VENDOR=MyVendor PACKAGE=Todo composer create-project bear/skeleton var/skeleton --no-interaction
   rsync -a --ignore-existing var/skeleton/ ./
   rm -rf var/skeleton
   composer require ray/aura-sql-module ray/media-query ray/input-query
   ```

   - `create-project` は空でないディレクトリに作れない。手順 1〜6 の成果物があるので、`var/skeleton` に作ってから重ねる。
   - 作る場所のパスに `/tmp/` を入れない。`create-project` の最後に流れる `phpcbf` が `phpcs.xml` の `*/tmp/*` の除外にかかり、Skeleton のファイルを整えないまま残す。
   - 重ねるのは `rsync --ignore-existing` にする。手順 1〜6 の成果物を上書きしない。macOS の `cp -n` は、飛ばしたファイルがあると終了コード 1 を返す。
   - `composer require` の 3 つは DB とクエリの部品。HTML の部品は手順 10、マイグレーションは手順 9 で足す。
2. Skeleton の見本を消す。`src/Resource/Page/Index.php`、`tests/Resource/Page/IndexTest.php`、`tests/Story/golden/` の見本、`Stories.php` の見本の row、`tests/Story/HttpStoryTest.php`（手順 9 で作り直す）。
3. 現在時刻は `DateTimeInterface` を constructor に注入して得る。Ray.MediaQuery が束縛しているので、時計の interface は作らない。`AppModule` で `DateTimeZone` を UTC に束縛する。文字列にするのは保存する側。時刻はオブジェクトを作ったときに決まるので、singleton のクラスには注入しない。ID は interface（`IdGeneratorInterface`）にする。
4. リソースが受け取る具象クラス（Factory・Service）は、`AppModule` で `bind(...)->in(Scope::SINGLETON)` と束縛する（todo の `TodoFactory`）。例外は、現在時刻を使うもの（`DateTimeInterface` を受け取るクラスと、それを受け取るクラス）で、`bind(...)` だけにして singleton にしない。`AppModule` のパスは `$this->appMeta->appDir` から組む。`__DIR__` から組まない。
5. `FakeModule` で Fake（`FakeSqlQuery`、`FakeIdGenerator`）と、固定した現在時刻（`DateTimeInterface` に `DateTimeImmutable` のインスタンス）を束縛し、`ResourceStoryTest` のコンテキストを `fake-hal-api-app` にする。モジュールの名前は束縛の中身で付ける。同じ束縛は、手順 10 で DB なしに画面を開くときにも使う。`Stories.php` に `followable()`（ページが出すリンクだけをたどる row）と `apiOnly()`（API だけの row）の 2 つを置き、`ResourceStoryTest` に `apiOnly()` の data provider を足す（Skeleton は `followable()` だけを読む）。
6. 命名テストを写す。`<clone>` は[始める前に](#before)で clone した BEAR.Kata で、`MyVendor\Todo` は自分の namespace にする。

   ```bash
   mkdir -p tests/Architecture
   sed 's/^namespace BEAR\\Kata\\/namespace MyVendor\\Todo\\/' <clone>/tests/Architecture/NamingTest.php > tests/Architecture/NamingTest.php
   ```

   `phpunit.xml.dist` の `<testsuites>` が `tests` 全体を読まないなら、`tests/Architecture` を足す。落ちたら、テストではなく名前を直す。
7. row を 1 件書く。

**完了条件**: 命名テストが green で、最初の row が **red** になる。期待する失敗は `ResourceNotFoundException: app://self/lists`（骨組みだけの時点。完成版の todo で流すと green になる）。

```bash
php vendor/bin/phpunit --exclude-group sql-files tests/Architecture
php vendor/bin/phpunit tests/Story/ResourceStoryTest.php
composer cs
ls src | grep -vxE 'Bootstrap\.php|Injector\.php|Types\.php|Resource|Entity|Result|Input|Query|Service|Module|Provider|Factory|Attribute|Interceptor|Provide|Exception'
```

`--exclude-group sql-files` は、SQL のファイルがまだ無い間（手順 9 まで）だけ付ける。`composer cs` は終了コード 0。`ls src | grep` は何も出さない。出た名前は一覧に無い項目で、[`src-layout`](../../kata/src-layout.md) の問いで置き場所を決め直す。`./vendor/bin/phpcs -v 2>&1 | grep -c Processing` が 0 でないことも確かめる。`phpcs.xml` が `*/tmp/*` を除くので、`/tmp` の下では 0 ファイルを検査して 0 を返す。`-v` の一覧は標準エラーに出るので、`2>&1` が無いと、いつも 0 と数える。

**兆候と戻り先**:

| 兆候 | 戻り先 |
|---|---|
| `create-project` が `is not empty` で止まる | 手順 7 のやること 1。`var/skeleton` に作る |
| `composer cs` が Skeleton の `src/Module/App.php`・`src/Bootstrap.php` で落ちる | 手順 7 のやること 1。作る場所のパスに `/tmp/` が入っていた。`composer cs-fix` で直す |
| `Empty data set provided by data provider` | row を書く（手順 8） |
| `FakePages` が抽象メソッドを持つ | 手順 7 |
| red が `Ray\Di\Exception\Unbound`（具象クラスの束縛が無い） | 手順 7 のやること 4 |
| 実 DB で日時の形が混ざる（9 章で見つかる） | 手順 7。日時を `DateTimeInterface` で渡す |

**実例**: `src/`、`tests/Fake/`、[7 章](../../examples/apps/todo/tutorial/07-skeleton.md)。命名テスト（やること 6）を除くやること 1〜7 は、todo の手順 1〜6 の成果物を空のディレクトリに写し、BEAR.Skeleton 1.20.0 で流して、完了条件の red と `composer cs` まで確かめた。todo は Skeleton 1.20 より前に手で組んだので、`composer.json`・`phpcs.xml`・`phpunit.xml.dist` が Skeleton と違う。`src/Bootstrap.php`・`src/Injector.php`・`src/Module/App.php` は同じである。

<a id="step-8"></a>
## 手順 8 フローごとに row を書く

**入力**: 骨組み、`tags.html` の根拠、手順 1 の決まり。

**出力**: `tests/Story/Stories.php` の row、`src/Resource/App/` のリソース（7 本）、`tests/Story/golden/*.stree.txt`（生成。row と同数）。

**やること**（フロー 1 本ずつ）:

1. フローの根拠 1 つにつき row を 1 つ以上書く。row は `uri`（入口の GET と `#link=` の鎖）、`code`、`path`、`body`、`description`（利用者の言葉の 1 文）、`flow` を持つ。`#link=` の query は `http_build_query()` で組む。`flow` は、その row がたどる遷移の `tag` と同じ語にする。
2. **決まりの row。** 手順 1 の決まりごとに、それを確かめる row を 1 つ書く（重複の拒否、題名なしの拒否、並び順、完了日時が変わらないこと、など）。row にできない決まり（スキーマ違反は例外になる、など）は、PHPUnit の通常のテストで確かめる。「入力画面に理由を出す」のように、入力の検査で断る決まりもこちらに入る。
   - row の `body` は、書いたキーを比べる（ドット区切りで入れ子もたどる）。キーが無いことは書けない。消えた値は null で比べるか、PHPUnit で確かめる。
   - `BEAR\Resource\Code` に 409 の定数は無い。todo の `Lists` のように、リソースに `private const int CONFLICT = 409` を持つ。
   - 文字の並び（題名順など）は、SQLite の既定ではバイト順になる。Fake も `strcmp` で比べる（`<=>` は数字だけの文字列を数として比べ、SQLite と食い違う）。漢字は読みの順に並ばず、英字は大文字が小文字より先に並ぶ（`Zebra` が `apple` より前）ので、題名順を決まりにするときは、報告に書く。
3. red を確かめ、リソースを実装し、green にする。red の理由は `ResourceNotFoundException`、`LinkRelException`、`MethodNotAllowedException`、`No golden file` のいずれか。リソースは row のあとに書く（先に書くと、リソースが無い red を見られない）。red を見ないまま green になった row は、期待値を 1 つ変えて落ちるのを確かめる。
   - 応答の `body` は、リソースの中で配列として書く（`$this->body = ['id' => $todo->id, ...]`）。エンティティに `toArray()` を持たせて body を作らない。リソースを読んでも返す形が分からなくなり、項目を 1 つ足すと、そのエンティティを返すすべての状態（1 件・一覧など）の形とスキーマが一緒に変わる。
4. 生成された木（`var/tmp/story-received/`）を読んでから `story-accept` で承認する。引数なしは全部承認するので、読まずに流さない。
5. golden を記録する run（`ResourceStoryTest` など）には、キャッシュを入れない（`#[Cacheable]` を当てるモジュールを `StoryResource::create()` に渡さない）。キャッシュに当たると `onGet()` とその下の読み込みが走らず、木がそれまでのキャッシュの状態で変わる。書き込みのあとすぐ新しくなること、関わらないページが残ることは、golden とは別の PHPUnit のテストで確かめる。
6. 失敗する書き込み（4xx を row にする遷移）は、専用のパスを持つリソースにする。
7. ページが出さないリンクをたどる row は、`apiOnly()` に置く。承認したスクリーンショットにあったフォームをページから外したときも、その先の失敗の row は `apiOnly()` に置く。外したことは、最終報告の最初に書く（「報告の書き方」）。
8. どの row にも `flow` を書く（手順 10 の完了条件は Untagged が 0）。どのフローにも入らない遷移の row が要るなら、ストーリーが欠けている → 手順 1、利用者に提案。

**完了条件**:

```bash
cd examples/apps/todo
./vendor/bin/phpunit --filter ResourceStoryTest   # OK (17 tests, 105 assertions)
./vendor/bin/phpunit --filter ResourceStoryTest   # 2 回目も同じ（golden が安定）
ls tests/Story/golden | wc -l                     # row と同数（17）
```

全フローに row があり、row の `flow` が `tags.html` の語彙にあること（[同期の検査](#sync)）。

**兆候と戻り先**:

| 兆候 | 戻り先 |
|---|---|
| 書き込みの応答で `JsonSchemaNotFoundException` | 手順 6 |
| 応答の検査で `minLength` が落ちる | 手順 6 |
| 期日を「外す」などで、API が null を前提にしていた | 手順 3（ALPS の説明を空文字に直す） |
| row を書こうとして、ストーリーにも決まりにも無い挙動を選ばされた | → 手順 1、利用者に提案 |
| row がどのフローにも属さない | → 手順 1。ストーリーの欠け（[途中で見つかった欠け](#gaps)） |
| golden が毎回変わる | 手順 7。現在時刻と ID を `FakeModule` で固定する |
| golden が、前に読んだかどうかで変わる | この手順のやること 5。golden の run からキャッシュを外す |

**実例**: `tests/Story/Stories.php`、`tests/Story/golden/`、`src/Resource/App/`、[8 章](../../examples/apps/todo/tutorial/08-stories.md)。

<a id="step-9"></a>
## 手順 9 SQL と実 DB

**入力**: green の row、BDR の対応表。

**出力**: マイグレーション（`var/db/migrations/`）、`bin/seed.php`、`var/db/sql/*.sql`（14 本）、`tests/Story/PersistedModule.php`、`tests/Story/PersistedStoryTest.php`、`tests/Http/index.php`、`tests/Story/HttpStoryTest.php`。

**やること**:

1. 読む SQL と書く SQL を、BDR の対応表に従って書く。複数文の `.sql` は最後の文にも `;` を付ける。
2. 手順 1 の決まりを、SQL で守る。重複は一意索引、並び順は `ORDER BY`、「消すと中身も消える」は 2 文の削除。外部キーの CASCADE に頼らない。
3. 現在時刻と ID だけを固定し、SQL は実物にする束縛（`PersistedModule`）で、同じ row を実 SQLite で流す。
4. Fake と実 SQL が食い違う所（並び順、連鎖削除、`openCount`）は、実 DB の row で突き合わせる。
5. 日付で状態が変わるデータ（期日など）は、`bin/seed.php` が開発用の DB（`composer sqlite:up`）に入れるときだけ、「実行した日 − Fake の今日」だけずらす。ずらさないと、`composer serve` で開いたアプリでは、Fake の今日より前の日付がすべて過ぎた日になる（期日のあるものがすべて期限切れに見える）。テスト用の DB（`composer sqlite:test`）はずらさない。row は固定の時計で流す。
6. 同じ row を HTTP の API で流す（`HttpStoryTest`）。Story Docs の「HTTP Log (API)」は、このテストが書く `tests/Http/log/http/` から作られる。入口（`tests/Http/index.php`）のコンテキストは、row の `uri` が `app://` なら `hal-api-app` にする。DB は row ごとに `var/db/test.sqlite3` のコピーを使う。サーバーは実の時計と ID で動くので、body は比べず、コードとパスだけを見る。今日に依存する row（「先の日は断る」など）があるなら、入口のコンテキストで現在時刻だけを固定する（束縛の差し替え方は `examples/apps/approval/tests/Http/index.php`）。SQL は実物のままにする。固定しないと、その row は日がたつと落ちる。手順 10 の 8 でも同じ固定を使う。

**完了条件**:

```bash
cd examples/apps/todo
composer test    # 実 DB の row を含めて全部 green（全体の件数は手順 10 の終わりで OK (87 tests, 327 assertions)）
```

`composer test` はテスト用 DB を作り直してから PHPUnit を実行する。`phpunit` だけを直接呼ぶと `var/db/test.sqlite3` が無くて落ちる。

**兆候と戻り先**:

| 兆候 | 戻り先 |
|---|---|
| 実 DB だけ並びが違う | 手順 9 の SQL |
| 日時の列に形の違う値が混ざる | 手順 7（日時を `DateTimeInterface` で渡す） |
| 決まりが SQL で守れない（長さの上限など） | スキーマ（手順 6）と SQL の両方。決まりが不明なら → 手順 1 |

**実例**: `var/db/sql/`、`bin/seed.php`、[9 章](../../examples/apps/todo/tutorial/09-sql.md)。

<a id="step-10"></a>
## 手順 10 ページを作り、HTML でも流す

**入力**: App リソース、`mock/` の markup。

**出力**: `src/Resource/Page/`、`templates/`（`layout/Default.php`、`partial/Message.php`、`Error.php`、`Page/*.php`）、`public/index.php`、`composer.json` の `serve:fake` と `story:docs`、`tests/Http/html-index.php`、`tests/Story/HtmlStoryTest.php`、`README.md`。Story Docs（`docs/stories/`、生成。コミットしない）。

**やること**:

1. Page リソースは app リソースを呼ぶ。ページのパスは app と同じにする。
2. テンプレートは `mock/` の markup から作る。ページのリソース 1 つにテンプレートを 1 つ作る。POST だけを受ける専用のパス（`/list-delete`）も、303 と 4xx の応答を描くのでテンプレートが要る。無いと、その POST はすべて 500 になる。**変数は `isset` で守る。** 303 と 4xx でも同じテンプレートが描かれるので、`$message` や `$title` が無い応答で未定義変数の警告が出ないようにする。
3. 書き込みは PRG（POST → 303 → GET）にする。
4. 失敗（見つからない・名前が使われている・今の状態ではできない、など操作を断る画面）は `partial/Message` で、理由と一覧へのリンクを出す。手順 1 の観点 7 の既定。文は `stories.md` の決まりの文を出す。リソースが返す `message` は利用者に向けた文ではないので、そのまま画面に出さない。
5. **HTML のコンテキストでは、4xx をすべて、利用者の言語の 1 文と一覧へのリンクで出す。** 入力が JSON Schema に合わないとき（空の名前）だけでなく、必須の引数が無い POST（`ParameterException`）、形の違う引数（番号に文字を渡したときの `BadRequestException`）、無いパス（`ResourceNotFoundException`、404）も同じである。BEAR の既定のままだと、エラーの JSON（`application/vnd.error+json`）とサーバのファイルのパスが画面に出る。`HtmlModule` で `QiqErrorModule`（`bear/qiq-module`）を install し、`templates/Error.php` で、渡される `$code` ごとに `stories.md` の決まりの文を出す。`$code` だけではどの決まりに外れたかが分からないので、400 の文は決まりをまとめた 1 文にする。例外の `message` は画面に出さない。空白だけの名前は、JSON Schema の `"pattern": "\\S"` で断る。フォームの `required`・`maxlength` だけに頼らない（空白だけの名前や、URL を直に開いた要求は通る）。実例は todo の `src/Module/HtmlModule.php` と `templates/Error.php`（[10 章](../../examples/apps/todo/tutorial/10-pages.md)の 5 節）。一覧が 2 つ以上あり、画面によって戻る一覧が違うとき（事務局の一覧と、買い物に来る人の一覧など）は、`QiqErrorModule` の install のあとで `ErrorInterface` を自分のクラスに束縛し、要求のパスとメソッドから決めた値を `templates/Error.php` に渡す。`QiqErrorModule` が渡す値には、要求のパスもメソッドも無い。
6. 入口: `/` を開いたら、最初の画面（手順 1 の観点 6）へ 303 で移す。`/` のページリソースは `Location` を返すだけで、テンプレートも ALPS の状態も持たない。テンプレートを持たないページは `$this->view = '';` を置く。無いと Qiq の `FileNotFound` で 500 になる。
7. `tests/Http/html-index.php` が、PHP の警告を例外にして 500 にする（`set_error_handler`）。これで警告が出るテンプレートは row で落ちる。
8. 今日に依存する row があるなら、`tests/Http/html-index.php` が使うコンテキストでも現在時刻を固定する。SQL は実物のまま、現在時刻だけを固定するモジュールを足す（`PersistedModule` と同じ考え）。実際の時刻のままだと、Fake の今日を前提にした row が、日がたつと落ちる。
9. 同じ row（`followable()` だけ）を HTML で流す。
10. 画面を DB なしで開けるようにする。`public/index.php` は、コンテキストを環境変数 `BEAR_CONTEXT` から読み、無ければ `html-app` にする。`composer.json` に、`BEAR_CONTEXT` を `fake-html-app` にして `php -S` を動かす `serve:fake` を、`serve` とも、ほかのサーバーとも重ならないポートで置く（todo の `composer.json`）。両方を動かしたまま、同じ画面を並べて開ける。row と同じ `FakeModule` が束縛され、承認した画面と同じ Fake データ（手順 5）が出る。書き込みは 303 まで進むが、残らない（要求ごとに `var/fake/` を読み直す）。
11. row で書けない決まり（4xx の画面の文言、パスが出ないこと）は、PHPUnit の通常のテストで HTML の応答を確かめる（todo の `tests/Http/ErrorPageTest.php`）。断られた画面（400・404・409）ごとに、`stories.md` の決まりの文が出ていて、`.php`・`/vendor/`・`vnd.error` を含まないことを見る。決まりごとに、どの row かテストで確かめたかを、最終報告に書く。自分で `HttpResource::create` を使うテストは、ログのディレクトリを先に作る。無いと `file_put_contents` の警告が出る。
12. `README.md` を英語で書く。節は `Description` / `Setup` / `Usage` / `Documentation` / `Links` の順にする。`Description` には何のアプリかを利用者の言葉で書き、`Setup` と `Usage` にはコマンドを composer のスクリプト名で書く。数とコマンドの出力は書かない。ストーリー・ALPS・Story Docs は写さず、リンクにする。各スクリプトの説明は `composer.json` の `scripts-descriptions` に置く（[`app-readme`](../../kata/app-readme.md)）。
13. `composer.json` の `story:docs` を、`story-screens` で画面を撮ってから `story-docs --alps=.` を流す形にする（todo の `composer.json`）。`story-docs` は前に撮った画像をそのまま使うので、別々に流すと、文は新しいのに画面が古い Story Docs になる。画面が多いと 5 分を超えることがあるので、composer の時間の上限（300 秒）を外す。Chrome が無ければ、何も撮らずに先へ進む。

**画面のないアプリ**では、ページ、テンプレート、`HtmlModule`、`tests/Http/html-index.php`、`HtmlStoryTest` を作らない。README（12）は作る。`story:docs` は `story-docs --alps=.` だけにする（HTML のログが無いと `story-screens` は失敗する）。row は、入口から応答が返すリンクだけをたどるものを `followable()` に、使う側のシステムが自分で組み立てる要求（知らない番号、形の違う値）を `apiOnly()` に置く。入口の `/` は 303 で移さず、入口の状態（できることへのリンクの一覧）を返す。完了条件のうち、4xx の画面の `probe`、テンプレートの `class` の検査、`mock/approved/` との見比べは流さない。`mock/api/` の見本と、できた応答を比べる手順は、まだ無い（[確かめていないこと](#not-covered)）。

**完了条件**:

```bash
cd examples/apps/todo
composer test                          # OK (87 tests, 327 assertions)
composer story:docs                    # Generated 18 files in .../docs/stories
```

`docs/stories/index.md` の末尾が `## Unfollowed Transitions (0)`（どの遷移も、400 未満で終わる row にたどられている）で、`grep -c Untagged docs/stories/index.md` が 0（`flow` の無い row が無い）であること。

テンプレートの `class` が、ALPS の id だけであることを確かめる。手順 4 の `comm` は `mock/` しか見ないので、テンプレートを書くときに足した名前は、ここで初めて見つかる。

```bash
php <<'PHP'
<?php
$names = [];
foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator('templates', FilesystemIterator::SKIP_DOTS)) as $file) {
    $template = file_get_contents($file->getPathname());
    if ($template === false) {
        exit(1);
    }

    preg_match_all('/(?<!\S)class\s*=\s*(?|"([^"]*)"|\'([^\']*)\'|([^\s"\'=<>`]+))/i', $template, $matches);
    array_push($names, ...preg_split('/\s+/', implode(' ', $matches[1]), -1, PREG_SPLIT_NO_EMPTY));
}
$ids = array_column(json_decode(file_get_contents('alps.json'), true, flags: JSON_THROW_ON_ERROR)['alps']['descriptor'], 'id');
foreach (array_diff(array_unique($names), $ids) as $name) {
    echo $name, "\n";
}
PHP
```

allowlist に置いた名前のほかは、何も出ず、終了コードが 0 であること。この検査が読むのは、テンプレートに直に書いた `class="…"` だけである。`{{ }}` などで組み立てる `class` は、出うる名前を自分で ALPS と比べる。

出た名前が画面に出る意味（項目、空の一覧の文、入力の誤りの文）なら、ALPS に足し、`mock/` の `class` にも足して（→ 手順 3、手順 4）、最終報告に書く。ストーリーの外の画面（試用のサインインなど）の名前は ALPS に入れず、[`alps-reference-integrity`](../../kata/alps-reference-integrity.md) のテストに、テンプレートの `class` の allowlist（名前と、それを使うテンプレート）を設けて、理由と一緒に置く。`#[Alps]` の allowlist とは分ける。各行について、その名前が ALPS にまだ無く、書いたテンプレートでだけ使われていることも、テストで確かめる（使われなくなった行や、ほかのテンプレートに広がった名前で落ちる）。出てよいのは、この allowlist の名前だけである。

アプリの外から入る遷移（手順 3 の、どの状態にも入っていない遷移の `comm` が出すもの）は、row の `uri` がその行き先から始まっても、たどった遷移に数えられない。どの状態からもリンクが無いからである。そうした遷移が残るときは、`## Unfollowed Transitions` に残るのが手順 3 の `comm` の出す遷移だけで、どれにも行き先から始まる row があることを確かめる。外から入る遷移が書き込み（POST など）のときは、行き先から始まる row は GET しか確かめない。row は入口の GET と `#link=` の鎖なので、どの状態もリンクを出さない書き込みは送れない。その書き込みを送って結果を見る PHPUnit のテストを別に置く。番号を入れて読む遷移が残っていたら、手順 3 に戻り、それを出す状態に入れる（画面のないアプリの試行では、受付番号で記録を読む遷移を入口の状態に入れて 0 にした）。

4xx の画面を、`composer serve` で動かしたアプリで確かめる。次の 4 つは、どれも応答が 4xx で、利用者の言語の理由の 1 文と一覧へのリンクがあり、`.php`・`/vendor/`・`vnd.error` を含まないこと。`/` が最初の画面へ 303 で移ること。`probe` は、全部を満たすと `ok` を出す。つながらないときや、どれかが外れたときは、外れたものを出して止まる。禁じた文字列が 0 件なだけでは、合格にしない（つながらなくても 0 件になる）。

```bash
probe() {  # probe <状態> '<理由の文>' <curl の引数…>
  local res code
  res=$(mktemp)
  code=$(curl -sS -i -o "$res" -w '%{http_code}' "${@:3}") || return 1
  [ "$code" = "$1" ] || { echo "status $code"; return 1; }
  grep -q -F -- "$2" "$res" || { echo 'no reason'; return 1; }
  grep -q -F 'href="/<一覧>"' "$res" || { echo 'no list link'; return 1; }
  ! grep -n -e '\.php' -e '/vendor/' -e 'vnd.error' "$res" || return 1
  echo ok
}
probe 400 '<理由の文>' -X POST http://127.0.0.1:8080/<フォームの送り先> -d '<必須の項目>=' &&   # ok（空の項目）
probe 400 '<理由の文>' -X POST http://127.0.0.1:8080/<フォームの送り先> &&                     # ok（必須の引数なし）
probe 400 '<理由の文>' 'http://127.0.0.1:8080/<画面>?<番号の引数>=abc' &&                       # ok（番号に文字。ほかの必須の引数も付ける）
probe 404 '<理由の文>' http://127.0.0.1:8080/no-such-page &&                                  # ok（無いパス）
curl -sS -o /dev/null -w '%{http_code} %{redirect_url}\n' http://127.0.0.1:8080/         # 303 .../<最初の画面>
```

ページの POST を CSRF で守っているアプリ（手順 3）では、トークンの検査が、JSON Schema の検査より先に働く。必須の引数が 1 つも無い POST は、引数の解決で先に 400 になるので、そのまま通る。引数がそろっていてトークンだけ無い POST は 403 になり、`templates/Error.php` の「その他」の文が出る。空の項目の 400 を確かめるときは、フォームからトークンを取り（`curl -c`・`-b`）、`Sec-Fetch-Site: same-origin` を付けて送る。

よその origin からの POST が断られることも、同じトークンと Cookie で確かめる。トークンが正しくないと、origin の検査が働いていなくても 403 になり、見分けられない。`same-origin` で 303 になる POST を、`cross-site` に変えて送る。検査が働いていなければ書き込みが実行されるので、DB に触らない `composer serve:fake` で流す。許す origin の環境変数は、`serve:fake` のポートに合わせる。

```bash
post() {  # post <Sec-Fetch-Site の値>
  curl -sS -o /dev/null -w '%{http_code}\n' -b <cookie のファイル> -H "Sec-Fetch-Site: $1" \
    --data-urlencode '_csrf_token=<フォームから取ったトークン>' -d '<正しい入力>' http://127.0.0.1:8082/<フォームの送り先>
}
post cross-site    # 403
post same-origin   # 303
```

`cross-site` が 303 なら、許す origin が束縛されていない（[`csrf-same-origin-protection`](../../kata/csrf-same-origin-protection.md) の「どちらの門を arm するか」）。

`var/tmp/screens/` を空にしてから（`rm -rf var/tmp/screens && mkdir -p var/tmp/screens`。todo は `composer clean:screens` にしている）、できた画面を `composer serve:fake` で開き、`mock/approved/` と同じファイル名でそこに撮る。承認したときと同じ Fake データが出るので、DB は用意しない。一覧が空の画面は、Fake に空の一覧（手順 5 の境目）があれば、それを開いて撮る。Fake のデータのままでは出ない画面（書き込んだあとの状態や、1 つしかない一覧が空の状態）は、下のように `var/fake/*.jsonl` の行を一時的にその状態に書き換え、`composer serve:fake` で開いて撮る。要求ごとに読み直すので、サーバーは動かしたままでよい。あとの `mock-check` に渡す HTML も、このときに `save` で保存する。全部の画面を撮ったことを確かめてから、1 枚ずつ見比べる。

```bash
rm -rf var/tmp/app && mkdir -p var/tmp/app   # HTML の置き場。最初に 1 度だけ空にする
save() {
  local body; body=$(curl -fsS "$2") && printf '<!DOCTYPE html><base href="%s">%s' "$2" "$body" > "var/tmp/app/$1.html"
}
```

```bash
rm -rf var/tmp/fake && mkdir -p var/tmp && cp -R var/fake var/tmp/fake   # 書き換える前に写しを取る
# var/fake/*.jsonl を書き換え、画面を撮り、save <画面の名前> <URL> で HTML を保存する
composer fake && diff -r var/tmp/fake var/fake                           # 元に戻ったことを確かめる。diff の出力なし
```

```bash
comm -3 <(ls mock/approved) <(ls var/tmp/screens)   # 出力なし
```

できた画面も、ALPS と数える（画面のないアプリでは流さない）。ほかの画面の HTML も `save` で 1 枚ずつ保存し（CSS が読めるように `<base>` が付く。別のシェルで流すときは `save` を定義し直す）、書き換えて撮った画面の HTML と一緒に、手順 4 と同じ `mock-check` に渡す。`class` が ALPS の id なので、見た目の CSS が何であっても数えられる。

```bash
save listindex http://127.0.0.1:8082/lists &&
save todolist 'http://127.0.0.1:8082/todos?listId=1' &&   # 書き換えずに出る全部の画面について
mock/mock-check alps.json var/tmp/app/*.html   # OK。開けない画面があれば、数えずに止まる
```

どこに何が出ているかを見たいときは、できた画面の `<link>` の CSS を `level2.css` に替えて開くと、ALPS の id が出る。

消えたフォームや項目があれば、最終報告の最初に書く。見比べた枚数（承認した <N> 枚のうち <N> 枚）も最終報告に書く。

利用者への最終報告では、承認したスクリーンショットから変えたことを最初に書き、そのあとに実装した既定を平易な言葉で 1 つずつ挙げる（「報告の書き方」）。PHP が分かる利用者には、コード、golden、Story Docs の場所も案内する（[見せ方](#audience)）。

**兆候と戻り先**:

| 兆候 | 戻り先 |
|---|---|
| 303・201 の応答の body に PHP の警告が出ている | 手順 10 のテンプレート（下の B10）。**警告があっても、ステータスの row は通る**ので、エラーハンドラで例外にしておく |
| テンプレートの `class` に、ALPS に無い名前がある | 手順 3 で ALPS に足し、手順 4 の `mock/` にも足す |
| HTML で `LinkRelException`（ページが出さないリンク） | その row を `apiOnly()` に移す（手順 8） |
| 書き込みの応答の形・パスが、API と HTML で食い違う | 手順 3（303 + Location、専用のパス）。row は手順 8 で直す |
| 画面にストーリーに無い操作がほしくなる | → 手順 1、利用者に提案 |

**実例**: `src/Resource/Page/`、`templates/`、`tests/Http/html-index.php`、[10 章](../../examples/apps/todo/tutorial/10-pages.md)。

<a id="demo"></a>
## 完成後: 試してもらい、終わり方を選んでもらう

最終報告のあと、できたアプリを利用者に触ってもらう。原則 4 の 5 回の確認には数えない。

1. 利用者の端末から開発機に届くなら（VPN など）、開発機で動かしたアプリを開いてもらう（[開発機のアプリを、利用者の端末から開いてもらう](#remote)）。届かなければ、この 1 は飛ばす。
2. 次のどちらにするかを、利用者に選んでもらう。ボタンを出せるクライアントでは、ボタンにする。
   - **終了**: 開発機のサーバーを止める。
   - **ブラウザで動く形にして公開する**: 下のデモを作り、[公開するサイトの形](#site)で公開する。

ブラウザで動く形は、アプリを 1 つの phar にまとめ、PHP WebAssembly で利用者のブラウザの中で動かす。手順 1〜10 には入らない。データはそのブラウザに残り、`play/?reset` を開くと初めのデータに戻る。作り方と確かめ方は [`wasm-demo`](../../kata/wasm-demo.md) にある。

- 使えるのは SQLite と一部の拡張だけである。外のサービスと、ブラウザの中に無いもの（cron、メール）は、デモで何に代えるかを既定で決め、最終報告に書く。
- 報告には、デモとリセットの 2 つの URL を並べて書く。
- 公開する（GitHub Pages などに置く）のは、利用者が選んだときだけにする。

<a id="site"></a>
### 公開するサイトの形

GitHub Pages などに公開するときは、次の 4 つの場所を持つサイトにする。どれも 1 つの workflow で作り、生成物はコミットしない。

| パス | 中身 | 作り方 |
|---|---|---|
| `/` | 何のアプリかの 1 段落と、ほかの 3 つ・ALPS の図・リポジトリへのリンク | `docs/index.md`（手書き、英語）を Jekyll で `index.html` にする |
| `/play/` | ブラウザで動くデモ。隣に `/play/?reset` のリンクを置く | [`wasm-demo`](../../kata/wasm-demo.md) の `wasm/dist/` を写す |
| `/apidoc/` | リソース・引数・応答の文書と OpenAPI | BEAR.ApiDoc。`bear/api-doc` を require に入れ（`src/` の `#[Alps]` がこのパッケージの属性なので、require-dev では、dev の依存を外した phar で要求が失敗する）、BEAR.Skeleton と同じ形の `apidoc.xml`（`format` は `html,openapi,llms,bindings`、`alps` は `alps.json`）を置く。`./vendor/bin/apidoc`（`composer doc`）のあと、Redocly で `openapi.html` を作り、ALPS の図を `alps.html` として隣に写す（API の文書が `alps.html#…` を指す） |
| `/storydoc/` | Story Docs。row ごとの 2 つのログ、画面のスクリーンショット、フローの図 | `story-screens` で撮り、`story-docs --alps=docs --out=docs/storydoc` で作る。フローの図は `flow-` のタグごとに `asd -f svg --label title --tag <フロー> -o docs/alps.<フロー>.svg alps.json` で作る |

ALPS の図（`alps.html`）、`alps.json`、`tags.html` はサイトの直下に置く。Story Docs のページは、図を `../alps.html` で指す。

- BEAR.ApiDoc の再利用 workflow は、自分で Pages に deploy する。ほかの場所と同じサイトにするので、その workflow は使わず、同じ手順を自分の workflow の中で流す。
- スクリーンショットの日本語のために、CI でフォント（`fonts-noto-cjk`）を入れる。
- README の `Links` に、サイトのトップと 4 つの場所を並べる（[`app-readme`](../../kata/app-readme.md)）。
- 場所を移したときは、前のパス（`/stories/` など）に、移った先へ送るページ（`<meta http-equiv="refresh">`）を置く。

実例は [MyVendor.StreetNotices](https://github.com/bearsunday/MyVendor.StreetNotices) の [`pages.yml`](https://github.com/bearsunday/MyVendor.StreetNotices/blob/1.x/.github/workflows/pages.yml) と、公開した[サイト](https://bearsunday.github.io/MyVendor.StreetNotices/)である。このリポジトリの例（todo・approval）は、1 つのサイトに複数のアプリを並べているので、この形ではない。

<a id="remote"></a>
### 開発機のアプリを、利用者の端末から開いてもらう

利用者の端末から開発機に VPN（Tailscale など）で届くときは、phar にせず、開発機で動かしたアプリを開いてもらってもよい。VPN の中の端末なら誰でも開けるので、VPN に利用者のほかの人がいるときは、VPN の設定で届く端末を限るか、この方法を使わない。

- `composer.json` の `serve` のコマンドを、待つアドレスだけ VPN のアドレスに替えて流す（`php -S 127.0.0.1:8080 -t public` なら `php -S <VPN のアドレス>:<ポート> -t public`）。router の引数（`public/page.php` など）があれば、そのまま残す。`0.0.0.0` で待たない。通信は暗号化されない HTTP である。
- ページの POST を同じ origin に限っているアプリ（[`csrf-same-origin-protection`](../../kata/csrf-same-origin-protection.md)）では、許す origin の環境変数を、渡す URL の origin（`http://<VPN のアドレス>:<ポート>`）にする。同じ機械でも、IP と名前は別の origin である。渡したのと違う形の URL で開くと、画面は出るが、書き込みは 403 で断られる。渡す URL は 1 つにする。
- 開いてもらう前に、開発用の DB の写しを `var/tmp/` に取る（`sqlite3 <DB> ".backup <写し>"`）。初めのデータに戻してほしいと言われたら、サーバーを止めてから `sqlite3 <DB> ".restore <写し>"` で戻す。写しをファイルの `cp` で上書きしない。DB の隣に `-wal` のファイルが残っていると、写しを取ったあとの書き込みが、戻した DB に入り直す。
- 終わったらサーバーを止める。

<a id="gaps"></a>
## 途中で見つかった欠け

手順を進める間に、前の成果物の穴が見つかる。見つけた穴が利用者に見えることなら、手順 1 に戻って提案する。見えないことなら、見つけた手順の成果物の中で直す。戻りの一覧は [付録](../../examples/apps/todo/tutorial/appendix-back-edges.md)（B1〜B11）にある。

| 気づいたこと | 意味すること | 戻り先 |
|---|---|---|
| row がどのフローにも属さない（`story-docs` の index の「Untagged」に出る）。例: リストの名前変更・削除の row | ストーリーが欠けている | → 手順 1。ストーリーとして利用者に提案する |
| kata の着手前チェックが、ストーリーに無いことを聞く（リスト名の重複、B1） | 利用者に見える決まりが欠けている | → 手順 1、利用者に提案。既定は実装して報告する |
| 値を空にする方法が API とフォームで食い違う（B4）、決まりに書いていない | 値の決まりが欠けている | 手順 3（ALPS）、手順 6（スキーマ）。決まりには → 手順 1 |
| ページ送りの「次へ」を出す条件がデータに無い（B5、`lastPage`） | ALPS の項目が欠けている | 手順 3 |
| 実 DB の並びが Fake と違う、同順位の並びが決まっていない | 並びの決まりが欠けている | → 手順 1。決まりに「並びは決めない」と書く |
| 完了日時が 2 回目で変わる、2 回目に 409 が返る | 繰り返しの操作の決まりが欠けている | → 手順 1。kata と ALPS の食い違いを決めて決まりに書く |
| 消す操作が、関連するデータにも及ぶ | 消したときの決まりが欠けている | → 手順 1 |
| **303・201 の応答の body に PHP の警告（`Undefined variable $message`）が出ていたが、ステータスの row は通っていた（B10）** | row は status code と path しか見ない。テンプレートが、変数の無い応答（303・4xx）でも描かれている | 手順 10 のテンプレートを `isset` で守る。`tests/Http/html-index.php` に警告を例外にする `set_error_handler` を入れて、警告を 500 として row に落とさせる。利用者への報告は不要 |
| ページが出さないリンクの row が HTML で `LinkRelException`（B9） | その row は API だけの row | 手順 8。`apiOnly()` に移す |
| 消す・直す操作がページから送れない（`_method` の POST を `LinkException` で拒まれる）。失敗の row の `path` が API と HTML で違う | 手順 3 で、ページから送る PUT・DELETE を専用のパスにしていなかった | 手順 3。App と Page を同じ専用のパスにし、row と golden を直す |
| 4xx の画面に、エラーの JSON やファイルのパス、決まりの文ではないメッセージが出ている | 4xx を BEAR の既定のまま返している。row は status code と path しか見ないので、テストは全部通る | 手順 10 のやること 4・5。決まりの文を出し、PHPUnit で持つ |
| ページの専用のパスへの POST が、すべて 500 になる | そのパスのテンプレートが無い | 手順 10 のやること 2 |
| HTML の row だけが、日によって 409 になる | HTML のコンテキストの現在時刻が固定されていない | 手順 10 のやること 8 |
| `composer serve` で開いたアプリで、期日のあるものがすべて期限切れに見える | 開発用の DB の日付が Fake の今日のまま | 手順 9 のやること 5 |
| 画面の日時が UTC のまま出ている。過ぎた日を入れられるかが決まりに無い（B11） | 時間と日付の決まり（観点 9）が欠けている | → 手順 1。決まりに書き、テンプレートで直して報告する |
| 利用者が、完成した画面を見て「こうではない」と言った | ストーリーか決まりが違う | → 手順 1 |

「利用者に見える」かどうかの判断: 画面の文言、並び、件数、重複、戻せるか、消したときに何が消えるか、は見える。ステータスの番号、パス、SQL、型は見えない。

<a id="change"></a>
## ストーリーを変えるとき

利用者がストーリーや決まりを変えたら、変更の種類に応じて、影響を受ける一番前の成果物から順に直す。直したら、そこから下流の生成物を作り直す。`stories.md` を直したら、利用者の承認まで止まる（原則 4）。

手書きの成果物（`alps.json`、`tags.html`、`stories.md`、`kata.md`）は、変える行だけを手で書き換える。`jq` や `json_encode` で読み直して書き出さない。書式（字下げ、キーの並び、1 行に書いた配列）が変わり、承認する差分が読めなくなる。直す前に `var/tmp/` へ写しを取り、直したら `diff` で、変えた行だけが変わったことを確かめる。

### 成果物が生成か手書きか

| 成果物 | 生成か手書きか | 生成するコマンド |
|---|---|---|
| `stories.md` | 手書き（利用者の承認が要る） | なし |
| `tags.html` | 手書き | なし |
| `alps.json` | 手書き | なし。検査は `asd --validate alps.json` |
| `alps.html` | 生成（コミットしない。アプリの `.gitignore` に `/alps.html` を足す） | `asd --label title alps.json` |
| `kata.md` | 手書き | なし |
| `mock/` | スキル `alps-to-mock` で生成、手で直せる | スキルに依頼 |
| `mock/approved/` | 利用者が承認したスクリーンショット（コミットしない。`.gitignore` に `/mock/preview/` と `/mock/approved/` を足す） | なし。承認したときに `mock/preview/` から移す |
| `var/fake/*.jsonl`、`var/fake/*.json` | 生成（`bin/gen-fake.php` は手書き） | `composer fake` |
| `var/json_schema/{listIndex,todoList,todo}.json`、`var/fake/observations.md` | 生成（`bin/gen-schemas.php` は手書き） | `composer schema` |
| `var/json_schema/{list,todoRef}.json`、`var/json_validate/*.json` | 手書き | なし |
| `tests/Story/Stories.php`（row） | 手書き | なし |
| `tests/Story/golden/*.stree.txt` | 生成（人かエージェントが読んで承認する） | `./vendor/bin/phpunit` → `composer story:accept`（`story-accept [filter]`） |
| `tests/Fake/FakeSqlQuery.php` | 手書き。SQL から生成されないので、並び順・件数の決まりは SQL と二重に持つ | なし |
| `var/db/sql/*.sql`、マイグレーション | 手書き | なし。seed は `bin/seed.php`（`composer sqlite:up` が流す） |
| `src/Resource/`、`templates/` | 手書き | なし |
| `README.md` | 手書き | なし |
| `docs/stories/` とそのスクリーンショット | 生成（コミットしない） | `composer test` のあとに `composer story:docs` |

### 変更の種類 × 影響する成果物

行は変更の種類、列は成果物。表の外にも、決まりの語句を `tutorial/*.md` と `stories.md` の「作らないもの」に書いていることがある（並び順なら「nearest due date」「The priority is not used for the order」）。語句で `grep` して直す。

「直」は手で直す、「作」は生成コマンドで作り直す、「確」は直す必要がないかを確かめる、空欄は影響しない。

行の選び方: 新しい目的（フロー）が増えるなら「ストーリーを足す」。目的は同じで、ボタンやフォーム（遷移）が増えるなら「既存のストーリーに操作を足す」（「完了した ToDo を未完了に戻す」）。遷移は増えず、見せる値や入れる値だけが増えるなら「項目を足す」。2 つに当たるときは、上の行を選ぶ。

| 変更の種類 | stories.md | tags.html | alps.json | kata.md | mock | Fake | スキーマ | row | golden | SQL | テンプレート |
|---|---|---|---|---|---|---|---|---|---|---|---|
| ストーリーを足す | 直 | 直（フロー 1 つ） | 直（遷移・タグ） | 直 | 直（画面を足す） | 作 | 確 | 直 | 作 | 直 | 直 |
| 決まりを足す・変える（値の制約） | 直 | 確（根拠） | 確（説明） | 直 | 確 | 確 | 直（入力） | 直 | 作 | 直（一意索引など） | 確（`maxlength` など） |
| 並び順・件数を変える | 直 | 直（根拠の文） | 確 | 直 | 確 | 直→作（`gen-fake.php` と `FakeSqlQuery.php`） | 確 | 直（新 row） | 作 | 直（`ORDER BY`・件数） | 確 |
| 既存のストーリーに操作を足す（項目も増える） | 直（ストーリーと決まり） | 直（フロー 1 つ） | 直（遷移・descriptor・タグ） | 直 | 直（ボタン・フォーム） | 直→作 | 直→作 | 直（新 row、既存 row の期待値） | 作 | 直（マイグレーションを足す・SQL） | 直 |
| 項目を足す | 直（決まりも） | 確 | 直（descriptor） | 確 | 直（値の欄） | 直→作 | 直→作 | 直（一覧の body を配列で比べる row も） | 作 | 直（マイグレーションを足す・SQL） | 直 |
| 機能を外す | 直（「作らないもの」へ） | 直（フローを外す） | 直（遷移を外す） | 直 | 直（画面・ボタンを外す） | 確 | 確 | 直（row を消す） | 消す | 直 | 直 |

mock を直したら、手順 4 の `mock-check` と `comm` を流す。画面が変わる変更は、直した画面のスクリーンショットを最終報告に添え、利用者が承認したら `mock/approved/` のスクリーンショットを差し替える。`mock/approved/` はコミットしないので、別の場所で変更を始めると手元に無い。そのときは、変える画面の承認したスクリーンショットだけを `mock/approved/` に置いて見比べ、変えない画面は、公開している Story Docs の画面と変わっていないことを確かめる。置いた画面が全部撮れたかは、`comm -23 <(ls mock/approved) <(ls var/tmp/screens)` が何も出さないことで確かめる（手順 10 の `comm -3` は、承認した全部の画面がそろっているときに使う）。

画面のないアプリには `mock/html/` も `mock/approved/` も無い。`mock-check` の代わりに、手順 4 の `mock/api/` の確かめを流す。スクリーンショットの代わりに、直した `mock/api/` の見本を最終報告で見せ、利用者の承認を取る。

### 直す順

1. **`stories.md`**: 利用者に見せて承認を得る（原則 4）。変えた行を先に見せる。操作を足すときは、誰が、どの状態のときにその操作をできるかの既定を決まりに書いて、一緒に承認を取る。新しい決まりが古い決まりと食い違うときは、古い決まりを書き換える（足さない）。先に、古い語句を `stories.md`・`kata.md`・`tags.html` で `grep` する。決まりの数（手順 1 の `grep -c`）は、既存の行を直しただけでは変わらない。
2. **`tags.html`**: フローの目的と根拠を直す。ストーリーの数とフローの数を合わせる。
3. **`alps.json`**: 状態・遷移・descriptor・タグを直す。`asd --validate alps.json`。
4. **`mock/`**: 変わった画面の HTML を直し、手順 4 の `mock-check` と `comm` を流す。画面のないアプリでは、変わった状態の `mock/api/` の見本を直し、手順 4 の `mock/api/` の確かめを流す。
5. **`kata.md`**: 決めたことと、BDR の対応表を直す。
6. **Fake**: `bin/gen-fake.php` を直し、`composer fake`。並び順は `tests/Fake/FakeSqlQuery.php`（手書き）にも同じ並びがあるので、両方を直す。
7. **スキーマ**: `bin/gen-schemas.php` と手書きのスキーマを直し、`composer schema`。項目が 1 件の応答だけにあるときは、共通の項目の定義を一覧と 1 件で共有し、1 件のスキーマにだけ足す。
8. **row**: `Stories.php` を直す。`phpunit`（red を確かめる）。並び順の変更は、同順位を作る row を足す。古い並びの鍵で同順位になり、新しい鍵で違いが出る ToDo を作って一覧を取り、その位置を確かめる。`ResourceStoryTest`（Fake）と `PersistedStoryTest`（実 SQLite）の両方で red になること。ID は、Fake は先頭に並ぶ値、実 DB は乱数なので、新しい ToDo が古い並びで最後になる例（優先度の低いもの）を選ぶか、2 回流す。古い SQL に戻して red を確かめてから受け入れる。
9. **リソース・SQL・テンプレート**: 実装して green にする。`composer test`。列を足すときは新しいマイグレーションを足し、既存のマイグレーションは書き換えない。項目を足すと、一覧の `body` を配列で比べている row も落ちる。落ちた row の期待値に項目を足す。SQLite の真偽値は int で届く。Fake と実 SQL で型が合うよう、受ける側で bool に直す。
10. **golden**: `var/tmp/story-received` を消してから `phpunit` を流し、作られた木を**読んで**から `composer story:accept`（引数なしは、前の試行で残った木も全部承認する。`composer story:accept -- <slug>` で絞るか、`ls tests/Story/golden | wc -l` が row と同数かを見る）。row を消したら、その golden も消す。golden は ToDo の並びを映さないので、並びを確かめるのは row の本体だけである。
11. **Story Docs**: `composer story:docs`（画面も撮り直す）。変えた画面は、手順 10 の 4xx の確かめと `mock/approved/` との見比べも流し直す。変える画面だけを `mock/approved/` に置いたときは、上の `comm -23` で確かめる。

### 変更の影響が大きいもの

- **ストーリーを足す**: 手順 2 以降をそのフローの分だけ、もう一度行う。todo の「リストの名前を直したい」「要らなくなったリストを消したい」の 2 本がこの例である。
- **使う人が変わる**（1 人から複数人へ）: ほぼ全部の成果物に響く。`kata.md` の「横断する Kata」から決め直す。手順 1 の観点 8 を、利用者に聞き直す。
- **決まりを変える**: 手順 1 の決まりを直したら、その決まりを持つ row と、SQL（一意索引・並び）と、スキーマの 3 か所（並びは Fake の `tests/Fake/` と `bin/` にもある）を、機械的には探せない（[同期の検査](#sync)）。決まりの語句で `grep` する。状態で操作を断る条件（「延長は 1 回だけ」）は、リソース・SQL・`tests/Fake/FakeSqlQuery.php` の 3 か所にある。

<a id="sync"></a>
## 同期の検査

### 今ある検査

| コマンド | 何を検査するか | 見つけないもの |
|---|---|---|
| `asd --validate alps.json` | ALPS の形（`tag` が配列でないか、descriptor の参照など）。`✓ ALPS document is valid` | タグの綴り。`tags.html` の語彙との一致 |
| `composer test`（`ResourceStoryTest`・`PersistedStoryTest`・`HttpStoryTest`・`HtmlStoryTest`） | row の `uri`・`code`・`path`・`body` が、Fake・実 SQLite・HTTP の API・HTML の 4 つで成り立つか。golden が出力と一致するか | row が決まりを網羅しているか。HTTP の API と HTML の row は code と path しか見ない |
| `golden`（`tests/Story/golden/*.stree.txt`） | リソースの呼び出しとリンクの鎖が、承認した木と同じか（`phpunit` の一部） | 承認した木が正しいか（承認する人かエージェントが読む） |
| `composer story:docs` | `Stories.php` のメタデータ形式の誤り（`flow` が文字列か、`description` が文字列か（無くても通る）、row 名の重複）。index の `## Unfollowed Transitions (N)`（`alps.json` の遷移のうち、400 未満で終わる row がたどっていないもの）。index の「Untagged」（`flow` の無い row） | `flow` の値が `tags.html` にあるか |
| `./vendor/bin/phpcs`（`composer cs`） | コーディング規約 | 振る舞い |
| `NamingTest`（手順 7 で写す） | [命名](conventions.md#3-命名)のうち、SQL id とメソッドの対応、読みと書きの形、依存のプロパティ名、一覧のクラス名、スキーマ名。SQL のファイルがあるか | 動詞が ALPS の遷移と合っているか、`kata.md` の表の名前 |
| 手順 3 の BDR の `comm` | 状態を変える遷移が、すべて `kata.md` の「BDR の対応表」にあるか | 表の SQL id が実在するか |
| `mock-check`（手順 4・5・10） | ALPS にある項目、遷移、入力欄が、すべて画面に出ているか。横にはみ出していないか | 並びと配置の良しあし。隠した項目や、画面によって違う項目が意図どおりか（一覧を読んで決める） |
| 手順 4 の `comm` | mock の `class` がすべて ALPS の id か | |
| 手順 10 のテンプレートの `class` の検査 | テンプレートの `class` がすべて ALPS の id か、allowlist の名前か | 式で組み立てる `class` |
| 手順 3 の、どの状態にも入っていない遷移の `comm` | アプリの外から入る遷移と、状態に入れ忘れた遷移の一覧 | どちらなのか（自分で見て決める） |
| 手順 4 の `mock/api/` のキーの `comm`（画面のないアプリ） | 応答の見本のキーが、ALPS の id か決めた例外か | 一覧の配列の名前の綴り（例外として通す） |
| 手順 5・6 の `php bin/gen-fake.php`・`php bin/gen-schemas.php` と `diff -r` | 生成物が再生成で変わらないか | |

### 数を突き合わせるコマンド（手で流す）

```bash
cd examples/apps/todo
grep -c '^- As .*, I want .* so that .*\.$' stories.md                    # ストーリー数
grep -c '<dt id="flow-' tags.html                                       # tags.html のフロー数
jq -r '.alps.descriptor[]|select(.tag)|.tag' alps.json | tr ' ' '\n' | grep '^flow-' | sort -u | wc -l   # alps.json が使うフロー数
grep -o "'flow' => 'flow-[a-z-]*'" tests/Story/Stories.php | sort -u | wc -l                             # row が使うフロー数
```

todo では 4 つとも 9 になる。ずれたら、どれかが欠けている。数は種類の数で、綴りの一致は見ない（綴りは手順 3 の `comm`）。4 行目は `flow` を文字列で書いた row だけを数える。todo は文字列だけ。`flow` を配列で書いたら grep を直す。

### まだ無い検査

次は、検査するコードが無い。自分で確かめる。`tests/Story/` と DevTools の `src/Story` を読んで確かめた。

| 無い検査 | 何が起きるか | 代わりにすること |
|---|---|---|
| 決まりと row の対応 | 決まりを守る row が無くても、すべてのテストが通る | 手順 8 で、決まり 1 つにつき row か PHPUnit のテストを 1 つ指せるようにする。会話や PR の説明に対応を書く |
| `stories.md` のストーリー数と `tags.html` のフロー数 | 片方だけ足しても検査は通る | 上の `grep` の数を比べる |
| row の `flow` が `tags.html` にあるか | 綴りの誤りの `flow` でも `story-docs` は通る（`flow` が文字列かだけを見る） | 上の `grep` で row が使うフロー数と、`tags.html` のフロー数を比べる |
| 遷移の `tag` が `tags.html` の語彙にあるか | `asd --validate` は見つけない。W005 は MCP の `validate_alps` に語彙を渡したときだけ出る | 手順 3 の `comm` で語彙の差を取る |
| 決まりの語句が、スキーマ・SQL・テンプレートに入っているか | 「50 文字まで」をスキーマだけ変えて SQL を変え忘れても、row が無ければ通る | 決まりの語句と数字で `grep` する |
| HTML の row が、画面の見た目を検査する | row は status code と path だけを見る。B10（警告）のように、本文の誤りは通る | `set_error_handler`、スクリーンショットとログを読む |
| 利用者の承認が取れたこと | | 会話に承認が残っていること |

<a id="not-covered"></a>
## 作らないもの・確かめていないこと

- **完成した例は 1 つだけ。** todo アプリの 1 例で組み立てた手順である。別の題材で、手順 1〜10 と、決まりの変更 1 回を 3 度試し、見つかった欠けをこの文書に足した（入力の誤りの画面、専用のパスのテンプレート、HTML の時計、入口、承認したスクリーンショットからのずれ、など）。その試行のアプリはリポジトリに無い。todo は、入口（`/`）をこの文書の既定に合わせていない。認証のあるアプリ、外部サービスと連携するアプリ、複数の人が同じデータを触るアプリでは、確かめていない。
- **画面のないアプリは 1 つだけ。** 「画面のないアプリ」の段は、画面のない API のアプリを 1 つ、手順 1〜10 まで作って確かめた（`composer tests` が通り、Story Docs の Unfollowed Transitions が 0）。`mock/api/` の見本と、できた応答の見比べは、まだ手順が無い。
- **DB は SQLite だけ。** MySQL では動かしていない。SQL の式（`ORDER BY completed_at IS NOT NULL, due_date IS NULL`）は SQLite で確かめた。
- **非機能の範囲は「横断する Kata」の表まで。** ログイン・権限、CSRF、キャッシュ、失敗の見せ方、入口、時刻について、使うか使わないかを決めている。性能、監視、デプロイ、バックアップ、アクセシビリティは扱っていない。
- **「聞く」ものは使う人とデータの持ち主だけ。** お金・法律・個人情報は、答えが「ある」ならこの文書の範囲を超える。
- **手順 1 の校正の効き目は、まだ実測していない。** 観点 1〜8 は、todo を校正なしで作ったときに穴が見つかった場所から作った。観点 9 は、別の題材（会議室の予約）で校正を試したときに足りなかったものを足した。完成した todo に観点 9 を当てると、終わった日時が UTC のまま画面に出ている欠けが見つかった（チュートリアルの[付録の B11](../../examples/apps/todo/tutorial/appendix-back-edges.md#b11-終わった日時の時間帯)）。その試行では、手順 1 のあとに利用者へ聞き直すものは出なかった。手順 5 以降の戻りは、どれも利用者に聞かずに直せるものだった。1 例なので、効き目の実測とは言えない。
- **利用者への報告の文面は、実際の利用者で試していない。**
- **row は code と path を見る。** HTML の row は body を見ない。画面の中身（文言、レイアウト）を検査する row は無い。
- **検査で落ちる入力は row にできない。** スキーマ違反は例外になる。PHPUnit の通常のテストで確かめる。
- **`alps-to-mock` スキルが使えない環境**は、完成版の `mock/` をコピーする。

<a id="glossary"></a>
## 用語集

用語は、[チュートリアル](../../examples/apps/todo/tutorial/README.md#読み進め方)と同じ意味で使う。

| 用語 | 意味 |
|---|---|
| ストーリー | 利用者が何を何のために望むかを書いた散文 1 本。`stories.md` の `As a user, I want … so that ….` の行（ほかの言語は[始める前に](#before)） |
| 決まり | ストーリーごとの、利用者に見えるルール。平易な言葉で書く。技術の語を入れない |
| 作らないもの | 作らないと決めたことの一覧。利用者が承認する |
| 立案の概要 | `stories.md` の段。誰が何のために使うか、決まり、作らないものを、利用者の言葉で書く |
| 運用の詳細 | row の段。具体的なデータで、たどる画面と着いた画面を書く。決まりを 1 件ずつ確かめる |
| フロー | ストーリー 1 本に対応する、遷移のまとまり。`tags.html` の `flow-*`。目的と根拠を持つ |
| 目的（goal）・根拠（evidence） | フローが終わった状態と、それを観察できる事実 |
| ALPS | アプリの状態（画面）と遷移（操作）を記述する形式。`alps.json` |
| 状態・遷移 | 画面と、画面から画面への操作。遷移の id は `go〜`（読む）と `do〜`（書き換え） |
| kata | BEAR.Sunday の実装の型。[`index.md`](../../index.md) にある |
| 着手前チェック（Before） | kata が、書き始める前に示す前提の規則と、答えさせる問い（`- [ ]` の行） |
| BDR | Ray.MediaQuery の、読み取りと書き込みを分けるパターン |
| Fake | 何度作っても同じ代表データ、または DB の代わりに動く実装 |
| スキーマ | JSON Schema。普通名詞では「スキーマ」と書く |
| row | `Stories.php` の 1 エントリ。ストーリーの 1 件を実行する 1 つのテストケース |
| `#link=` の鎖 | row の `uri` で、入口の GET のあとに続くリンクの辿り方 |
| followable / apiOnly | `Stories.php` の 2 つの DataProvider。followable はページが出すリンクだけをたどる row で、HTML でも流す。apiOnly は API だけの row |
| golden | row ごとに承認した、story のログの木（`tests/Story/golden/*.stree.txt`）。`story-accept` で承認する |
| red → green → accept | 失敗を確かめ、実装して通し、golden を承認する順 |
| 戻り（back-edge） | 先の手順で、前の手順の成果物の欠けが見つかること |
| Untagged | `flow` の無い row。`story-docs` の index に出る |
| Unfollowed Transitions | `alps.json` の遷移のうち、400 未満で終わる row がたどっていないもの |
| PRG | POST のあとに 303 で GET へ移す形 |
| 横断する Kata | ログイン・権限、CSRF、キャッシュ、失敗の見せ方、入口、時刻を、使うか決めた表（`kata.md`） |
