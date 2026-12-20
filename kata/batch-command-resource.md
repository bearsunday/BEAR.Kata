# `batch-command-resource`

**バッチ/キューワーカーをCommand Resourceとして表現する** · [← 索引に戻る](../index.md)

- **Category:** Runtime / delivery
- **Status:** `canonical`
- **Aliases:** command resource, batch, cron, queue worker, scheduled job, `command://`, `bin/command.php`, flock, バッチ, 定期実行, キューワーカー
- **Manual:** https://bearsunday.github.io/manuals/1.0/en/resource.html （Resource一般）, https://bearsunday.github.io/manuals/1.0/en/cli.html （CLI起動）
- **Use when:** cronやワーカーが実行するバッチ処理（受け付けたファイルの取り込み、メール送信、掃除ジョブ、予約公開）をResourceの統一インターフェースで表現したい。
- **近いKata:** [`cli-resource`](./cli-resource.md)（HTTP以外からResourceを呼ぶ同型）, [`defer-resource-request`](./defer-resource-request.md)（応答後実行との使い分け — リトライが必要な処理はdeferでなくqueue+バッチ）

## 例

[店の売上の取り込み](../examples/apps/sales-import/README.md)は、HTTP で受け付けたファイルを DB に保存し、cron が 5 分おきに起動するバッチで取り込む。待っている取り込みの行（`imports.status`）がそのまま queue になる。

### Command Resource — `src/Resource/Command/` の `onPost`

バッチも通常の `ResourceObject` にし、実行を `onPost` で表す。重なった起動は鍵で外し、1 件ずつの取り込みは別の Command Resource に任せる:

```php
#[Defer(['doPurgeImportFiles'])]
#[Link(rel: 'doPurgeImportFiles', href: 'command://self/purge-import-files', method: 'post')]
public function onPost(): static
{
    // ...鍵のファイルを開く
    if (! flock($lock, LOCK_EX | LOCK_NB)) {
        fclose($lock);
        // The previous run is still going; an import it did not list waits for the next run.
        $this->body = ['imports' => []];

        return $this;
    }

    try {
        $this->body = ['imports' => $this->runPending()];
    } finally {
        flock($lock, LOCK_UN);
        fclose($lock);
    }

    return $this;
}
```

`runPending()` は `ImportQueryInterface::listPending()` で `running`（前の回が途中で止まったもの）と `waiting` を古い順に読み、1 件ずつ `command://self/import-sales` に POST する。1 件のトランザクションの境目は、その Resource の `#[Transactional]` に置く:

```php
#[Transactional]
public function onPost(string $importId): static
{
    $this->importer->import($importId);
    $this->body = ['importId' => $importId];

    return $this;
}
```

### `command://self` — Command Resource のスキーム

`src/Resource/Command` に `command://self` で届くように、`app`・`page` のスキームに足す。どのコンテキストでも同じなので、テストからも同じ URI で呼べる:

```php
$schemeCollection = (new SchemeCollectionProvider($this->appName, $this->injector))->get();
$schemeCollection->scheme('command')->host('self')->toAdapter(new AppAdapter($this->injector, $this->appName));
```

### バッチのコンテキストと入口

`command-cli-api-app`（本番は `prod-command-cli-api-app`）の `CommandModule` が、既定のスキームを `command://self` にし、応答を書いたあとで defer したものを実行する:

```php
$this->bind()->annotatedWith(DefaultSchemeHost::class)->toInstance('command://self');
$this->bind(ResourceTransferInterface::class)->annotatedWith('inner')->to(CliResponder::class);
$this->bind(ConnectionCloserInterface::class)->to(SapiConnectionCloser::class);
$this->bind(DeferTransfer::class);
$this->bind(TransferInterface::class)->to(CommandResponder::class);
```

cron は URI で起動する:

```bash
*/5 * * * * cd /path/to/app && php bin/command.php post /run-imports
```

## Naming

Command Resourceは「実行する動作」そのものをclass名にする:

| 対象 | 規約 | 例 |
|---|---|---|
| Command Resource class | `Resource/Command/` に命令形の動詞句 | `RunImports`, `ImportSales`, `PurgeImportFiles` |
| 実行method | `onPost`（実行＝POST） | — |
| 起動URI | class名のkebab-case | `post /run-imports` |
| CLI起動スクリプト | `bin/command.php` | `php bin/command.php post /run-imports` |
| コンテキスト | `command-cli-api-app` | `prod-command-cli-api-app` |

> 命名規則の全容は [conventions.md](../docs/conventions.md#3-naming) を参照。

## 着手前チェック（Before）

- [ ] バッチも `ResourceObject`（`Resource/Command/*` の `onPost`）にし、cron側は `php bin/command.php post /run-imports` のようにURIで起動すると決めたか。
- [ ] バッチ専用のCLI context（`command-cli-api-app`）を用意し、既定のスキームを `command://self` にすると理解したか。
- [ ] 失ってはいけない処理（取り込み）は、受け付けたときに DB に保存し、バッチが DB から読んで行うと決めたか。Defer に載せるのは、失っても結果が変わらない補助の処理だけ。
- [ ] 2 つの実行が重なったときの扱い（鍵を取れなければ何もせずに終わる）と、途中で止まった処理を次の回にどう拾うかを決めたか。
- [ ] 処理の実体はservice（`SalesImporter`）に置き、Command Resourceは境界（起動点とトランザクションの境目）にすると決めたか。

## Source

- [`examples/apps/sales-import/src/Resource/Command/RunImports.php`](../examples/apps/sales-import/src/Resource/Command/RunImports.php)
- [`examples/apps/sales-import/src/Resource/Command/ImportSales.php`](../examples/apps/sales-import/src/Resource/Command/ImportSales.php)
- [`examples/apps/sales-import/src/Service/Import/SalesImporter.php`](../examples/apps/sales-import/src/Service/Import/SalesImporter.php)
- [`examples/apps/sales-import/src/Module/CommandSchemeCollectionProvider.php`](../examples/apps/sales-import/src/Module/CommandSchemeCollectionProvider.php)
- [`examples/apps/sales-import/src/Module/CommandModule.php`](../examples/apps/sales-import/src/Module/CommandModule.php)
- [`examples/apps/sales-import/src/Provide/Transfer/CommandResponder.php`](../examples/apps/sales-import/src/Provide/Transfer/CommandResponder.php)
- [`examples/apps/sales-import/bin/command.php`](../examples/apps/sales-import/bin/command.php)
- [`examples/apps/sales-import/var/db/sql/import_list_pending.sql`](../examples/apps/sales-import/var/db/sql/import_list_pending.sql)

## Tests

- [`examples/apps/sales-import/tests/Rule/RunImportsTest.php`](../examples/apps/sales-import/tests/Rule/RunImportsTest.php) — Fake の表で
- [`examples/apps/sales-import/tests/Rule/PersistedRunImportsTest.php`](../examples/apps/sales-import/tests/Rule/PersistedRunImportsTest.php) — 同じテストを SQLite の SQL で

## Key points

ジョブの入口もURIになるため、手動再実行・テスト・監視が通常のResourceと同じ道具で揃う。テストは `$resource->post('command://self/run-imports')` で起動し、defer したものは `DeferInterface::flush()` で実行する。DBの queue（ここでは待っている取り込みの行）＋定期起動のCommand Resourceという構成は、失敗時に再実行できるジョブの置き場所として `#[Defer]`（応答後・at-most-once — [`defer-resource-request`](./defer-resource-request.md)）と補完関係にある。止まった実行の取り込みは `running` のまま残り、次の回が最初からやり直す。1 件のトランザクションは途中で止まると全部戻るので、売上が半分だけ入ることはない。

## Do not

- リトライ必須の処理をdefer（応答後実行）で代用しない — `#[Defer]` はat-most-onceで、失敗したら再実行の機会が無い。queueテーブル＋定期起動のバッチ側に置く。
- 実行全体を 1 つのトランザクションにしない — 1 件の失敗がほかの取り込みまで戻す。境目は 1 件を行う Resource のメソッドに置く。
- 重なった起動を前提にしない — cron は前の回が終わるのを待たない。

## マスター確認（After）

- [ ] CLIからCommand Resource経由でジョブが実行され、同じResourceをテストから `ResourceInterface` で呼べることを確認してgreen（`RunImportsTest.php` 相当）。
- [ ] 途中で止まった処理を次の回が拾うこと、何も無い回は何もしないことをテストで確かめた。

## See also

- [`cli-resource`](./cli-resource.md) — HTTP以外からResourceを呼ぶ同型（CLI起動の基本）
- [`defer-resource-request`](./defer-resource-request.md) — 応答後実行（at-most-once）との使い分け
- [`defer-conditional`](./defer-conditional.md) — 終わった取り込みごとにお知らせを積む
- [`db-transactional`](./db-transactional.md) — 1 件の取り込みのトランザクションの境目
- [`db-command-write`](./db-command-write.md) — ジョブの実体が呼ぶwrite Commandの基本形
- [`app-resource-test`](./app-resource-test.md) — 同じResourceを `ResourceInterface` で呼んでテストする
