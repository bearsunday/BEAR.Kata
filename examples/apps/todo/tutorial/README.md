# ストーリー駆動で BEAR.Sunday アプリを作る

散文のユーザーストーリー 7 本から、同じ ToDo アプリ（[`examples/apps/todo`](../)）を 10 章で組み立てる。

BEAR.Sunday の基本（リソース、DI、`#[Link]`）を知っている開発者向けのチュートリアルである。同じ手順を、コーディングエージェント向けに要点だけにしたものが[手順書](../../../../docs/ja/story-driven.md)である。各章の冒頭から、対応する手順に飛べる。

## 作るもの

ToDo アプリ。リストに分けて ToDo を書き、期日と優先度を付け、終わったら完了にする。

- リストの一覧と、リストの作成・名前の変更・削除
- リストごとの ToDo 一覧（未完了が先、期日の近い順）、ToDo の追加・編集・完了・完了の取り消し・削除
- 完了した ToDo のまとめ削除

同じリソースが 2 つの顔を持つ。`App` リソースは JSON（API）を返し、`Page` リソースは Qiq テンプレートで HTML を返す。データは SQLite（Ray.MediaQuery）に入る。

画面のスクリーンショットはコミットしていない。完成後に `story-screens` で自分の手元に作れる（[10 章](10-pages.md)）。

このチュートリアルが作るのは、アプリより先にストーリーである。ストーリーから ALPS、スキーマ、リソースを導き、最後にストーリーの 1 文ごとを実行するテスト（row。定義は [1 章](01-stories.md#5-後の手順がストーリーから取るもの)）を置く。

## 前提

| 必要なもの | 用途 |
|---|---|
| PHP 8.5 以上 | `composer.json` が `"php": "^8.5"` を要求する |
| Composer | 依存のインストール、`composer` スクリプト |
| Node.js（`npx`）または Homebrew の asd | ALPS の検査と図の生成。例は asd 2.4.0 で確かめた |
| `jq` | [4 章](04-wireframe.md)の class の検査 |
| ヘッドレス Chrome | `story-screens` だけが使う（`story-docs` は使わない）。なくても他の章は進められる |

asd は 2.4.0 を使う。リポジトリ直下の [`package-lock.json`](../../../../package-lock.json) は `@alps-asd/app-state-diagram` を 2.0.0 に固定している。2.0.0 は `tags.html` を読まず、図の絞り込み（`--tag`）もない。フロータグを使う [2 章](02-flows.md)と [3 章](03-alps.md)の操作には 2.4.0 が要る（2.3.0 は `tags.html` を読むが `--tag` がない）。

Homebrew の場合。

```bash
asd --version
```

```
2.4.0
```

npm の場合は、以降の章で使うシェルに次の関数を定義する。別の端末で続きを実行するときは、そこでも定義する。

```bash
asd() { npx --yes @alps-asd/app-state-diagram@2.4.0 "$@"; }
asd --version
```

```
2.4.0
```

`md5`、Chrome の起動パス、Claude Code のスキルを使うコマンドは、macOS での例である。Linux では `md5sum` を使い、mock は完成版の `mock/` をコピーする。

次の 2 点は、つまずきやすいので先に挙げる。

- row の `#link=` の query は `http_build_query()` で組む。非 ASCII の値を直接書くと `UriException` になる（[8 章](08-stories.md#link-の-query-は-http_build_query-で組む)）。
- `story-docs` には `--alps=.` を付ける。`alps.json` がアプリの直下にあるため（[10 章](10-pages.md#9-スクリーンショットと-story-docs)）。

## 手順

手順は章の順に 1 から 10 まで進む。先へ進んでから前の成果物を直すことがある。これを戻り（back-edge）と呼ぶ。

```mermaid
flowchart TD
  C1[1 ストーリーの校正] --> C2[2 フロー]
  C2 --> C3[3 ALPS・kata・BDR 対応表]
  C3 --> C4[4 ワイヤーフレーム]
  C4 --> C5[5 Fake データ]
  C5 --> C6[6 JSON Schema]
  C6 --> C7[7 骨組み]
  C7 --> C8[8 フローごとの row]
  C8 --> C9[9 SQL・実 DB]
  C9 --> C10[10 Page・HTML の row]
  C4 -. ALPS に欠けた項目 .-> C3
  C8 -. 決め忘れたこと .-> C3
  C8 -. 応答スキーマ .-> C6
  C9 -. 日時の渡し方 .-> C7
  C10 -. 書き込みの応答の形・パス .-> C3
  C10 -. API だけの row .-> C8
  C3 -. "1 章へ戻る（利用者に見えることが決まっていない）" .-> C1
  C8 -. "1 章へ戻る（利用者に見えることが決まっていない）" .-> C1
  C10 -. "1 章へ戻る（利用者に見えることが決まっていない）" .-> C1
```

実線は進む向き、破線は戻る向きである。

戻りはなくならない。ただし、このアプリで起きた戻りの原因の多くは、先の章で前もって決められる。各章はその決めごとを、効く場所に置いてある。戻りの一覧は [appendix-back-edges.md](appendix-back-edges.md) にまとめる。

## 章

| 章 | 内容 |
|---|---|
| [01-stories.md](01-stories.md) | 散文のユーザーストーリー。誰が何を何のために望むか。受け取って校正し、利用者に承認してもらう |
| [02-flows.md](02-flows.md) | ストーリーをフローにする。タグ語彙 `tags.html` に目的と根拠を書く |
| [03-alps.md](03-alps.md) | ALPS にフロータグを付ける。リソースとパス、書き込みの応答の形、kata の選定、横断する kata、BDR（Ray.MediaQuery の読み書き分離パターン）の対応表 |
| [04-wireframe.md](04-wireframe.md) | セマンティックワイヤーフレーム。スキーマを書く前に ALPS の欠けを見つける |
| [05-fake-data.md](05-fake-data.md) | Fake データ。row が期待する値の元になる |
| [06-json-schema.md](06-json-schema.md) | JSON Schema。リソースの入出力の形を固定する。以降、普通名詞は「スキーマ」と書く |
| [07-skeleton.md](07-skeleton.md) | リソースの骨組みと Fake の `SqlQuery` |
| [08-stories.md](08-stories.md) | フローごとに red → green → accept。followable と apiOnly の row |
| [09-sql.md](09-sql.md) | SQL、マイグレーション、seed。同じ row を実 SQLite で流す |
| [10-pages.md](10-pages.md) | Page リソース、Qiq テンプレート、PRG、HTML の row、story-screens、story-docs |
| [appendix-back-edges.md](appendix-back-edges.md) | 戻りの一覧。何が原因で、どの章に決めごとを置いたか |

## 完成したアプリを動かす

[`composer.json`](../composer.json) のスクリプトを使う。`examples/apps/todo` で実行する。

```bash
cd examples/apps/todo
composer install
composer sqlite:up
```

`sqlite:up` は SQLite のファイルを作り直し、マイグレーションと seed を流す。

```
Seeded 8 lists and 50 todos.
```

テストは `composer test` である。テスト用の DB を作ってから PHPUnit を動かす。

```
OK (51 tests, 246 assertions)
```

サーバーは `composer serve` で `127.0.0.1:8080` に立つ。リストの一覧は `http://127.0.0.1:8080/lists` を開く。`/` に入口のページはなく 404 を返す。

| スクリプト | 動作 |
|---|---|
| `composer install` | 依存のインストール |
| `composer sqlite:up` | 開発用 DB の作り直しと seed |
| `composer test` | テスト用 DB を作り、PHPUnit を実行 |
| `composer serve` | 組み込みサーバーを `127.0.0.1:8080` で起動 |

## 読み進め方

各章は「この章で作るもの」「手順」「確かめる」「つまずきやすい所」「次の章へ」の順に書く。コードは [`examples/apps/todo`](../) の実ファイルから引いている。本文に全文がないファイルは、完成版をコピーして中身を読む。各章の「この章で作るもの」に、コピーするファイルを書く。

用語は次のとおり。ストーリーは散文の 7 本、row は実行する 1 件、DB の行は「レコード」と書く。「スキーマ」は普通名詞で、`JSON Schema` と `#[JsonSchema]` は固有名である。

kata は [BEAR.Kata のカタログ](../../../../index.md)にある。3 章で、このアプリが使う kata を選ぶ。
