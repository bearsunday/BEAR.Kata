# 画面のないアプリ

[手順書](../story-driven.md)の手順のうち、画面のないアプリで違うところだけを集めたもの。手順 4 の前に読み、ここに無いことは手順書のとおりにする。

<a id="step-4"></a>
## 手順 4 ワイヤーフレームの代わり

**画面のないアプリ**（ストーリーに画面が無く、使うのがほかのシステムや AI アシスタントだけのアプリ）では、[手順 4](../story-driven.md#step-4) のやること 1〜5 の代わりに、応答の形を `mock/api/` に作る。

- 状態ごとに、HAL+JSON の見本を `mock/api/<状態の id を小文字にした名前>.json` に置く（todo の [`mock/api/`](../../../examples/apps/todo/mock/api/) と同じ形）。`html/`・`css/`・`i18n/`・`mock-switch` は作らない。
- JSON ではない応答（表計算で開く CSV など）は、同じ名前で拡張子を変えたファイルにする。失敗の応答の body は `mock/api/error-<失敗の名前>.json` に置く。一覧が空のときや、探して 0 件のときなど、形や値の変わる場面も 1 ファイルずつ置く。
- キーは ALPS の id にする。ALPS に無い名前で書いてよいのは、HAL の語（`_links`・`_embedded`・`href`・`templated`）、IANA のリンクの名前（`self`・`next`・`prev`）、失敗の body の `message`、一覧の配列の名前（todo の `lists`）だけである。
- `mock/README.md` には、画面が無いので `api/` がワイヤーフレームの代わりであることを書く。
- 利用者には、状態ごとの表（状態の名前、ファイルのパス）と JSON を見せ、キーごとに意味を 1 行添える。意味は `alps.json` の `title` と `doc` から書く。JSON が分からない利用者には、JSON の代わりに、状態ごとに項目の `title` を並べた表を見せる。

**完了条件**:

画面のないアプリでは、`mock/api/` のキーが、ALPS の id と上の例外だけであることを確かめる。値が配列のキー（一覧の配列の名前）は除き、ほかは出てくるところごとに見る。

```bash
jq empty mock/api/*.json || echo 'mock/api に JSON として読めないファイルがある'
keys() { jq -r '..|objects|to_entries[]|select(.value|type!="array")|.key' mock/api/*.json | sort -u; }
comm -23 <(keys) <(sort -u <(jq -r '..|objects|.id? // empty' alps.json) \
  <(printf '%s\n' _links _embedded href templated self next prev message)) | wc -l   # 0
```

<a id="step-5"></a>
## 手順 5 見本のデータ

**画面のないアプリ**では、[手順 5](../story-driven.md#step-5) のやること 5〜8 の代わりに次のようにする。

- `mock/api/` の見本の値を、`var/fake/<schema 名>.json` の値にそろえる（手順 5 のやること 5 と同じ）。
- スクリーンショットは撮らない。`mock/preview/` と `mock/approved/` も作らない。
- 利用者には、見本の JSON（手順 5 のやること 7 と同じ表とキーの意味）と、JSON ではない応答のファイル（CSV など）を見せる。JSON が分からない利用者には、見本の値を、状態ごとに項目の `title` を見出しにした表で見せる。
- 承認したあとに見本を変えたら、変えたファイルを最終報告の最初に書く（承認したスクリーンショットから画面を変えたときと同じ）。

<a id="step-10"></a>
## 手順 10 ページを作らない

**画面のないアプリ**では、ページ、テンプレート、`HtmlModule`、`tests/Http/html-index.php`、`HtmlStoryTest` を作らない。README（[手順 10](../story-driven.md#step-10) のやること 12）は作る。`story:docs` は `story-docs --alps=.` だけにする（HTML のログが無いと `story-screens` は失敗する）。row は、入口から応答が返すリンクだけをたどるものを `followable()` に、使う側のシステムが自分で組み立てる要求（知らない番号、形の違う値）を `apiOnly()` に置く。入口の `/` は 303 で移さず、入口の状態（できることへのリンクの一覧）を返す。完了条件のうち、4xx の画面の `probe`、テンプレートの `class` の検査、`mock/approved/` との見比べは流さない。`mock/api/` の見本と、できた応答を比べる手順は、まだ無い（[確かめていないこと](../story-driven.md#not-covered)）。

<a id="change"></a>
## ストーリーを変えるとき

画面のないアプリには `mock/html/` も `mock/approved/` も無い。`mock-check` の代わりに、[手順 4 の `mock/api/` の確かめ](#step-4)を流す。スクリーンショットの代わりに、直した `mock/api/` の見本を最終報告で見せ、利用者の承認を取る。
