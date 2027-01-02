# `admin-session-login`

**セッションOAuthログインフロー（login → callback → logout）** · [← 索引に戻る](../index.md)

- **Category:** HTML / Page
- **Status:** `showcase`
- **Aliases:** session login, OAuth callback, login flow, state parameter, identity mapping, AuthSessionInterface, AuthorIdentityResolver, ログイン, セッション認証, コールバック
- **Manual:** https://bearsunday.github.io/manuals/1.0/en/security.html
- **Use when:** OAuth providerでログインし、session-backedな管理画面ユーザーを確立したい。

## 例

### Login

state発行 → 302 で provider の authorization URL へ:

```php
public function onGet(): static
{
    $state = $this->session->issueState();
    $this->code = 302;
    $this->headers['Location'] = $this->auth->getAuthorizationUrl($state);
    $this->body = [];

    return $this;
}
```

### Callback

state検証失敗/認証失敗は401（provider内部を漏らさない）、author未解決は403、成功で `login()` → 303:

```php
public function onGet(string $code = '', string $state = ''): static
{
    if ($code === '' || ! $this->session->consumeState($state)) {
        $this->code = Code::UNAUTHORIZED;
        $this->body = ['message' => 'Authentication failed'];

        return $this;
    }

    try {
        $user = $this->auth->authenticate($code, $state);
    } catch (Throwable) {
        $this->code = Code::UNAUTHORIZED;
        $this->body = ['message' => 'Authentication failed'];

        return $this;
    }

    $authorId = $this->identity->resolveAuthorId($user);
    if ($authorId === null) {
        $this->code = Code::FORBIDDEN;
        $this->body = ['message' => 'Forbidden'];

        return $this;
    }

    $this->session->login($user, $authorId);
    $this->code = 303;
    $this->headers['Location'] = '/admin/index';
    $this->body = [];

    return $this;
}
```

### Logout

GETは405、POSTは `#[SameOrigin]` + `#[CsrfToken]` で守って303:

```php
public function onGet(): static
{
    $this->code = 405;
    $this->body = ['message' => 'Method not allowed'];

    return $this;
}

#[SameOrigin]
#[CsrfToken]
public function onPost(): static
{
    $this->session->logout();
    $this->code = 303;
    $this->headers['Location'] = '/';
    $this->body = [];

    return $this;
}
```

### State（one-time消費）

`issueState()` が発行し、`consumeState()` は取り出しと同時に破棄して `hash_equals` で比較する:

```php
public function issueState(): string
{
    $this->session->start();
    $state = bin2hex(random_bytes(16));
    $_SESSION[self::STATE] = $state;

    return $state;
}

public function consumeState(string $state): bool
{
    $this->session->start();
    $expected = $_SESSION[self::STATE] ?? null;
    unset($_SESSION[self::STATE]);

    return is_string($expected) && hash_equals($expected, $state);
}
```

### login / logout（session の確立と破棄）

認証状態が変わる 2 箇所は順序が型 — `login()` は session id を回してから user を書く。`logout()` は回さず、user を外し token を捨てて cookie を失効させ、session を破棄する。回転・破棄の中身は [`session-cookie-hardening`](./session-cookie-hardening.md):

```php
public function login(AuthenticatedUser $user, int $authorId): void
{
    $this->session->start();
    $this->session->rotate();
    $_SESSION[self::USER] = [
        'id' => $user->id,
        'email' => $user->email,
        'name' => $user->name,
        'authorId' => $authorId,
    ];
}

public function logout(): void
{
    $this->session->start();
    unset($_SESSION[self::USER], $_SESSION[self::STATE]);
    $this->session->destroy();   // token の clear() → cookie 失効 → session_destroy()
}
```

### Identity mapping

恒久キーは `(provider, subject)`。未マッピングで、providerがemailを保証しているとき（`emailTrusted`）だけemailでauthorを引き、mappingを1回だけ `add` する。unique制約違反（並行ログイン）は既存mappingを読み直して吸収する:

```php
public function resolveAuthorId(AuthenticatedUser $user): int|null
{
    $identity = $this->identity->byProviderSubject($user->provider, $user->subject);
    if ($identity !== null) {
        return $identity->authorId;
    }

    $author = $user->emailTrusted ? $this->author->byEmail($user->email) : null;
    if ($author === null) {
        return null;
    }

    try {
        $this->identityCmd->add($user->provider, $user->subject, $author->id, $user->email, $user->name);
    } catch (PdoPerformException $e) {
        if (! $this->isUniqueIdentityViolation($e)) {
            throw $e;
        }

        $identity = $this->identity->byProviderSubject($user->provider, $user->subject);
        if ($identity !== null) {
            return $identity->authorId;
        }

        throw $e;
    }

    return $author->id;
}
```

## Naming

login / callback / logout は別Page Resourceに分け、URLと1対1にする（`page://self/admin/login` 等）。identityのRead/Writeはinterfaceを分ける:

| 役割 | 名前 | 例 |
|---|---|---|
| Session境界 | `AuthSessionInterface`（実装 `NativeAuthSession`） | `issueState()` / `consumeState()` / `login()` / `logout()` |
| Identity read | `by<NaturalKey>` | `AuthIdentityQueryInterface::byProviderSubject()`, `AuthorQueryInterface::byEmail()` |
| Identity write | 動詞 `add` | `AuthIdentityCommandInterface::add()` ↔ `auth_identity_add.sql` |

> 命名規則の全容は [conventions.md](../docs/conventions.md#3-naming) を参照。

## 着手前チェック（Before）

- login（state発行→302）/ callback（state検証→token交換→session確立）/ logout（user を外し、cookie を失効させて session を破棄する）を別Page Resourceに分ける。
- CSRF/replay対策として `issueState()` → `consumeState()`（one-time消費 + `hash_equals` 比較）のstate検証を入れる。
- 外部identityを `(provider, subject) → authorId` でマッピングし、emailはproviderが保証しているときの初回ログインのfallbackのみ。
- logoutはGETでなくPOST（`#[SameOrigin]` + `#[CsrfToken]`）にする。
- `login()` は session id を回してから user を書き、`logout()` は回さずに session と cookie を捨てる（中身は [`session-cookie-hardening`](./session-cookie-hardening.md)）。

## Source

- [`src/Resource/Page/Admin/Login.php`](../src/Resource/Page/Admin/Login.php)
- [`src/Resource/Page/Admin/Callback.php`](../src/Resource/Page/Admin/Callback.php)
- [`src/Resource/Page/Admin/Logout.php`](../src/Resource/Page/Admin/Logout.php)
- [`src/Service/Auth/NativeAuthSession.php`](../src/Service/Auth/NativeAuthSession.php) / [`PhpSession.php`](../src/Service/Auth/PhpSession.php)
- [`src/Service/Auth/AuthorIdentityResolver.php`](../src/Service/Auth/AuthorIdentityResolver.php)

## Tests

- [`tests/Resource/Page/Admin/LoginTest.php`](../tests/Resource/Page/Admin/LoginTest.php)
- [`tests/Resource/Page/Admin/CallbackEmailTrustTest.php`](../tests/Resource/Page/Admin/CallbackEmailTrustTest.php) — 初回ログインで、providerが保証しないemailでは著者と結び付かない
- [`tests/Service/Auth/AuthorIdentityResolverTest.php`](../tests/Service/Auth/AuthorIdentityResolverTest.php)
- [`tests/Service/Auth/NativeAuthSessionTest.php`](../tests/Service/Auth/NativeAuthSessionTest.php) — login での session id 再生成、logout での session 破棄と cookie 失効、両方での token 破棄

## Key points

Loginは `issueState()` → 302（authorization URL）。Callbackはstate検証失敗/認証失敗で401（provider内部を漏らさない）、author未解決は403、成功で `session->login()` → 303 `/admin/index`。identity mappingは初回のみ `auth_identity_add` され、同一subjectの再ログインで重複作成しない。LogoutはGET=405、POST=303。`login()` は `session_regenerate_id(true)` と CSRF token の `clear()` を済ませてから user を書き、`logout()` は token を `clear()` して cookie を失効させ `session_destroy()` する — 認証前の id と token を持ち越さず、sign out 後に cookie も残さない。

## Do not

- emailを恒久的なアカウントキーにしない — 恒久キーは `(provider, subject)`。emailはprovider側で変更・再割当されうるため、初回ログインでauthorを引き当てるfallbackにだけ使う。
- 保証のないemailで既存のauthorを引かない — 他人のemailを名乗るだけで、その人としてログインできる。Googleは `GoogleUser::isEmailTrustworthy()`（`@gmail.com` か、確認済みのWorkspaceのaddress）、Auth0は `email_verified` で判定する。
- 開発やデモのためのログイン（決まった人を選ぶだけで通るもの）を環境変数で切り替えない — 環境変数はどのコンテキストでも効くので、本番で立てると誰でもログインできる。`fake-` か `dev-` のコンテキストのモジュールで束縛する（このリポジトリは `src/Module/FakeModule.php` で、決まった管理者のセッションを束縛する）。

## マスター確認（After）

- [ ] login→callbackの正常系で303が返り、admin pageが200になる。
- [ ] 同一subjectの再ログインでidentity mappingが重複作成されないことを `LoginTest.php` 相当で green。
- [ ] identity mappingの無い初回ログインで、providerが保証しないemailは403になり、mappingが作られないことを `CallbackEmailTrustTest.php` 相当で green。

## See also

- [`social-login`](./social-login.md) — 誰でも登録できる会員ログイン
- [`bearer-token-auth`](./bearer-token-auth.md) — 相手のシステムがトークンで呼ぶAPI
- [`admin-auth-boundary`](./admin-auth-boundary.md) — 確立したsessionを型付きユーザー境界で検査する側
- [`auth-oauth-flow`](./auth-oauth-flow.md) — OAuth認証フローをResourceで示す（App側）
- [`csrf-same-origin-protection`](./csrf-same-origin-protection.md) — logout POSTを守る `#[SameOrigin]` + `#[CsrfToken]` のbind
- [`session-cookie-hardening`](./session-cookie-hardening.md) — この flow が確立する session の cookie 属性、`login()` の回転、`logout()` の破棄
- [`admin-prg-form`](./admin-prg-form.md) — POST → 303 リダイレクトのPRG（admin form側）
- [`db-read-by-natural-key`](./db-read-by-natural-key.md) — `byProviderSubject` / `byEmail` の自然キー読み
- [`page-resource-test`](./page-resource-test.md) — Page Resourceのテストの型（`LoginTest` の土台）
