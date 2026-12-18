---
layout: default
title: Sample Apps
permalink: /apps/
---

# Kata サンプルアプリ

Kata を組み合わせて作るアプリの設計例。状態遷移図は各アプリの ALPS プロファイルから `asd` で生成している。Story Docs は、story テストの記録と画面のスクリーンショットから CI が生成している。

ToDo、承認ワークフロー、店の売上の取り込みはブラウザの中で動く。WebAssembly の PHP がアプリを実行し、データはそのブラウザに保存される。「リセット」で最初のデータに戻る。

見た目は 2 つから選べる。「ワイヤーフレーム」は画面の各部分に ALPS の語を表示し、「完成」は仕上げた画面にする。選んだ見た目は、そのブラウザで続く。

| # | アプリ | 動かす | 状態遷移図 | ユーザーストーリー | Story Docs | Kata |
|---|---|---|---|---|---|---|
| 1 | ToDo | [ブラウザで動かす](todo/play/)・[リセット](todo/play/?reset)・[ワイヤーフレーム](todo/play/?level=2)・[完成](todo/play/?level=3) | [ASD](todo/alps.html) | [stories.md](https://github.com/bearsunday/BEAR.Kata/blob/1.x/examples/apps/todo/stories.md) | [Story Docs](todo/stories/) | [kata.md](https://github.com/bearsunday/BEAR.Kata/blob/1.x/examples/apps/todo/kata.md) |
| 2 | 承認ワークフロー | [ブラウザで動かす](approval/play/)・[リセット](approval/play/?reset)・[ワイヤーフレーム](approval/play/?level=2)・[完成](approval/play/?level=3) | [ASD](approval/alps.html) | [stories.md](https://github.com/bearsunday/BEAR.Kata/blob/1.x/examples/apps/approval/stories.md) | [Story Docs](approval/stories/) | [kata.md](https://github.com/bearsunday/BEAR.Kata/blob/1.x/examples/apps/approval/kata.md) |
| 3 | イベントの告知と参加申込 | — | [ASD](event/alps.html) | [stories.md](https://github.com/bearsunday/BEAR.Kata/blob/1.x/examples/apps/event/stories.md) | — | [kata.md](https://github.com/bearsunday/BEAR.Kata/blob/1.x/examples/apps/event/kata.md) |
| 4 | 店の売上の取り込み | [ブラウザで動かす](sales-import/play/)・[リセット](sales-import/play/?reset)・[ワイヤーフレーム](sales-import/play/?level=2)・[完成](sales-import/play/?level=3) | [ASD](sales-import/alps.html) | [stories.md](https://github.com/bearsunday/BEAR.Kata/blob/1.x/examples/apps/sales-import/stories.md) | [Story Docs](sales-import/stories/) | [kata.md](https://github.com/bearsunday/BEAR.Kata/blob/1.x/examples/apps/sales-import/kata.md) |
