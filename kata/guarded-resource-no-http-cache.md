# `guarded-resource-no-http-cache`

**認証で守ったResourceに `#[NoHttpCache]` を宣言し、付け忘れをtestで拾う** · [← 索引に戻る](../index.md)

- **Category:** HTML / Page
- **Status:** `canonical`
- **Aliases:** NoHttpCache, #[NoHttpCache], no-store, private, Cache-Control, guarded resource, auth interceptor, shared cache, personalized response, CacheableResponse, Cacheable, DonutCache, HttpCache, 認証とキャッシュ, 個人向け応答, 共有キャッシュ
- **Manual:** https://bearsunday.github.io/manuals/1.0/en/cache.html
- **Use when:** ログイン済みユーザーごとに答えが変わるResourceを書く — guardを注入する形でも、認証のattribute + interceptorを束縛する形でも。

## 例

### 宣言

guardを注入するResourceのクラスに `#[NoHttpCache]` を付ける:

```php
#[NoHttpCache]
class Index extends ResourceObject
{
    public function __construct(
        private readonly AdminGuard $admin,
    ) {
    }

    public function onGet(): static
    {
        $this->body = ['admin' => $this->admin->user()];

        return $this;
    }
}
```

200のGETの応答は `Cache-Control: private, no-store, no-cache, must-revalidate` を持つ。

### guardはcacheを止めない

注入したguardはmethodの中で走る。cacheに当たったrequestはmethodに届かないので、guardを通らない。interceptorのguardは束縛の順によってcacheより先に走るが、確かめるのは「ログインしているか」で、保存された応答が誰のものかは見ない — 別のユーザーの応答がそのまま返る。「この応答は1人のユーザーのもの」は、guardとは別に、Resourceのクラスで宣言する。

### 網羅はtestで保証する

宣言は付け忘れても動く。guardを注入する全Resourceを集め、宣言を検査する:

```php
/** A resource that injects one of these answers for one logged-in user */
private const array GUARD_TYPES = [AdminGuard::class, AdminUserInterface::class, MemberGuard::class];

/** Declarations that let a cache hand one user's response to the next request */
private const array SHARED_CACHE_ATTRIBUTES = [
    Cacheable::class,
    CacheableResponse::class,
    DonutCache::class,
    HttpCache::class,
];

public function testGuardedResourceDeclaresNoHttpCache(): void
{
    $guarded = $this->guardedResources();

    $this->assertNotEmpty($guarded);
    foreach ($guarded as $class) {
        $this->assertNotEmpty(
            $class->getAttributes(NoHttpCache::class),
            sprintf('%s is guarded, so it must declare #[NoHttpCache]', $class->getName()),
        );
    }
}
```

`guardedResources()` は `src/Resource` を走査し、コンストラクタ引数の型が `GUARD_TYPES` に当たる `ResourceObject` を返す。`testGuardedResourceDeclaresNoSharedCache()` は同じ集合のクラスと全methodに `SHARED_CACHE_ATTRIBUTES` が無いことを検査する。

### guardがattribute + interceptorのとき

規則は同じ（このリポジトリに実装は無い。attribute × interceptorの型は [`resource-permission-authorization`](./resource-permission-authorization.md)）。interceptorは認証だけを行い、`#[NoHttpCache]` はResourceのクラスに置く:

```php
#[NoHttpCache]
#[Guard]
class Index extends ResourceObject
```

testの `isGuarded()` は「コンストラクタ引数の型」の代わりに「クラスまたはmethodがそのattributeを持つ」で判定する。

## Naming

| 役割 | 命名 | 例 |
|---|---|---|
| 個人向け応答の宣言 | `#[NoHttpCache]`（`TARGET_CLASS`） | `Page/Admin/*` の5クラス |
| guardとみなす型 | test の `GUARD_TYPES` | `AdminGuard`, `AdminUserInterface`, `MemberGuard` |
| 並べてはならない宣言 | test の `SHARED_CACHE_ATTRIBUTES` | `Cacheable`, `CacheableResponse`, `DonutCache`, `HttpCache` |
| 網羅のtest | `Guarded<Concern>Test` | `GuardedResourceCacheTest` |

> 命名規則の全容は [conventions.md](../docs/conventions.md#3-naming) を参照。

## 着手前チェック（Before）

- [ ] ユーザーごとに答えが変わるResourceを、guardの注入（または認証のattribute）で見分けられる形にしたか。
- [ ] そのResourceのクラスに `#[NoHttpCache]` を付け、`#[Cacheable]` / `#[CacheableResponse]` / `#[DonutCache]` / `#[HttpCache]` を付けないと決めたか。
- [ ] 付け忘れをtestで拾うと決めたか — 新しいguardの型を足したら `GUARD_TYPES` にも足す。

## Source

- [`src/Resource/Page/Admin/Index.php`](../src/Resource/Page/Admin/Index.php)
- [`src/Resource/Page/Admin/Article.php`](../src/Resource/Page/Admin/Article.php)
- [`src/Resource/Page/Admin/ArticleConfirm.php`](../src/Resource/Page/Admin/ArticleConfirm.php)
- [`src/Resource/Page/Admin/ArticleDelete.php`](../src/Resource/Page/Admin/ArticleDelete.php)
- [`src/Resource/Page/Admin/ArticleList.php`](../src/Resource/Page/Admin/ArticleList.php)
- [`src/Service/Auth/AdminGuard.php`](../src/Service/Auth/AdminGuard.php)

## Tests

- [`tests/Resource/Page/Admin/GuardedResourceCacheTest.php`](../tests/Resource/Page/Admin/GuardedResourceCacheTest.php)

## Key points

guardは、cacheが別のユーザーの応答を返すことを止めない。守ったResourceはクラスに `#[NoHttpCache]` を宣言し、200のGETの応答に `private, no-store, no-cache, must-revalidate` を持たせる。宣言はguardの実装（注入 / interceptor）に依らずResourceのクラスに置き、testがreflectionで「guardを持つResourceは全て宣言を持ち、保存・共有の宣言を持たない」を検査する。

## Do not

- 守ったResourceに `#[Cacheable]` / `#[CacheableResponse]` / `#[DonutCache]` / `#[HttpCache]` を付けない — `#[NoHttpCache]` が決めるのはHTTPの `Cache-Control` で、application cacheの保存を止める宣言ではない。並べても安全にならない。
- 保存される親に、守ったResourceを `#[Embed]` しない — 親の保存は子の本文を含み、次のrequestは子のguardを通らずに受け取る。子の `#[NoHttpCache]` は親に伝わらない。この kata のtestは埋め込みを検査しない。
- 宣言の付け忘れをlibraryに期待しない — 付いていないResourceは何も言わずに動く。網羅はapplicationのtestで保証する。
- 200のGET以外の応答に同じheaderを期待しない — `#[NoHttpCache]` が束縛するのは `onGet` で、headerが付くのは `code` が200のときだけ。403 / 404 やPOSTの応答には付かない。
- `Set-Cookie` やPHP既定の `no-store` を宣言の代わりにしない（→ [`session-cookie-hardening`](./session-cookie-hardening.md)）。

## マスター確認（After）

- [ ] guardを持つ全Resourceが `#[NoHttpCache]` を持つことを `GuardedResourceCacheTest.php` 相当で green。
- [ ] 守ったResourceから `#[NoHttpCache]` を外すとそのtestが red になることを確かめた。
- [ ] 守ったResourceの200のGETが `Cache-Control: private, no-store, no-cache, must-revalidate` を返すことを同じtestで green。

## See also

- [`admin-auth-boundary`](./admin-auth-boundary.md) — この kata が前提にするguard（`AdminGuard`）と401 / 403の分離
- [`session-cookie-hardening`](./session-cookie-hardening.md) — shared HTTP cacheとsession cookie付きrequestのbypass
- [`csrf-same-origin-protection`](./csrf-same-origin-protection.md) — user依存の描画を持つPageに `#[CacheableResponse]` を付けない理由
- [`resource-permission-authorization`](./resource-permission-authorization.md) — attribute + interceptorで認可する型。cacheの宣言は同じくクラスに置く
- [`cacheable-response`](./cacheable-response.md) — 公開Resourceの応答を保存する側
