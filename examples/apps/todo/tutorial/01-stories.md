# 01. ストーリー: 受け取って校正する

利用者から受け取ったストーリーを、足りない決まりを補いながら `stories.md` に書き、利用者に承認してもらう。

手順書では[手順 1 受け取って校正する](../../../../docs/ja/story-driven.md#step-1)にあたる。

## この章で作るもの

| ファイル | 内容 |
|---|---|
| [`stories.md`](../stories.md) | アプリの一行説明、アクター、散文のユーザーストーリー 9 本、ストーリーごとの決まり、作らないもの |

`stories.md` は、本文の冒頭 5 行、9 本、決まり、作らないものを書き写せば作れる。

## 1. アクターを決める

最初に、誰のためのアプリかを決める。ToDo アプリのアクターは「利用者」の 1 人だけで、ログインはない。

[`stories.md`](../stories.md) の冒頭に、アプリの一行説明とアクターを書く。

```markdown
# ToDo (`todo`)

Split what you have to do into lists, give each todo a due date and a priority, and mark it done when it is finished.

- Actor: the user. One person uses it, and there is no login.
```

この 5 行が、この章で書く冒頭である。実ファイルにはこの下の 6 行目に `- ALPS: [alps.json](alps.json) / Kata: [kata.md](kata.md)` がある。この行は、[3 章](03-alps.md)で `alps.json` と `kata.md` を作ってから足す。

アクターの行は、使う人の数とログインの有無を言う。「使うのは 1 人で、ログインはない」は、後から変えると作り直しが大きい。4 節で、これだけは利用者に聞く。

アクターは後の章で `actor-user` というタグになる（[2 章](02-flows.md)）。管理者や閲覧者のような別の役割が要るアプリでは、ここで列挙する。

## 2. ストーリーを 1 本ずつ書く

形は「As a user, I want …, so that ….」（アクターは user のところに入る）である。

```markdown
- As a user, I want to split my todos into lists, so that work and personal todos do not get mixed.
- As a user, I want to write down a todo with a due date and a priority, so that I start it on time.
- As a user, I want to see the todos that are not done first, so that I can pick what to do next right away.
- As a user, I want to change a todo later, so that I can follow a change of plan.
- As a user, I want to mark a todo as done, so that I can see how far I have come.
- As a user, I want to unmark a todo I marked by mistake, so that my progress stays correct.
- As a user, I want to clear out todos I no longer need and todos that are done, so that the list stays short.
- As a user, I want to rename a list, so that it fits how I split things now.
- As a user, I want to delete a list I no longer need, so that the list of lists stays short.
```

全文は [`stories.md`](../stories.md) にある。ストーリーの下の「決まり」は 4 節で足す。

3 つの部分にはそれぞれ役目がある。

| 部分 | 例 | 役目 |
|---|---|---|
| アクター | As a user | 誰の操作かを決める |
| したいこと | I want to split my todos into lists | 後でフローの名前と目的になる |
| 理由 | so that work and personal todos do not get mixed | 後で根拠を選ぶ手がかりになる |

理由を省かない。「リストを作りたい」だけでは、リストが何を満たせばよいかが決まらない。「so that work and personal todos do not get mixed」と書くと、混ざっていないことが確かめる対象になる。

## 3. 書くことと書かないこと: 何と、どう

ストーリーと決まりは、利用者に見えること（何）だけを言う。どうするか（どう）は、kata と慣習が決め、[`kata.md`](../kata.md) に残す。

| | 書く場所 | 例 |
|---|---|---|
| 何（利用者に見えること） | `stories.md` の決まり | Two lists cannot have the same name |
| どう（実現の仕方） | `kata.md`、[3 章](03-alps.md) | 409 で断る。一意索引 `uq_lists_name` で守る |

`stories.md` には、URL、HTTP メソッド、ステータスコード、画面の部品、列の名前、データベースの表、JSON を書かない。利用者に聞いても答えられない言葉だからである。

リスト名の一意は、この分け方の例である。

- 何: 「Two lists cannot have the same name」は、利用者が体験することである。[`stories.md`](../stories.md) の決まりに書く。
- どう: 409 で断ること、`lists.name` の一意索引 `uq_lists_name` で守ることは、[3 章](03-alps.md)の kata 選定（着手前チェック）で決め、[`kata.md`](../kata.md) に書く。重複を断る row は [8 章](08-stories.md)にある。

リスト名の一意のように、kata の着手前チェックで初めて見つかる決まりは、決まりとして `stories.md` に戻す（[付録の B1](appendix-back-edges.md#b1-リスト名の一意)）。

## 4. 受け取って校正する

ストーリーを受け取ったら、そのまま次へ進まない。足りない決まりを探し、補い、利用者に見せる。承認された `stories.md` が、この章の完了条件である。

### 利用者に聞くこと、聞かないこと

利用者は技術の人ではないとする。HTTP のコード、URL、表、JSON、フレームワーク、kata の名前は聞かない。聞くのは、利用者にしか決められず、あとで変えると高くつくことだけである。

- 聞く: 誰が何人で使うか、ログインが要るか、データを共有・公開するか、お金、法律、個人情報
- 聞かない: それ以外の、あとから直せること。先に妥当な既定を作り、平易な言葉で報告する。「〜にしました。変えたいときは言ってください。」

既定は、`stories.md` の「決まり」と「作らないもの」に書く。

### 9 つの観点

ストーリーを次の 9 つの観点で見る。右の 2 列は、このアプリを校正なしで作ったとき、どこで欠けが見つかったか（遅く見つかった場所）である。

| 観点 | 平易な問い | ToDo アプリでの例 | 遅く見つかった場所 | 聞くか |
|---|---|---|---|---|
| 1. 範囲 | 作る・見る・直す・消すは、それぞれできるか | リストの名前の変更と削除は、遷移も row もあったが、ストーリーが無かった。名前を直す話と消す話を、別のストーリーとして足した | [8 章 5 節](08-stories.md#5-フローに属さない-row)。フローの外の row として | 先に作って報告 |
| 2. 値の決まり | 必須か、長さは、同じものは作れるか、空にして消せるか | リスト名の一意（B1）、期日とメモを空にして外す（B4）、50 文字まで | B1 は 3 章の kata 選定、B4 は 8 章 | 先に作って報告 |
| 3. 繰り返しの操作 | 同じことを 2 回したらどうなるか | 終わった ToDo にもう一度印を付けても、終わった日時は変わらない | [3 章 7.4](03-alps.md#74-kata-と-alps-が食い違うとき)。kata は 409、ALPS は 200 と言った | 先に作って報告 |
| 4. 消したとき | 一緒に消えるものは。元に戻せるか | リストを消すと中の ToDo も消える。消したものは戻せない | [9 章](09-sql.md)の SQL | 先に作って報告 |
| 5. 並び順と件数 | どの順に、1 ページに何件出すか | 終わっていないものが先、次に期日の近い順、期日なしは後。1 ページ 20 件。同じ期日の中の順は決めていない | [3 章](03-alps.md)の kata 選定（`kata.md` の「一覧の並び」） | 先に作って報告 |
| 6. 最初に開く画面 | 開いて最初に見るのは何か | 入口のページは作らない。最初はリストの一覧 | [4 章](04-wireframe.md)のワイヤーフレーム、`kata.md` の「入口」 | 先に作って報告 |
| 7. 失敗したときの見せ方 | 見つからないとき、断られたとき、何を見せるか | 見つからないときと名前が使われているときは、理由と、リストの一覧へ戻るリンクを見せる | [10 章 5 節](10-pages.md#5-4xx-は-partialmessagephp-で描く)、`kata.md` の「失敗の見せ方」 | 先に作って報告 |
| 8. 使う人とデータの持ち主 | 誰が何人で使うか。データは誰のものか、共有するか | 使うのは 1 人で、ログインはない。共有しない | 冒頭で決めた。あとで変えると全部を作り直す | 聞く |
| 9. 時間と日付 | 日時は誰の時計で出すか。過ぎた日を入れられるか。「今日」はいつを指すか | 期日は日付だけで、過ぎた日も入れられる。終わった日時は日本の時刻で、分まで出す | 完成後に観点 9 を当てて見つけた。終わった日時が UTC（`…T09:00:00Z`）のまま画面に出ていた（[付録の B11](appendix-back-edges.md#b11-終わった日時の時間帯)） | 先に作って報告 |

聞くのは 8 だけである。ほかの観点は、既定を決めて作り、利用者に見えることは `stories.md` の決まりか作らないものに書いて報告する。

4 の「元に戻せない」のように、既定が作る量を減らす方向のものは、既定を「戻せない」とし、「作らないもの」に書いて報告で伝える。聞かない。

### stories.md に書く

校正した結果は、ストーリーの下の「決まり」と、末尾の「作らないもの」に書く。

````markdown
- As a user, I want to split my todos into lists, so that work and personal todos do not get mixed.
  - Rule: Two lists cannot have the same name.
  - Rule: A list name is at most 50 characters.
- As a user, I want to rename a list, so that it fits how I split things now.
  - Rule: A list cannot be renamed to the name of another list. It can keep its current name.
- As a user, I want to delete a list I no longer need, so that the list of lists stays short.
  - Rule: Deleting a list deletes the todos in it too.
  - Rule: A deleted list cannot be restored.
````

ここに載せたのは最初の 1 本と最後の 2 本、決まり 5 件だけである。手元で再現するときは、完成版の [`stories.md`](../stories.md) から残りの 6 本とその決まりも写す。章末で数えるのは 9 本すべての決まり 20 件である。

````markdown
## Out of scope

- Login, and keeping todos apart per user (one person uses it).
- Sharing lists or todos with other people.
- Reordering by hand (the order is decided by completion and due date).
- Repeating todos.
- Reminders when a due date comes near.
- Searching todos.
- Restoring what was deleted.
````

決まりは平易な言葉で、1 行に 1 つ書く。「作らないもの」は、利用者が期待しそうで、このアプリでは作らないことを書く。作らないと決めたことを書くと、あとで「なぜ無いのか」を説明できる。

### 利用者への報告

承認をもらうとき、利用者に見せる報告の例である。技術の言葉は出さない。

```text
9 本のストーリーを受け取り、足りない決まりを補いました。次のようにしました。変えたいときは言ってください。

- 同じ名前のリストは 2 つ作れません。
- リストの名前と ToDo の題名は 50 文字までです。題名は必ず書きます。
- 1 ページに 20 件まで出します。同じ期日の ToDo の並びは決めていません。
- 期日には過ぎた日も入れられます。終わった日時は日本の時刻で出します。
- 消した ToDo とリストは、元に戻せません。リストを消すと、中の ToDo も消えます。
- 最初に開くのは、リストの一覧です。
- 見つからないときと、名前が使われているときは、そのことと、リストの一覧へ戻るリンクを出します。
- ログイン、共有、検索、繰り返し、期日の知らせは作りません。

1 つだけ教えてください。このアプリを使うのは 1 人で、ほかの人とリストを共有しない、でよいですか。ログインが要る、または人と共有するなら、作り方が大きく変わります。
```

### 完了条件

利用者が `stories.md` を承認することが、1 章の完了条件である。承認を待たずに [2 章](02-flows.md)へ進まない。

先の章で、ストーリーの欠けが見つかることがある。見つかったら、利用者に見えることなら 1 章に戻り、既定を実装してから提案する。戻りの一覧は [付録](appendix-back-edges.md)にある。

## 5. 後の手順がストーリーから取るもの

ストーリーは 2 段で書く。この章の `stories.md` は立案の概要、[8 章](08-stories.md)の row は運用の詳細である。

| 段 | ファイル | 書くこと | 例 |
|---|---|---|---|
| 立案の概要 | `stories.md` | 誰が何のために使うか、決まり、作らないもの | Two lists cannot have the same name |
| 運用の詳細 | `tests/Story/Stories.php` の row | 具体的なデータ、たどる画面、着いた画面で見えるもの | Creating a list with the existing name "Work" is refused with 409（`User cannot create two lists with the same name`） |

決まりが 2 つの段をつなぐ。row は、決まりを具体的なデータで 1 件ずつ確かめる。概要の段で決まりが足りないと、3 章で ALPS の遷移を選ぶときも、8 章で row を書くときも、推測で埋めることになる。校正をこの章でするのはそのためである。

ストーリーの 1 文を実行できる形にしたものを、row と呼ぶ。[8 章](08-stories.md)で書く。ストーリーは散文の 9 本、row は実行する 1 件を指す。データベースの行は「レコード」と書く。

| 後の手順 | ストーリーから取るもの |
|---|---|
| [2 章 フロー](02-flows.md) | 1 本のストーリーが 1 つのフローになる。したいことが目的、理由が根拠の手がかりになる |
| [3 章 ALPS](03-alps.md) | フローの道筋にある遷移とリソース。決まりのうち、どうするかは kata.md に残る |
| [4 章 ワイヤーフレーム](04-wireframe.md) | 利用者が見る画面の並び |
| [8 章 row](08-stories.md) | 1 本につき 1 つ以上の row。ストーリーの文が row の `description` の元になる |

ストーリーの数が、フローの数とそのまま対応する。このアプリは 9 本から 9 つのフローを作る。

## 確かめる

ストーリーの数を数える。

```bash
cd examples/apps/todo
grep -c '^- As a user' stories.md
```

```
9
```

ストーリーごとの決まりの数を数える。

```bash
grep -c '^  - Rule:' stories.md
```

```
20
```

各ストーリーが「アクター、したいこと、理由」の 3 つを持つかを、目で確かめる。理由のないストーリーがあれば足す。決まりに、HTTP のコードや表の名前が混ざっていないかも見る。

## つまずきやすい所

- **機能の一覧になる。** 「リストの CRUD」「ToDo の CRUD」と書くと、誰が何のために使うかが消える。名詞ではなく、利用者の動詞で書く。
- **1 本に 2 つのしたいことが入る。** 「印を付け、間違えたら外したい」「名前を直し、要らなくなったら消したい」のように動詞が 2 つ入り、確かめる決まりも違うなら、理由が同じでも 2 本に分ける。そうしないと、フローが 1 つに決まらない。このアプリでは、印を付ける話（5 本目）と外す話（6 本目）、リストの名前を直す話（8 本目）と消す話（9 本目）を、それぞれ別のストーリーにした。
- **画面から書き始める。** 「一覧画面にボタンを置く」はストーリーではない。画面は [4 章](04-wireframe.md)で ALPS から導く。
- **技術の質問で利用者を止める。** 「409 にしますか」「一意索引を張りますか」は、利用者に答えられない。既定を作って報告する。
- **既定を黙って決める。** 利用者に見えることは、決まりか作らないものに書く。書かないと、あとで変えたいときに、何を決めたかが分からない。

## 次の章へ

承認された [`stories.md`](../stories.md) の 9 本を渡す。次の章でストーリーを、目的と根拠を持つフローに変える。

[2 章 フロー](02-flows.md)へ進む。
