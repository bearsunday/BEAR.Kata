# `cache-purge`

**`#[Purge]`でwrite時にcollection cacheを手動無効化する** · [← 索引に戻る](../index.md)

- **Category:** Runtime / representation
- **Status:** `showcase`
- **Aliases:** Purge, cache invalidation, manual purge, collection cache, #[Purge], キャッシュ無効化, パージ, 手動無効化
- **Manual:** https://bearsunday.github.io/manuals/1.0/en/cache.html
- **Use when:** write操作（POST/PUT/DELETE）後に、関連collection resourceのキャッシュを手動で無効化したい。

## 例

### write methodごとに付ける（Article）

POST/PUT/DELETE のそれぞれが同じcollection URIを指定する。無効化するのは、書き込んだitem自身ではなく `app://self/articles`（一覧）のcache:

```php
use BEAR\RepositoryModule\Annotation\Purge;

#[Purge(uri: 'app://self/articles')]
public function onPost(#[Input] ArticleCreateInput $input): static { /* ... */ }

#[Purge(uri: 'app://self/articles')]
public function onPut(#[Input] ArticleUpdateInput $input): static { /* ... */ }

#[Purge(uri: 'app://self/articles')]
public function onDelete(int $id): static { /* ... */ }
```

### 完全な例（Category::onDelete）

purge対象はitem URI（`app://self/category`）ではなくcollection URI（`app://self/categories`）:

```php
#[Purge(uri: 'app://self/categories')]
public function onDelete(int $id): static
{
    if ($this->category->item($id) === null) {
        $this->code = Code::NOT_FOUND;
        $this->body = ['message' => 'Category not found', 'id' => $id];

        return $this;
    }

    $this->categoryCmd->delete($id);
    $this->code = Code::NO_CONTENT;
    $this->body = [];

    return $this;
}
```

## Naming

Purge対象のURIは複数形のcollection resource — `item` ↔ `list` の語彙対がresource shapeにも及ぶ（`Article`（item）↔ `Articles`（collection））:

| Resource shape | URI | 例 |
|---|---|---|
| item | `app://self/<entity>` | `app://self/article`, `app://self/category` |
| collection | `app://self/<entities>` | `app://self/articles`, `app://self/categories` |

`#[Purge(uri:)]` に渡すのは、item自身への書き込みではcollection側。別Resourceからの書き込み（`TodoComplete` → `app://self/todo`）ではitem側も渡す。

> 命名規則の全容は [conventions.md](../docs/conventions.md#3-naming) を参照。

## 着手前チェック（Before）

- `#[Purge(uri: 'app://self/<collection>')]` をwrite methodに付け、該当collection cacheを無効化する。
- item自身のwriteでPurge対象になるのはcollection URI（`articles`, `categories`）。状態遷移などの別Resourceがitemを変えるなら、cacheされるitemのURIも対象にする。
- bare URIのpurgeは、既定値のある引数だけが違うquery-string variant（`?categoryId=3`、`?page=2` 等）も消す。必須引数が違うエントリは残り、`?page=1` のように既定値のある引数を書いたURIのpurgeは、そのURIのエントリだけを消す。

## Source

- [`src/Resource/App/Article.php::onPost()`](../src/Resource/App/Article.php)
- [`src/Resource/App/Article.php::onPut()`](../src/Resource/App/Article.php)
- [`src/Resource/App/Article.php::onDelete()`](../src/Resource/App/Article.php)
- [`src/Resource/App/ArticlePublish.php`](../src/Resource/App/ArticlePublish.php)
- [`src/Resource/App/Author.php`](../src/Resource/App/Author.php)
- [`src/Resource/App/Category.php`](../src/Resource/App/Category.php)

## Tests

- [`tests/Resource/App/CacheTest.php`](../tests/Resource/App/CacheTest.php)

## Key points

`#[Purge(uri: 'app://self/articles')]` をwrite methodに付ける。`#[Purge]` はrepeatableで、URI templateにmethod引数をbindできる（`#[Purge(uri: 'app://self/user/friend?user_id={id}')]`）。BEAR.QueryRepository 1.20.2 の非 `#[Cacheable]` クラスでは `#[Purge]`/`#[Refresh]` 付きmethodのみにinterceptorがbindされ、1.21.0 からは全writeが自分のURIも無効化する。どちらの版でも、別URIを名指す `#[Purge]` のwrite methodごとの付け忘れに注意。実行時の手動無効化は `QueryRepositoryInterface::purge(new Uri(...))` / `DonutRepositoryInterface::invalidateTags([...])` でも行える（manual「Cache invalidation」）。

## Do not

- `#[Purge]` にwrite methodが属するresource自身のURIを渡さない — 同一URIの無効化は自動で行われる。手動purgeが要るのは別URIのcacheで、collectionのほか、別Resourceが変えたitemも含む（[`TodoComplete`](../examples/apps/todo/src/Resource/App/TodoComplete.php) の `#[Purge(uri: 'app://self/todo?todoId={todoId}')]`）。付け忘れると古いitemが返り続ける。
- `#[Purge]` と `#[Transactional]` を同じメソッドに付けない — BEAR.QueryRepository 1.22.0 では purge が COMMIT の前に走る。書き込みを `#[Transactional]` を付けた Service に出す（[`db-transactional`](./db-transactional.md)）。
- URI template の変数を、要求で省ける値に頼らない — 変数は応答の body と要求の query（URI を通さない呼び出しではメソッドの引数）から埋まり、どちらにも無いと、`{x}`・`{+x}` の変数は `PurgeNotExpandable` で落ちる（BEAR.QueryRepository 1.22.0 の `RefreshAnnotatedCommand.php:55-56`。1.20.2 では落ちずに空文字へ展開され、別のURIをpurgeする）。`{?x}` の変数は落ちずに URI から外れる（`UriTemplates::unbound()` が見るのは演算子なしと `+` だけ）。省ける値（何も選ばない書き込みの id の一覧など）は body に返す。

## マスター確認（After）

- [ ] POST/PUT/DELETE後にキャッシュログ（`#[CacheLog]` の SemanticLogger）へ対象collection URIの `purge` が出ることを `CacheTest.php` 相当で green。
- [ ] 読んでキャッシュさせ、書き込み、もう一度読んで新しい中身が返ることをテストで green。story の row は code と path しか見ないので、古いキャッシュが返っても通る。golden を記録する run にはキャッシュを入れないので、golden でも見えない。

## See also

- [`cacheable-response`](./cacheable-response.md) — purge対象のcollectionが持つclass-levelのcache宣言（`#[CacheableResponse]`）
- [`cacheable-leaf`](./cacheable-leaf.md) — `#[Cacheable]` 単体のleaf。同一URIのwriteは自動refreshされ手動purge不要
- [`cache-embed-dependency`](./cache-embed-dependency.md) — `#[Embed]` 依存による自動無効化（手動purgeの対）
- [`donut-cache`](./donut-cache.md) — `#[DonutCache]` の部分キャッシュ
- [`conditional-request-304`](./conditional-request-304.md) — ETagで304を返す
- [`db-command-write`](./db-command-write.md) — purgeを引き起こすwrite側（Command）の型
