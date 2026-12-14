# `app-readme`

**アプリの README を書く** · [← 索引に戻る](../index.md)

- **Category:** Semantic / generated artifacts
- **Status:** `support`
- **Aliases:** README, README.md, 入口, 動かし方, getting started, app overview, story-driven
- **Use when:** ストーリーから作ったアプリを、初めて見る人に渡す。

## 着手前チェック（Before）

- [ ] 読む人を 2 人に決めたか — ストーリーを書いた利用者（コードを読まない）と、clone して動かす開発者・エージェント。
- [ ] README は案内だけで、中身はほかのファイルにあると決めたか — できることは `stories.md`、語彙と遷移は `alps.json`、動かし方は `composer.json` のスクリプトが持つ。

## 例

### 節と、そこに書くもの

| 節 | 書くこと | 元にするもの |
|---|---|---|
| 1 行目 | アプリが何をするかを 1〜2 文で。ストーリーを書いた人の言葉で書く | `stories.md` |
| 動かす | 要るもの（PHP の版）と、`composer install` からブラウザで開く URL まで。コマンドには、流して出た出力を添える | `composer.json` の `require.php` と `scripts` |
| テスト | `composer test` と、通ったときの出力 | `composer.json` の `scripts` |
| 設計 | ストーリー、ALPS と状態遷移図、Story Docs、遷移と Kata の対応、作り方へのリンク | 各ファイル。生成物は公開 URL か、生成するコマンド |

### 1 行目と「動かす」

````markdown
# ToDo

リストに分けてやることを書き、期日と優先度を付け、終わったら完了にするアプリ。9 本のユーザーストーリー（[stories.md](stories.md)）から作った。

## 動かす

PHP 8.5 以上と Composer が要る。

```bash
composer install
composer sqlite:up
composer serve
```
````

## Source

- [`examples/apps/todo/README.md`](../examples/apps/todo/README.md)
- [`examples/apps/todo/composer.json`](../examples/apps/todo/composer.json)

## Tests

- なし（README を検査するテストは無い。clone した直後の状態から「動かす」と「テスト」のコマンドを上から流し、書いた出力になることを手で確かめる）

## Key points

README はアプリの入口で、ストーリー・ALPS・コマンドの中身は持たない。中身を写すと、ストーリーや ALPS を変えたときに README だけが古くなる。README が持つのは、何のアプリかの 1〜2 文、動かすまでのコマンド、そして中身のある場所へのリンクである。コマンドは `composer.json` のスクリプト名で書くので、手順が変わってもスクリプトを直せば README は変わらない。

## Do not

- ストーリーの一覧、API の一覧、ディレクトリの構成を README に写さない — リンクにする。
- `composer.json` に無いコマンドを README に書かない — 手順が増えたら、スクリプトに足してその名前を書く。
- 流していないコマンドと出力を書かない。
- 1 行目に技術の名前（フレームワーク、HAL、SQLite）を書かない。利用者がストーリーに書いた言葉で、何ができるかを書く。

## マスター確認（After）

- [ ] ストーリーを書いた利用者が 1 行目を読んで、自分の頼んだアプリだと分かる。
- [ ] clone した直後から「動かす」のコマンドを上から流すと、書いた出力になり、書いた URL が開く。
- [ ] 要るものの版が、`composer.json` の `require.php` と合っている。
- [ ] リンクがすべて開く。生成物へのリンクは、公開 URL が開くか、書いたコマンドで生成される。

## See also

- [`alps-profile-ssot`](./alps-profile-ssot.md) — 語彙と遷移を持つ ALPS profile
- [`apidoc-llms-generated`](./apidoc-llms-generated.md) — API の資料は手で書かず生成する
- [ストーリーから BEAR.Sunday アプリを作る（手順 10）](../docs/ja/story-driven.md#step-10)
