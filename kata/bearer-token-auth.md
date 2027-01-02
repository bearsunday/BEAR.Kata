# `bearer-token-auth`

**外の発行者のアクセストークン（JWT）を確かめて `UserInterface` に写す** · [← 索引に戻る](../index.md)

- **Category:** Resource / API
- **Status:** `showcase`
- **Aliases:** bearer token, access token, JWT, JWS, RS256, Authorization header, WWW-Authenticate, invalid_token, resource server, API authentication, machine to machine, TokenVerifier, TokenUserProvider, TokenModule, lcobucci/jwt, トークン認証, アクセストークン, API認証, JWT検証, 401, 403
- **Manual:** https://bearsunday.github.io/manuals/1.0/ja/security.html
- **Use when:** ブラウザではなく相手のシステムがAPIを呼ぶ。トークンは外の発行者（認可サーバー）が出し、アプリは確かめるだけにしたい。

ブラウザで人がログインするなら [`admin-session-login`](./admin-session-login.md) か [`social-login`](./social-login.md)。

| | `admin-session-login` | `bearer-token-auth` |
|---|---|---|
| 呼ぶもの | ブラウザ | 相手のシステム |
| 利用者の出どころ | session | 要求ごとの `Authorization: Bearer` |
| アプリが持つ秘密 | OAuthのclient secret | なし。発行者の公開鍵だけ |
| 選び方 | 既定 | コンテキスト `token-hal-app` |

## 例

### 利用者の出どころだけを差し替える

Resourceとguardは `UserInterface` しか知らない（[`admin-auth-boundary`](./admin-auth-boundary.md)）。sessionから読むか、トークンから読むかはコンテキストが決める。`TokenModule` を重ねても、Resourceは1行も変わらない:

```php
final class TokenModule extends AbstractModule
{
    #[Override]
    protected function configure(): void
    {
        $this->bind(BearerTokenInterface::class)->to(ServerBearerToken::class);
        $this->bind(TokenVerifier::class)->toProvider(TokenVerifierProvider::class);
        $this->bind(UserInterface::class)->toProvider(TokenUserProvider::class);
        $this->bind(AuthChallengeInterface::class)->to(BearerAuthChallenge::class);
    }
}
```

利用者と時計は1つの要求のものなので、`UserInterface` も `TokenVerifier` もsingletonにしない。長く動くサーバーでは、前の要求の利用者と時刻が残る。

### 4つの場合と応答

| 要求 | `UserInterface` | 応答 |
|---|---|---|
| トークンが無い | `Visitor` | guardのあるResourceだけ401、`WWW-Authenticate: Bearer` |
| 壊れた・期限切れ・別の宛先など | 作らずに `InvalidTokenException` | 401、`WWW-Authenticate: Bearer error="invalid_token"` |
| 正しいが、登録の無い利用者 | 作らずに `ForbiddenException` | 403 |
| 正しく、登録もある | `AdminUser` | Resourceの応答 |

```php
public function get(): UserInterface
{
    $token = $this->bearer->value();
    if ($token === null) {
        return new Visitor();
    }

    $subject = $this->verifier->subject($token);
    $identity = $this->authIdentity->byProviderSubject(self::PROVIDER, $subject);
    if ($identity === null) {
        throw new ForbiddenException('No account is registered for this access token.');
    }

    return new AdminUser($subject, $identity->email, $identity->name, $identity->authorId);
}
```

- **無いのは `Visitor`、壊れているのは例外。** 壊れたトークンを `Visitor` に落とすと、呼ぶ側には「トークンが要る」と見え、送ったトークンが悪いことが分からない。
- **登録の無い利用者は403。** 誰であるかは確かめられている。401を返すと、呼ぶ側はトークンを取り直して同じ要求を繰り返す。
- **`UserInterface` を注入しないResourceは、トークンを見ない。** 公開のResourceは、壊れたトークンが付いていても答える。

登録は、発行者の `sub` を `auth_identities` の `(provider, subject)` に1行足すこと。`provider` は `token`。トークンの中のemailでは探さない。要求のたびにこの行を読むので、行を消せば、期限前のトークンでもすぐに使えなくなる。

### 何を確かめるか

署名の検証はライブラリ（[lcobucci/jwt](https://github.com/lcobucci/jwt)）に任せ、アプリは何を求めるかだけを組み立てる:

```php
public function get(): TokenVerifier
{
    return new TokenVerifier(
        new JwtFacade(),
        // RS256 is decided here, never by the token's own alg header.
        new SignedWith(new Sha256(), InMemory::base64Encoded($this->env('CMS_TOKEN_PUBLIC_KEY'))),
        new PermissiveValidAt(new RequestClock($this->now), new DateInterval(self::CLOCK_SKEW)),
        new IssuedBy($this->env('CMS_TOKEN_ISSUER')),
        new PermittedFor($this->env('CMS_TOKEN_AUDIENCE')),
        $this->logger,
    );
}
```

| 確かめるもの | 落とすもの |
|---|---|
| `alg` がRS256 | 署名の無い `none`。公開鍵をHMACの鍵に使ったHS256 |
| 署名 | 中身を書き換えたトークン、別の鍵のトークン |
| `iss` | 別の発行者のトークン |
| `aud` | 同じ発行者が、別のAPIのために出したトークン |
| `exp`、`nbf`、`iat` | 期限切れ、まだ使えないもの、`exp` の無いもの |
| `sub` | 利用者を決められないもの |

- **`exp` は必須、`nbf` は任意。** 期限の無いトークンは、漏れると使われ続ける。`nbf` は付けない発行者が多いので、`StrictValidAt`（3つとも必須）ではなく `PermissiveValidAt` にする。
- **時計は注入した `DateTimeInterface`。** lcobucci/jwtは時計をオブジェクトで受け取るので、テストは時刻を決めるだけで期限切れを試せる。
- **発行者との時計のずれを30秒許す。** 許さないと、発行者の時計が少し進んでいるだけで、出たばかりのトークンが「未来に発行された」として落ちる。

### 401はコンテキストの認証方式を名乗る

401の応答には `WWW-Authenticate` が要る（[RFC 9110](https://www.rfc-editor.org/rfc/rfc9110.html#section-11.6.1)）。名乗る方式は利用者の出どころで決まるので、例外ではなく、`TokenModule` が束縛する `BearerAuthChallenge` が持つ。sessionのコンテキストは `NoAuthChallenge` で、何も足さない:

```php
return match (true) {
    $e instanceof InvalidTokenException => [ResponseHeader::WWW_AUTHENTICATE => 'Bearer error="invalid_token"'],
    $e instanceof UnauthenticatedException => [ResponseHeader::WWW_AUTHENTICATE => 'Bearer'],
    default => [],
};
```

トークンを送っていない要求にはエラーコードを付けない（[RFC 6750](https://www.rfc-editor.org/rfc/rfc6750.html#section-3.1)）。

### 理由はログに、応答は1つの文に

どの検査で落ちても応答は同じ文にし、理由はログに残す。発行者や宛先の設定を間違えたときは、ログの `The token was not issued by the given issuers` などで分かる。トークンはどちらにも出さない。壊れたトークンの例外の文には中身の一部が入ることがあるので、`malformed` とだけ書く。引数には `#[SensitiveParameter]` を付け、stack traceにも残さない。

公開鍵として読めない値が設定されているときは401にしない。呼ぶ側の誤りではないので、例外をそのまま通して500にする。

### 公開鍵は環境変数で渡す

PEMは改行を含むので、base64で1行にする:

```bash
CMS_TOKEN_PUBLIC_KEY=$(base64 < public.pem | tr -d '\n')
```

発行者が公開する鍵の一覧（JWKS）は取りに行かない。取りに行くと、鍵の保存、更新の間隔、取れないときの扱いを決めることになる。鍵の交換を発行者が予告する相手なら、環境変数の差し替えで足りる。予告なく替わる発行者を使うときは、`SignedWith` を組み立てるところを、JWKSを読むものに替える。ほかは変わらない。

### 自分のアプリに写すとき

CMSは登録済みの著者に写すので `AdminUser` を返す。取引先が呼ぶアプリなら、`UserInterface` を継いだ `PartnerInterface`（`partnerId()` を持つ）と、それに絞り込む `PartnerGuard` を作り、Providerの最後の2つの段だけを取引先の表に替える。Resourceは取引先のidを引数で受け取らず、`$this->partner->user()->partnerId()` から決める。

トークンだけで呼ぶ書き込みには `#[CsrfToken]` と `#[SameOrigin]` を付けない。CSRFは、ブラウザがcookieを自動で送ることを使う攻撃で、`Authorization: Bearer` は自動では送られない。付けると、CSRFのトークンやOriginを送らない呼ぶ側は403になる。sessionでも呼べるResourceからは外さない。

## Naming

| 役割 | 命名 | 例 |
|---|---|---|
| 要求のトークン | `BearerTokenInterface`（実装 `ServerBearerToken`） | `value()` は無ければ `null` |
| 検証 | `TokenVerifier` | `subject()` は正しいトークンの `sub` |
| 検証の組み立て | `TokenVerifierProvider` | 鍵、発行者、宛先を環境変数から読む |
| 利用者への写し | `TokenUserProvider` | `CurrentUserProvider` の代わり |
| 401が名乗る方式 | `AuthChallengeInterface` | `NoAuthChallenge` / `BearerAuthChallenge` |
| 束縛 | `TokenModule` | コンテキスト `token-hal-app` |

> 命名規則の全容は [conventions.md](../docs/conventions.md#3-naming) を参照。

## 着手前チェック（Before）

- [ ] 呼ぶのは相手のシステムか、ブラウザか。ブラウザなら [`admin-session-login`](./admin-session-login.md) を使う。
- [ ] 発行者の `iss`、このAPIを指す `aud`、署名のアルゴリズムを、発行者の資料で確かめたか。RS256でなければ `TokenVerifierProvider` の `Sha256` を替える。
- [ ] `sub` を、自分のアプリのどの表の誰に写すか。登録は誰がするか。
- guardは [`admin-auth-boundary`](./admin-auth-boundary.md) の形のまま使い、Resourceにトークンを渡さない。
- 守ったResourceには `#[NoHttpCache]` を付ける（[`guarded-resource-no-http-cache`](./guarded-resource-no-http-cache.md)）。

## Source

- [`src/Module/TokenModule.php`](../src/Module/TokenModule.php)
- [`src/Provider/TokenUserProvider.php`](../src/Provider/TokenUserProvider.php) / [`TokenVerifierProvider.php`](../src/Provider/TokenVerifierProvider.php)
- [`src/Service/TokenAuth/TokenVerifier.php`](../src/Service/TokenAuth/TokenVerifier.php) / [`RequestClock.php`](../src/Service/TokenAuth/RequestClock.php)
- [`src/Service/TokenAuth/BearerTokenInterface.php`](../src/Service/TokenAuth/BearerTokenInterface.php) / [`ServerBearerToken.php`](../src/Service/TokenAuth/ServerBearerToken.php)
- [`src/Provide/Error/AuthChallengeInterface.php`](../src/Provide/Error/AuthChallengeInterface.php) / [`BearerAuthChallenge.php`](../src/Provide/Error/BearerAuthChallenge.php) / [`NoAuthChallenge.php`](../src/Provide/Error/NoAuthChallenge.php)
- [`src/Exception/InvalidTokenException.php`](../src/Exception/InvalidTokenException.php) / [`MissingTokenConfigurationException.php`](../src/Exception/MissingTokenConfigurationException.php)

## Tests

- [`tests/Provider/TokenVerifierProviderTest.php`](../tests/Provider/TokenVerifierProviderTest.php) — 改ざん、`alg` の取り違え、期限、発行者、宛先、設定の誤り。ログにトークンが出ないこと
- [`tests/Resource/Page/Admin/TokenAuthTest.php`](../tests/Resource/Page/Admin/TokenAuthTest.php) — 4つの場合の応答。管理画面のResourceをそのまま使う
- [`tests/Service/TokenAuth/ServerBearerTokenTest.php`](../tests/Service/TokenAuth/ServerBearerTokenTest.php) — `Authorization` ヘッダの読み取り
- [`tests/Fake/FakeTokenIssuer.php`](../tests/Fake/FakeTokenIssuer.php) — 発行者のFake。鍵はテストのたびに作り、検証と同じライブラリを使わずに署名する

## Key points

利用者の出どころはコンテキストが決め、Resourceとguardは変えない。トークンが無ければ `Visitor`、壊れていれば401、正しいが登録が無ければ403。アルゴリズム、発行者、宛先はアプリが決め、トークンの言い分では選ばない。`exp` を必須にし、時計は注入する。落ちた理由はログにだけ書き、トークンはどこにも出さない。

## Do not

- 壊れたトークンを `Visitor` にしない — 呼ぶ側が原因を知る手がかりが消える。
- トークンのヘッダの `alg` で検証の方法を選ばない — 公開鍵は誰でも手に入るので、それをHMACの鍵にしたトークンを誰でも作れる。
- `aud` の検査を省かない — 同じ発行者を使う別のAPIに渡されたトークンで、このAPIを呼べる。
- ID tokenを受け取らない — ログインしたアプリに宛てたもので、APIを呼ぶためのものではない。`CMS_TOKEN_AUDIENCE` にclient idを入れず、APIの識別子を入れる。
- URLの `?access_token=` から読まない — アクセスログやRefererに残る。
- 守ったResourceを、守っていないResourceに `#[Embed]` しない — 埋め込む先を組み立てる途中の例外は `EmbedException` に包まれ、401や403ではなく500になる。埋め込む側も守れば、先に正しい応答を返す。
- ApacheでCGIやPHP-FPMを使うときに、そのまま置かない — `Authorization` ヘッダはPHPに渡されず、正しいトークンでも401になる。`CGIPassAuth On` を書く。

## マスター確認（After）

- [ ] 正しいトークンで200、無しで401と `Bearer`、壊れたトークンで401と `invalid_token`、登録の無い利用者で403 — `TokenAuthTest` 相当で green。
- [ ] 改ざん、`alg` の取り違え（`none` とHS256）、期限切れ、`exp` 無し、別の発行者、別の宛先がどれも落ちる — `TokenVerifierProviderTest` 相当で green。
- [ ] ログにも応答にもトークンが出ない — 同じ2つのテストで green。
- [ ] sessionのコンテキストのログインのテストが、変えずに green。
- [ ] `grep -rn "Lcobucci" src/Resource src/Service/Auth` が0件。

## See also

- [`admin-auth-boundary`](./admin-auth-boundary.md) — `UserInterface`、`Visitor`、guardの型
- [`admin-session-login`](./admin-session-login.md) — ブラウザの利用者をsessionで決めるログイン
- [`error-status-mapping`](./error-status-mapping.md) — 例外から401と403への変換と、応答の組み立て
- [`guarded-resource-no-http-cache`](./guarded-resource-no-http-cache.md) — 利用者ごとの応答を保存させない
- [`resource-permission-authorization`](./resource-permission-authorization.md) — 利用者が決まったあとの、操作ごとの権限
- [`rate-limit-interceptor`](./rate-limit-interceptor.md) — 呼ぶ回数の制限
- [`signed-url-verification`](./signed-url-verification.md) — アプリが自分で出す、期限つきのリンク
