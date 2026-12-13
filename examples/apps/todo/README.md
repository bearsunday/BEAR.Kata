# ToDo

リストに分けてやることを書き、期日と優先度を付け、終わったら完了にするアプリ。7 本のユーザーストーリー（[stories.md](stories.md)）から作った。

画面の流れとスクリーンショットは [Story Docs](https://bearsunday.github.io/BEAR.Kata/apps/todo/stories/) で見られる。

## 動かす

PHP 8.5 以上と Composer が要る。コマンドはこのディレクトリ（`examples/apps/todo`）で流す。

```bash
composer install
composer sqlite:up
composer serve
```

`sqlite:up` は SQLite のファイルを作り直し、サンプルのデータを入れる。

```
Seeded 8 lists and 50 todos.
```

ブラウザで http://127.0.0.1:8080/lists を開く。`/` に入口のページはなく、404 を返す。

## テスト

```bash
composer test
```

テスト用の DB を作り、ストーリーの 1 文ごとを API と HTML で流す。

```
OK (51 tests, 246 assertions)
```

## 設計

| 知りたいこと | どこ |
|---|---|
| 何ができるか | [stories.md](stories.md) |
| 語彙・状態・遷移 | [alps.json](alps.json)、[状態遷移図](https://bearsunday.github.io/BEAR.Kata/apps/todo/alps.html) |
| ストーリーを流した記録 | [Story Docs](https://bearsunday.github.io/BEAR.Kata/apps/todo/stories/) |
| 遷移ごとに使った Kata と、実装の前に決めたこと | [kata.md](kata.md) |
| 作り方 | [チュートリアル](tutorial/README.md) |
