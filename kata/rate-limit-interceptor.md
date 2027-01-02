# `rate-limit-interceptor`

**`#[RateLimiter]`×interceptorで試行回数を制限する** · [← 索引に戻る](../index.md)

- **Category:** External reference（外部参照実装の型）
- **Status:** `external`
- **Aliases:** rate limit, throttling, #[RateLimiter], 429, Too Many Requests, brute force, レート制限, スロットリング, 総当たり対策, アカウントロック
- **Manual:** https://bearsunday.github.io/manuals/1.0/en/aop.html （AOPの一次資料）
- **Reference:** [apple-x-co/bear-app](https://github.com/apple-x-co/bear-app) — `source/app/src/Annotation/RateLimiter.php`, `source/app/src/Interceptor/Throttling.php`, `source/app/ddd/core/src/Domain/Throttle/`
- **Use when:** ログインや公開write APIへの試行回数をURI×IP単位で制限し、超過を429で拒否したい。
- **近いKata:** [`csrf-same-origin-protection`](./csrf-same-origin-protection.md)（attribute × interceptor × AOP bindの実装形はこれを流用）

## 例

参照実装は外部リポジトリ [apple-x-co/bear-app](https://github.com/apple-x-co/bear-app) にある（`source/app/src/Annotation/RateLimiter.php`、`source/app/src/Interceptor/Throttling.php`、`source/app/ddd/core/src/Domain/Throttle/`）。同リポジトリに `LICENSE` は無く、`source/app/composer.json` の `license` は `proprietary` なので**コードはコピーしない** — attribute × interceptor の構成・命名・責務分割という「型」を読み取り、自プロジェクトで再実装する。

実装する形: `limit` / `interval` を引数に持つ `#[RateLimiter]` attributeをwrite methodに付与し、AOP bindしたinterceptorが `getAnnotation()` でポリシーを読む。interceptorはURI×IPから制限キー（例: `sha1($uri . '|' . $remoteIp)`）を作り（`$uri` はscheme・host・pathまで。`(string) $ro->uri` はPOSTの入力も含み、passwordを変えるたびに別のキーになる）、カウント・判定はdomain service（`ThrottlingHandlerInterface` 相当）に委譲して自身は調停のみを行う。判定の前に `countUp()` で数え、上限を超えたらcode 429の `BadRequestException` を投げ、超えなければ `proceed()`。先に判定すると、同時に来た要求がどれも判定を通り抜ける。加算と、加算後の値による判定は1つの原子的な操作にする — 値を読んで1を足して書き戻すと、同時の要求を数え落とす。加算だけを原子的にして値を別に読むと、ほかの要求の分や期間のリセットが間に入り、自分の回数で判定できない。attribute × interceptor × AOP bindの組み立ては [`csrf-same-origin-protection`](./csrf-same-origin-protection.md) の実装形を流用する。AOPの一次資料は[公式マニュアル](https://bearsunday.github.io/manuals/1.0/en/aop.html)。

## Naming

attribute → interceptor → domain service の対応（bear-appの命名）:

| 役割 | 命名 |
|---|---|
| Policyを持つattribute（`TARGET_METHOD`） | `RateLimiter`（`limit` / `interval` が引数） |
| Interceptor | `Throttling` |
| カウント・判定のdomain service | `ThrottlingHandlerInterface` |

このリポジトリの流儀（[`csrf-same-origin-protection`](./csrf-same-origin-protection.md) の `<Attribute名>Interceptor`）に合わせるなら、interceptorは `RateLimiterInterceptor` になる。

> 命名規則の全容は [conventions.md](../docs/conventions.md#3-naming) を参照。

## 着手前チェック（Before）

- ポリシー（`limit` / `interval`）はattribute引数に持たせ、interceptorは `getAnnotation()` で読む。
- [ ] 制限キーの単位（例: `sha1($uri . '|' . $remoteIp)`、`$uri` はpathまで）とカウンタの保存先（DB/cache）を決めたか。
- カウント・判定はdomain service（`ThrottlingHandlerInterface` 相当）に委譲し、interceptorは調停のみにする。

## Key points

`#[RateLimiter(limit: 10, interval: '30 minutes')]` をwrite methodに付与。interceptorは判定の前に `countUp()` で数え（加算と判定は1つの原子的な操作）、超過ならcode 429の `BadRequestException`、通過なら `proceed()`。intervalはPHPのrelative format文字列。ログイン失敗の恒久ロック（account lock）も同じThrottle domainの応用。

## Do not

- `X-Forwarded-For` を無検証で信頼しない — 信頼できるproxy配下でのみ使用し、それ以外は `REMOTE_ADDR` を使う。偽装可能なヘッダを制限キーのIPに使うと、rate limitは実質無効化される。

## マスター確認（After）

- [ ] 上限超過で429、interval経過後に回復することを自プロジェクトのtestでpinしてgreen。

## See also

- [`csrf-same-origin-protection`](./csrf-same-origin-protection.md) — attribute × interceptor × AOP bindの実装形（この型の流用元）
- [`aop-validation-valid`](./aop-validation-valid.md) — attribute + interceptorでmethodにgateを掛ける同型（validation）
- [`resource-permission-authorization`](./resource-permission-authorization.md) — 同じexternal参照の認可gate（403）
- [`error-status-mapping`](./error-status-mapping.md) — 例外→ステータスコードの対応付け（429の返し方の型）
- [`admin-session-login`](./admin-session-login.md) — レート制限が守る代表的対象（ログイン試行）
