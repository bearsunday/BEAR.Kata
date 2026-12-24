# 02. フロー: 目的と根拠を持つタグにする

ストーリーを、完了したと言える条件（目的）と、それを確かめる事実（根拠）を持つフローに変える。

手順書では[手順 2 フローにする](../../../../docs/ja/story-driven.md#step-2)にあたる。

## この章で作るもの

| ファイル | 内容 |
|---|---|
| [`tags.html`](../tags.html) | タグ語彙。アクター 1、フロー 7、機能領域 3 |

`tags.html` は、完成版をコピーして中身を読む。本文に示すのは、アクター、フロー 1 本、7 フロー分の根拠、構造である。ほかの 6 フローの目的と、機能領域 3 つの説明は、コピーしたファイルで読む。

`alps.json` へのタグ付けは次の章（[3 章](03-alps.md)）で行う。この章は定義だけを作る。

## 1. フローとは何か

フローは、アクターが 1 つの目的を果たそうとして辿る遷移のまとまりである。途中で失敗して終わる遷移も含む。`tags.html` に、このアプリのフローの定義が書いてある。

> A group of transitions a user follows to reach one goal, including where it fails along the way. A transition that is not on the way to the goal is left out of the story, even if it changes state.

最後の一文が境目を決める。データを書き換える遷移でも、どのストーリーの道筋にもなければ、フローに入れない。フローに入らない遷移が見つかったら、遷移を消すのではなく、ストーリーが足りないと考える。このアプリでは、リスト名の変更とリストの削除がこれに当たり、ストーリーを 2 本（名前を直す、消す）足して、`flow-user-rename-list` と `flow-user-delete-list` に入れた（[1 章](01-stories.md#4-受け取って校正する)、[付録](appendix-back-edges.md)）。

## 2. フローに名前を付ける

名前は `flow-<アクター>-<動詞句>` にする。

| ストーリー | フローのタグ |
|---|---|
| split todos into lists | `flow-user-split-lists` |
| write down with a due date and a priority | `flow-user-write-todo` |
| see the todos that are not done first | `flow-user-pick-next` |
| change a todo later | `flow-user-edit-todo` |
| mark a todo as done | `flow-user-mark-done` |
| unmark a todo marked by mistake | `flow-user-unmark-done` |
| clear out todos | `flow-user-clean-up` |
| rename a list | `flow-user-rename-list` |
| delete a list no longer needed | `flow-user-delete-list` |

asd のタグ語彙は、`actor-`（誰が行うか）、`flow-`（ビジネス上の道のり）、`feature-`（機能領域）などの接頭辞に意味を割り当てている。ほかの接頭辞も使える。`flow-<アクター>-<動詞句>` はこのアプリの命名である。接頭辞の一覧は asd の [ALPS Tag Vocabulary](https://github.com/alps-asd/app-state-diagram/blob/v2.4.0/docs/tag-vocabulary.md) にある。

## 3. 語彙ファイルを書く

`tags.html` は 1 つの HTML 文書である。各タグは `<dt>` の `id` で、`<dt>` の本文がタイトル、後ろの `<dd>` が説明になる。`id` はブラウザに表示されないので、すぐ前の `<dt>` にタグ名を書き、そのタグだけの図へのリンクにする。リンク先の `alps.html` は、[3 章](03-alps.md)のあとに `asd` で作る。ファセット（`actor`、`flow`、`feature`）ごとに `<section data-facet="...">` で包む。

アクターは短い。

```html
<section data-facet="actor">
  <h2>Actors (<code>actor-*</code>)</h2>
  <dl>
    <dt><a href="alps.html?tag=actor-user&amp;tagOnly=1&amp;label=title"><code>actor-user</code></a></dt>
    <dt id="actor-user">User</dt><dd>Works with their own lists and todos.</dd>
  </dl>
</section>
```

フローは 3 つを持つ。担当のアクター（`data-actor`）、またがる機能領域（`data-spans`）、そして `<dd>` の中の目的と根拠である。

```html
<dt><a href="alps.html?tag=flow-user-write-todo&amp;tagOnly=1&amp;label=title"><code>flow-user-write-todo</code></a></dt>
<dt id="flow-user-write-todo" data-actor="user" data-spans="feature-todo">Write down with a due date and a priority</dt>
<dd>The user adds a todo to a list and gives it a due date and a priority.
  <p data-role="goal">The todo is recorded as an open todo with a due date and a priority.</p>
  <p data-role="evidence">The new todo shows the due date and the priority, and is not marked as done.</p>
</dd>
```

引用元は [`tags.html`](../tags.html) である。

### 目的（`data-role="goal"`）

目的は、フローが終わった時点で成り立っていることである。「is recorded」「There is …」のように、結果で書く。動作（「the user types」）では書かない。

### 根拠（`data-role="evidence"`）

根拠は、目的が成り立ったことを、利用者が画面や応答で確かめる方法である。

| フロー | 根拠 |
|---|---|
| `flow-user-split-lists` | The new list appears in the list of lists with 0 open todos. |
| `flow-user-write-todo` | The new todo shows the due date and the priority, and is not marked as done. |
| `flow-user-pick-next` | In the todo list of a list, open todos come before done todos, nearest due date first. |
| `flow-user-edit-todo` | The todo shows the new content, and fields that were not sent keep their previous values. |
| `flow-user-mark-done` | A todo marked as done shows the completion time. Marking it again keeps the first completion time. |
| `flow-user-unmark-done` | The mark and the completion time are gone from the unmarked todo. |
| `flow-user-clean-up` | Deleted todos do not appear in the todo list of the list. |
| `flow-user-rename-list` | The list shows the new name. A name already in use is refused. |
| `flow-user-delete-list` | The deleted list does not appear in the list of lists. |

根拠は [8 章](08-stories.md)で row の期待値になる。たとえば「The new list appears in the list of lists with 0 open todos.」は、そのまま row の assert になっている。

```php
'User splits todos into lists' => [
    'uri' => 'app://self/lists#link=self:doCreateList?' . http_build_query(['listName' => 'Study']) . ',self:goListIndex',
    'code' => 200,
    'path' => '/lists',
    'body' => ['lists.8.listName' => 'Study', 'lists.8.openCount' => 0],
    ...
    'flow' => 'flow-user-split-lists',
],
```

`...` は `description` の行を省略した。

引用元は [`tests/Story/Stories.php`](../tests/Story/Stories.php) である。`body` が根拠に当たる（作ったリストが未完了 0 件）。`flow` の値が、どのフローの根拠かを示す。

根拠を書けないフローは、まだ目的が曖昧である。「使いやすい」「正しく動く」のような、観察できない言葉は根拠にならない。

### 機能領域（feature）

機能領域は図を絞り込むためのまとまりで、このアプリでは `feature-list`、`feature-todo`、`feature-done` の 3 つである。データを書き換える遷移は、どれか 1 つの機能領域に入る。

## 4. ALPS から語彙を指す

ALPS の `link` に `rel="tag"` で `tags.html` を指す。これが asd の定める使い方である。この時点で `alps.json` はまだない。次の 1 行は、[3 章](03-alps.md)で `alps.json` を作るときに、トップレベルの `alps` オブジェクトへ書く。

```json
"link": [{"rel": "tag", "href": "tags.html"}],
```

引用元は [`alps.json`](../alps.json) である。この 1 行を書くと、`tags.html` が ALPS のタグの定義集になる。asd の文書には次のように書かれている。

- `tags.html` はプロファイルと同じディレクトリに置く
- `asd` は生成時に、プロファイルのディレクトリ内にあるローカルのファイルとして語彙を読む
- 生成した HTML で `flow-*` のタグを 1 つだけ選ぶと、そのフローのタイトル、説明、目的、根拠が図の上に出る
- 語彙は JSON のプロファイルなら `ext`（`{"id": "tag-vocabulary", "href": "tags.html"}`）でも指せる

このアプリは `link` を使う。ALPS の遷移へのタグ付けは次の章で行う。

## 確かめる

### 語彙が図に出る

この節の操作は、3 章で `alps.json` を作ってから行える。いまは完成版の [`alps.json`](../alps.json)（遷移にフロータグが付いている）に対して試す。asd は [README の前提](README.md#前提)のとおり 2.4.0 を使う。出力は `var/tmp/` に置く（`.gitignore` 済み。無ければ作る）。

```bash
cd examples/apps/todo
mkdir -p var/tmp
asd -o var/tmp/todo-alps.html alps.json
grep -c evidence var/tmp/todo-alps.html
```

```
Generated: /…/examples/apps/todo/var/tmp/todo-alps.html
8
```

`Generated:` のパスは環境で変わる。`evidence` が HTML に入っている。語彙が読み込まれ、根拠が生成物に出ている。

フロー 1 つの図は `--tag` で作る。`--tag` は `svg`、`dot`、`mermaid` の形式で使える。

```bash
asd --tag flow-user-split-lists -f svg -o var/tmp/split-lists.svg alps.json
```

```
Generated: /…/examples/apps/todo/var/tmp/split-lists.svg
```

### 版を確かめる

`package-lock.json` が固定する asd 2.0.0 で同じことをすると、`tags.html` は読まれず、HTML に `evidence` は出ない。`--tag` は `unknown option` になる。検査（`--validate`）は通る。

```bash
npx --yes @alps-asd/app-state-diagram@2.0.0 -o var/tmp/todo-alps-200.html alps.json
grep -c evidence var/tmp/todo-alps-200.html
```

```
Generated: /…/examples/apps/todo/var/tmp/todo-alps-200.html
0
```

2.3.0 は HTML に `evidence` が出る（8 件）が、`--tag` は `unknown option '--tag'` になる。図の絞り込みを使う操作には 2.4.0 が要る。

### 未定義のタグ（W005）

タグの打ち間違いは `asd --validate` では見つからない。MCP の `validate_alps` に語彙を渡して検査する。手順は [3 章](03-alps.md#タグの綴りを検査するw005)にある。

## つまずきやすい所

- **フローが機能の名前になる。** `flow-todo`、`flow-list` のような名前は、機能領域であって目的ではない。ストーリー 1 本につき 1 つのフロー（このアプリは 9 つ）を、目的で名付ける。目的ごとに分けると、後の row がどのフローの根拠かを言える。
- **根拠が目的の言い換えになる。** 目的「There is a list for each purpose.」に対し、根拠は「The new list appears in the list of lists with 0 open todos.」と、画面や応答で観察できる事実にする。
- **語彙とタグの食い違いを CLI で探す。** `asd --validate` は見つけない。[3 章](03-alps.md#タグの綴りを検査するw005)を見る。
- **`<dt>` 以外に `id` を付ける。** 語彙として読まれるのは `<dt>` の `id` だけである。ほかの要素の `id` は、タグとして扱われない。

## 次の章へ

[`tags.html`](../tags.html) を渡す。アクター 1、フロー 7（それぞれ目的と根拠つき）、機能領域 3 である。

次の章で、ALPS の遷移にこのタグを付け、リソースとパス、書き込みの応答の形、使う kata を決める。

[3 章 ALPS](03-alps.md)へ進む。
