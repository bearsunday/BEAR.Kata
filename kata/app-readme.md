# `app-readme`

**アプリの README を書く** · [← 索引に戻る](../index.md)

- **Category:** Semantic / generated artifacts
- **Status:** `support`
- **Aliases:** README, README.md, 入口, 動かし方, getting started, app overview, Description, Setup, Usage, scripts-descriptions
- **Use when:** アプリを、初めて見る人に渡す。

## 着手前チェック（Before）

- [ ] 規則は [README Spec](../docs/readme-spec.md) だと確かめたか — 節は `Description` / `Setup` / `Usage` / `Documentation` / `Links` の 5 つで、この順に並べる。見出しも本文も英語で書く。
- [ ] 中身の在りかを確かめたか — できることは `stories.md`、フローの目的と根拠は `tags.html`、語彙と遷移は `alps.json`、遷移ごとの Kata は `kata.md`、各コマンドの説明は `composer.json` の `scripts-descriptions` にある。README はそこへリンクする。

## 例

### README

````markdown
# ToDo

## Description

Keep to-dos in separate lists, give each a due date and a priority, and mark them done when finished.

## Setup

Requires PHP 8.5 or later and Composer.

```bash
cd examples/apps/todo
composer install
composer sqlite:up
```

## Usage

```bash
composer serve
```

Open http://127.0.0.1:8080/lists in a browser.
````

[`examples/apps/todo/README.md`](../examples/apps/todo/README.md)

### `Documentation` は 4 つのファイルを読む順に指して始める

アプリの直下にある 4 つのファイルを、読む順に `stories.md` → `tags.html` → `alps.json` → `kata.md` と並べる。決まりを読み、フローの目的と根拠を読み、それを形にした状態と遷移を読み、最後に遷移ごとの Kata を読む。生成した資料やガイドはその後に置く。

```markdown
## Documentation

- [User stories](stories.md) — what the app does (Japanese)
- [Flows](tags.html) — the goal and the evidence of each story
- [ALPS profile](alps.json) and its [state diagram](https://bearsunday.github.io/BEAR.Kata/apps/todo/alps.html) — vocabulary and transitions
- [Kata map](kata.md) — the Kata used for each transition (Japanese)
- [Story Docs](https://bearsunday.github.io/BEAR.Kata/apps/todo/stories/) — every story run against the app, with screenshots (generated)
```

### コマンドの説明は `scripts-descriptions` に置く

```json
"scripts-descriptions": {
    "sqlite:up": "Recreate the development database var/db/todo.sqlite3 with sample data",
    "tests": "Check the coding standard and run the tests",
    "serve": "Start the built-in server at http://127.0.0.1:8080"
}
```

[`examples/apps/todo/composer.json`](../examples/apps/todo/composer.json)

`composer run-script --list` がこの説明を出す。README には `composer run-script --list` の 1 行だけを書く。

## Source

- [`docs/readme-spec.md`](../docs/readme-spec.md)
- [`examples/apps/todo/README.md`](../examples/apps/todo/README.md)
- [`examples/apps/todo/composer.json`](../examples/apps/todo/composer.json)

## Tests

- なし（README を検査するテストは無い。マスター確認を上から確かめる）

## Key points

README は入口で、中身は持たない。コードと一緒に変わるもの（ストーリーやテストの数、コマンドの出力、作った経緯）を書くと、コードを変えるたびに README だけが古くなる。README が持つのは、何のアプリかの 1〜2 文、セットアップと実行のコマンド、そして中身のある場所へのリンクである。コマンドは `composer.json` のスクリプト名で書くので、手順が変わってもスクリプトを直せば README は変わらない。

## Do not

- 作った経緯、数、コマンドの出力、アプリに欠けていることを書かない。
- ストーリーの一覧、API の一覧、ディレクトリの構成を写さない — リンクにする。
- `composer.json` に無いコマンドを書かない — 手順が増えたら、スクリプトに足してその名前を書く。
- `Description` に技術の名前（フレームワーク、HAL、SQLite）を書かない。ストーリーを頼んだ人の言葉で、何ができるかを書く。

## マスター確認（After）

- [ ] `grep '^## ' README.md` が `Description`、`Setup`、`Usage`、`Documentation`、`Links` の順に出る。
- [ ] `Documentation` の最初の 4 行が `stories.md`、`tags.html`、`alps.json`、`kata.md` を、この順に指す。
- [ ] clone した直後から `Setup` と `Usage` のコマンドを上から流すと動き、書いた URL が開く。
- [ ] README が流すスクリプト（`composer <script>`。`install` など Composer 自身のコマンドは除く）が、すべて `composer.json` の `scripts` にあり、`scripts-descriptions` に説明がある。
- [ ] 要るものの版が、`composer.json` の `require.php` と合っている。
- [ ] リンクがすべて開く。

## See also

- [README Spec](../docs/readme-spec.md) — README の規則
- [`alps-profile-ssot`](./alps-profile-ssot.md) — 語彙と遷移を持つ ALPS profile
- [`apidoc-llms-generated`](./apidoc-llms-generated.md) — API の資料は手で書かず生成する
- [ストーリーから BEAR.Sunday アプリを作る（手順 10）](../docs/ja/story-driven.md#step-10)
