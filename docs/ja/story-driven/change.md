<a id="change"></a>
# ストーリーを変えるとき

[手順書](../story-driven.md)で作ったアプリの、ストーリーや決まりを変えるときに読む。

利用者がストーリーや決まりを変えたら、変更の種類に応じて、影響を受ける一番前の成果物から順に直す。直したら、そこから下流の生成物を作り直す。`stories.md` を直したら、利用者の承認まで止まる（原則 4）。

手書きの成果物（`alps.json`、`tags.html`、`stories.md`、`kata.md`）は、変える行だけを手で書き換える。`jq` や `json_encode` で読み直して書き出さない。書式（字下げ、キーの並び、1 行に書いた配列）が変わり、承認する差分が読めなくなる。直す前に `var/tmp/` へ写しを取り、直したら `diff` で、変えた行だけが変わったことを確かめる。

## 成果物が生成か手書きか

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

## 変更の種類 × 影響する成果物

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

画面のないアプリでの確かめ方は [`no-screen.md`](no-screen.md#change) にある。

## 直す順

1. **`stories.md`**: 利用者に見せて承認を得る（原則 4）。変えた行を先に見せる。操作を足すときは、誰が、どの状態のときにその操作をできるかの既定を決まりに書いて、一緒に承認を取る。新しい決まりが古い決まりと食い違うときは、古い決まりを書き換える（足さない）。先に、古い語句を `stories.md`・`kata.md`・`tags.html` で `grep` する。決まりの数（手順 1 の `grep -c`）は、既存の行を直しただけでは変わらない。
2. **`tags.html`**: フローの目的と根拠を直す。ストーリーの数とフローの数を合わせる。
3. **`alps.json`**: 状態・遷移・descriptor・タグを直す。`asd --validate alps.json`。
4. **`mock/`**: 変わった画面の HTML を直し、手順 4 の `mock-check` と `comm` を流す。画面のないアプリでは、変わった状態の `mock/api/` の見本を直し、[手順 4 の `mock/api/` の確かめ](no-screen.md#step-4)を流す。
5. **`kata.md`**: 決めたことと、BDR の対応表を直す。
6. **Fake**: `bin/gen-fake.php` を直し、`composer fake`。並び順は `tests/Fake/FakeSqlQuery.php`（手書き）にも同じ並びがあるので、両方を直す。
7. **スキーマ**: `bin/gen-schemas.php` と手書きのスキーマを直し、`composer schema`。項目が 1 件の応答だけにあるときは、共通の項目の定義を一覧と 1 件で共有し、1 件のスキーマにだけ足す。
8. **row**: `Stories.php` を直す。`phpunit`（red を確かめる）。並び順の変更は、同順位を作る row を足す。古い並びの鍵で同順位になり、新しい鍵で違いが出る ToDo を作って一覧を取り、その位置を確かめる。`ResourceStoryTest`（Fake）と `PersistedStoryTest`（実 SQLite）の両方で red になること。ID は、Fake は先頭に並ぶ値、実 DB は乱数なので、新しい ToDo が古い並びで最後になる例（優先度の低いもの）を選ぶか、2 回流す。古い SQL に戻して red を確かめてから受け入れる。
9. **リソース・SQL・テンプレート**: 実装して green にする。`composer test`。列を足すときは新しいマイグレーションを足し、既存のマイグレーションは書き換えない。項目を足すと、一覧の `body` を配列で比べている row も落ちる。落ちた row の期待値に項目を足す。SQLite の真偽値は int で届く。Fake と実 SQL で型が合うよう、受ける側で bool に直す。
10. **golden**: `var/tmp/story-received` を消してから `phpunit` を流し、作られた木を**読んで**から `composer story:accept`（引数なしは、前の試行で残った木も全部承認する。`composer story:accept -- <slug>` で絞るか、`ls tests/Story/golden | wc -l` が row と同数かを見る）。row を消したら、その golden も消す。golden は ToDo の並びを映さないので、並びを確かめるのは row の本体だけである。
11. **Story Docs**: `composer story:docs`（画面も撮り直す）。変えた画面は、手順 10 の 4xx の確かめと `mock/approved/` との見比べも流し直す。変える画面だけを `mock/approved/` に置いたときは、上の `comm -23` で確かめる。

## 変更の影響が大きいもの

- **ストーリーを足す**: 手順 2 以降をそのフローの分だけ、もう一度行う。todo の「リストの名前を直したい」「要らなくなったリストを消したい」の 2 本がこの例である。
- **使う人が変わる**（1 人から複数人へ）: ほぼ全部の成果物に響く。`kata.md` の「横断する Kata」から決め直す。手順 1 の観点 8 を、利用者に聞き直す。
- **決まりを変える**: 手順 1 の決まりを直したら、その決まりを持つ row と、SQL（一意索引・並び）と、スキーマの 3 か所（並びは Fake の `tests/Fake/` と `bin/` にもある）を、機械的には探せない（[同期の検査](../story-driven.md#sync)）。決まりの語句で `grep` する。状態で操作を断る条件（「延長は 1 回だけ」）は、リソース・SQL・`tests/Fake/FakeSqlQuery.php` の 3 か所にある。
