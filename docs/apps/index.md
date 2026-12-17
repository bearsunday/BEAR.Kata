---
layout: default
title: Sample Apps
permalink: /apps/
---

# Kata サンプルアプリ

Kata を組み合わせて作るアプリの設計例。状態遷移図は各アプリの ALPS プロファイルから `asd` で生成している。Story Docs は、story テストの記録と画面のスクリーンショットから CI が生成している。

ToDo と承認ワークフローはブラウザの中で動く。WebAssembly の PHP がアプリを実行し、データはそのブラウザに保存される。「リセット」で最初のデータに戻る。

| # | アプリ | 動かす | 状態遷移図 | ユーザーストーリー | Story Docs | Kata |
|---|---|---|---|---|---|---|
| 1 | ToDo | [ブラウザで動かす](todo/play/)・[リセット](todo/play/?reset) | [ASD](todo/alps.html) | [stories.md](https://github.com/bearsunday/BEAR.Kata/blob/1.x/examples/apps/todo/stories.md) | [Story Docs](todo/stories/) | [kata.md](https://github.com/bearsunday/BEAR.Kata/blob/1.x/examples/apps/todo/kata.md) |
| 2 | 承認ワークフロー | [ブラウザで動かす](approval/play/)・[リセット](approval/play/?reset) | [ASD](approval/alps.html) | [stories.md](https://github.com/bearsunday/BEAR.Kata/blob/1.x/examples/apps/approval/stories.md) | — | [kata.md](https://github.com/bearsunday/BEAR.Kata/blob/1.x/examples/apps/approval/kata.md) |
| 3 | イベントの告知と参加申込 | — | [ASD](event/alps.html) | [stories.md](https://github.com/bearsunday/BEAR.Kata/blob/1.x/examples/apps/event/stories.md) | — | [kata.md](https://github.com/bearsunday/BEAR.Kata/blob/1.x/examples/apps/event/kata.md) |
