# `db-transactional`

**`#[Transactional]`で複数書き込みを原子化する** · [← 索引に戻る](../index.md)

- **Category:** Data access / BDR
- **Status:** `canonical`
- **Aliases:** Transactional, transaction, rollback, TransactionalModule, トランザクション, 原子性
- **Manual:** https://bearsunday.github.io/manuals/1.0/en/database.html
- **Use when:** 複数のwrite（例: entity本体 + link table）を1トランザクションで原子化したい。
- **近いKata:** [`db-link-table-sync`](./db-link-table-sync.md)（同じ `ArticleWriter` の clear→link ループ）

## 例

### Service

記事の行とタグの行を 1 つのトランザクションで書く。`#[Transactional]` を付けたメソッドを AOP が begin / commit で包み、`PDOException` が投げられると rollback して `RollbackException` へ包み直す:

```php
class ArticleWriter
{
    // ...
    #[Transactional]
    public function update(ArticleUpdateInput $input, DateTimeInterface|null $publishedAt): void
    {
        $this->articleCmd->update(
            $input->id,
            $input->title,
            $input->body,
            $input->excerpt,
            $input->status,
            $publishedAt,
        );

        if ($input->tagIds === null) {
            return;
        }

        $this->syncTags($input->id, $input->tagIds);
    }
}
```

AOP がサブクラスを作るので、class も method も `final` にしない。

### Resource

リソースは存在の確認と値の変換を済ませてから Service を呼ぶ。`#[Purge]` はリソースのメソッドに残し、COMMIT のあとに purge が走るようにする:

```php
#[Purge(uri: 'app://self/articles')]
public function onPut(#[Input] ArticleUpdateInput $input): static
{
    // 404 の判定
    $this->writer->update($input, $this->utcDateTime->fromRfc3339($input->publishedAt));
    // ...
}
```

複数接続DBは、Key points の例のように Service のメソッドで接続ごとに begin / commit / rollBack を書く。2 つの接続の COMMIT はまとめて原子化できない — 先の COMMIT が済んだあとに次が失敗しても、先の分は戻せない。property 名を渡す `#[Transactional(["pdo", "userDb"])]` は Ray.AuraSqlModule 1.17.1 で非推奨で、`private` の property では `InvalidTransactionalPropertyException` になる。

## Naming

この型に固有の命名は無い — attributeを付ける場所の規約が要点:

| 対象 | 規約 |
|---|---|
| `#[Transactional]` を付ける場所 | Resource method（`onPost` / `onPut` など use case境界）。`#[Purge]`・`#[Refresh]` を付けた書き込みは下の行 |
| 付けない場所 | `<Entity>QueryInterface` / `<Entity>CommandInterface` の method |
| 複数接続DB | `#[Transactional]` を使わず、Service の method に接続ごとの境界を書く |
| `#[Purge]`・`#[Refresh]` を付けた書き込み | 書き込みを Service のメソッドに出し、そこに付ける。`#[Purge]`・`#[Refresh]` はリソースのメソッドに残す（Do not） |

> 命名規則の全容は [conventions.md](../docs/conventions.md#3-naming) を参照。

## 着手前チェック（Before）

- トランザクション境界をResource method（use case境界）に置き、Query/Command interfaceには持ち込まない。そのmethodに `#[Purge]`・`#[Refresh]` も付くなら、書き込みをServiceのmethodに出してそこを境界にする。
- `Ray\AuraSqlModule\Annotation\Transactional` をmethodに付けるとAOPでbegin/commit/rollbackされる（backing classは `vendor/ray/aura-sql-module/src/TransactionalInterceptor.php`、このリポジトリにインストール済み）。
- 複数接続DBは `#[Transactional]` にproperty名を渡さず、Service の method に接続ごとの境界を書く。

## Source

- [`src/Service/ArticleWriter.php`](../src/Service/ArticleWriter.php)
- [`src/Resource/App/Article.php`](../src/Resource/App/Article.php)
- [`vendor/ray/aura-sql-module/src/TransactionalInterceptor.php`](../vendor/ray/aura-sql-module/src/TransactionalInterceptor.php) *(external package)*

## Tests

- [`tests/Smoke/WriteConsistencySqliteTest.php`](../tests/Smoke/WriteConsistencySqliteTest.php)

## Key points

rollbackが起きるのは `PDOException` throw時で、`RollbackException` へ包み直される。ほかの例外では rollback も commit もせず、トランザクションを開いたまま例外が抜ける（Ray.AuraSqlModule 1.17.1 で、`RuntimeException` のあとも `inTransaction()` が true で、書いた行が接続に残った）。AuraSqlModule系のbindingにinterceptorが含まれる。

どの例外でも rollback する境界が要るときは、Service のメソッドで `ExtendedPdoInterface` を使って書ける（`RuntimeException` のあと `inTransaction()` が false で、書いた行が 0 になることを確かめた）。この境界は `#[Transactional]` の代わりなので、そのメソッドにも、それを呼ぶリソースのメソッドにも `#[Transactional]` を付けない — 付けると interceptor が先に同じ接続でトランザクションを始め、例の `beginTransaction()` が `PDOException`（There is already an active transaction）で落ちる:

```php
$this->pdo->beginTransaction();
try {
    // 書き込み
    $this->pdo->commit();
} catch (\Throwable $e) {
    $this->pdo->rollBack();

    throw $e;
}
```

## Do not

- トランザクション内で外部API呼び出しなどrollback不能な副作用を起こさない。
- トランザクションの中で `PDOException` 以外の例外を投げない — rollback されず、トランザクションが開いたまま抜ける。依存が投げる例外（`RuntimeException` など）でも rollback が要るときは、Key points の例のように境界を書く（ほかの例外を捕まえないのは Ray.AuraSqlModule の課題の候補）。入力の検査は `#[Transactional]` のメソッドを呼ぶ前に済ませる。中で「見つからない」を戻り値で返すのは、まだ何も書いていないときだけにする — 書いたあとに戻り値で返すと、書いた分が COMMIT される。
- `#[Transactional]` と `#[Purge]`・`#[Refresh]` を同じメソッドに付けない — BEAR.QueryRepository 1.22.0 では purge の割り込みが `#[Transactional]` より内側に付き、COMMIT の前に purge が走る。purge から COMMIT までに読んだ要求は、書く前の行をキャッシュに保存しうる（割り込みの順から導いたこと。保存までは実行で確かめていない）。書き込みを `#[Transactional]` を付けた Service のメソッドに出す。

## マスター確認（After）

- [ ] 途中失敗時に先行writeがrollbackされ、トランザクションが開いたまま残らないことを `WriteConsistencySqliteTest.php` 相当で green。

## See also

- [`db-link-table-sync`](./db-link-table-sync.md) — 同じトランザクションで行う clear→link ループ
- [`db-command-write`](./db-command-write.md) — 原子化する個々のwrite Commandの基本形
- [`api-post-input-dto`](./api-post-input-dto.md) — entity本体 + link tableを1 use caseで書くResource methodの実例
- [`error-status-mapping`](./error-status-mapping.md) — rollback時にthrowされた例外をHTTP statusへマップする
- [`mysql-integration-test`](./mysql-integration-test.md) — 実DBで書き込みを検証する
