# `social-login`

**GoogleやFacebookのアカウントで、誰でも会員登録とログインができる** · [← 索引に戻る](../index.md)

- **Category:** HTML / Page
- **Status:** `showcase`
- **Aliases:** social login, social signup, Sign in with Google, Google login, Facebook login, LINE login, GitHub login, X login, Sign in with Apple, OpenID Connect, account linking, member registration, SocialProvider, SocialClientInterface, MemberRegistrar, ソーシャルログイン, 会員登録, 新規登録, アカウント連携, Googleでログイン
- **Manual:** https://bearsunday.github.io/manuals/1.0/ja/security.html
- **Use when:** 初めての人もソーシャルアカウントで登録して使い始められるようにしたい。ログイン画面に複数のサービスを並べたい。

登録済みの人だけを通す管理画面のログインは [`admin-session-login`](./admin-session-login.md)。

| | `admin-session-login` | `social-login` |
|---|---|---|
| 使う人 | 登録済みの著者 | 誰でも。初回に会員を作る |
| サービス | 環境変数で1つ選ぶ | 並べて、利用者が選ぶ |
| email | 初回だけ、既存の著者を探すのに使う | 受け取らない |

## 例

### 流れ

| | Resource | すること |
|---|---|---|
| 1 | `GET /login` | 設定済みのサービスのボタンを並べる |
| 2 | `POST /login` | stateを発行し、選ばれたサービスへ303 |
| 3 | `GET /login-callback` | stateを確かめ、codeを本人の情報に換え、会員としてログインさせて `/account` へ303 |
| 4 | `POST /account` | ログイン中の会員に、別のサービスを追加する。2と同じ手順で始まり、3に戻る |
| | `GET app://self/account` | ログイン中の会員の名前と、追加済みのサービス。`/account` はこれを読む |
| 5 | `POST /logout` | sessionを破棄する。同じブラウザの管理画面のログインも終わる |

### 本人の情報にemailを入れない

会員に結び付ける鍵は `(provider, subject)` だけ。型にemailが無いので、emailの一致で既存の会員に結び付けるコードは書けない:

```php
/** Who the provider says the person is. `$subject` never changes; `$name` may be empty. */
final readonly class SocialIdentity
{
    public function __construct(
        public SocialProvider $provider,
        public string $subject,
        public string $name,
    ) {
    }
}
```

emailが要るアプリ（通知を送るなど）は、会員のプロフィールとして別に受け取り、確認する。ログインの鍵にはしない。

### 初回は会員を作り、2回目からは見つける

会員とidentityは1つのトランザクションで書く。`#[Transactional]` が効くように、`MemberRegistrar` は `final` にせず、`register()` は `public` にする。同じ人の初回ログインが同時に2つ来ても、`(provider, subject)` の主キーが片方を止める。止められた側は、先に登録された会員を読み直す:

```php
public function signIn(SocialIdentity $identity): Member
{
    $member = $this->owner($identity);
    if ($member !== null) {
        return $member;
    }

    try {
        return $this->register($identity);
    } catch (RollbackException $e) {
        // Two first logins at once: the primary key let only one through.
        return $this->owner($identity) ?? throw $e;
    }
}
```

会員には自然キーが無いので、idはアプリが作る（`bin2hex(random_bytes(16))`）。書いたあとの読み直しにも同じidを使う。

`subject` は大文字と小文字を区別する。MySQLの既定の照合順序は区別しないので、[migration](../var/db/migrations/Version20260425000009.php) で `utf8mb4_bin` を指定する。

### stateに「何のためのログインか」を結び付ける

sessionには、stateと一緒に、選んだサービス、「誰に追加するか」、PKCEのverifierを置く。callbackはURLのパラメータからではなく、このsessionからサービスを知る:

```php
/** `$linkTo` is the member who adds the provider, or null for a login. */
final readonly class LoginAttempt
{
    public function __construct(
        public SocialProvider $provider,
        public string|null $linkTo,
        public string $codeVerifier,
    ) {
    }

    public static function start(SocialProvider $provider, string|null $linkTo): self
    {
        return new self($provider, $linkTo, bin2hex(random_bytes(32)));
    }
}
```

`consumeState()` は1回しか使えない。

サービスへ送るURLに載せるのはverifierのハッシュだけで、verifierそのものはcodeと一緒にサーバーから送る。サービスは、codeを求めたのと同じsessionから来たかを確かめられる。盗んだcodeを自分のsessionのcallbackに差し込んでも、その人としてログインできない（[RFC 9700](https://www.rfc-editor.org/rfc/rfc9700.html#section-2.1.1) は、秘密を持つサーバーにもPKCEを推奨している）。

### サービスの追加は本人だけができる

ログイン中の会員が `POST /account` から始めたときだけ結び付ける。callbackでは、始めた会員が今もログインしているかを確かめる。追加の途中でログアウトして別の人がログインしても、前の人の会員に結び付かない。すでに別の会員のものなら409で、移さない:

```php
if ($attempt->linkTo !== null && $attempt->linkTo !== $this->session->memberId()) {
    return $this->refuse(Code::UNAUTHORIZED, 'Log in again to add an account.');
}

// ... サービスに本人を確かめる

if ($attempt->linkTo === null) {
    $this->session->login($this->registrar->signIn($identity)->id);
} elseif (! $this->registrar->link($attempt->linkTo, $identity)) {
    return $this->refuse(StatusCode::CONFLICT, 'That account already belongs to another member.');
}
```

始める側は、GETのリンクではなく `#[SameOrigin]` + `#[CsrfToken]` を付けたPOSTにする。GETだと、よそのページがログイン中の会員に攻撃者のアカウントを追加させる足がかりになる。

### 会員の情報はAppに置き、本人だけに返す

`app://self/account` は会員のidを引数に取らず、sessionから決める。JSON APIから他人のidを渡されても、その人の情報は返らない。ページが自分で足すのは、フォームに出す「追加できるサービス」だけ（[Page reads App](../docs/conventions.md#reachability--page-reads-app)）:

```php
$account = $this->resource->get('app://self/account')->body;

return $account + [
    'linkable' => array_values(array_filter(
        $this->clients->providers(),
        static fn (SocialProvider $provider): bool => ! in_array($provider, $account['linked'], true),
    )),
];
```

`#[Embed]` で映さないのは、未ログインの例外が `EmbedException` に包まれ、401にならないため。

### サービスの違いは設定で表す

GoogleとFacebookは同じクラス `OAuthSocialClient` で動く。違うのはURL、scope、本人を表す項目の名前だけ（[`SocialClientsProvider`](../src/Provider/SocialClientsProvider.php)）:

```php
SocialProvider::Google => [
    'urlAuthorize' => 'https://accounts.google.com/o/oauth2/v2/auth',
    'urlAccessToken' => 'https://oauth2.googleapis.com/token',
    'urlResourceOwnerDetails' => 'https://openidconnect.googleapis.com/v1/userinfo',
    'scopes' => 'openid profile',
],
SocialProvider::Facebook => [
    'urlAuthorize' => 'https://www.facebook.com/v27.0/dialog/oauth',
    'urlAccessToken' => 'https://graph.facebook.com/v27.0/oauth/access_token',
    'urlResourceOwnerDetails' => 'https://graph.facebook.com/v27.0/me?fields=id,name',
    'scopes' => 'public_profile',
],
```

戻り先のURLは全サービスで共通で、`SOCIAL_LOGIN_REDIRECT_URI` に置く。空ならどのサービスも出ない。そのうえで、`<PROVIDER>_CLIENT_ID` と `<PROVIDER>_CLIENT_SECRET` がそろったサービスだけがログイン画面に出る。`GOOGLE_CLIENT_ID` は管理画面のログインと共用なので、Googleの管理画面には両方のコールバックURLを登録する。

FacebookのURLには版（`v27.0`）が入る。版には期限があるので、[変更履歴](https://developers.facebook.com/docs/graph-api/changelog)を見て上げる。

PKCEはどちらのサービスにも送る。ただしFacebookの[公式の説明](https://developers.facebook.com/documentation/facebook-login/guides/advanced/oidc-token)は `openid` を使うログイン向けで、「テスト中」とある。`public_profile` だけのログインでverifierが検証されるかは確かめていない。

### ほかのサービスを足すとき

ここから先はこのリポジトリに実装が無い。各サービスの公式資料で確かめた違いだけを書く。

| サービス | URL（認可 / token / 本人の情報） | scope | 本人を表す項目 | 要る作業 |
|---|---|---|---|---|
| LINE | `https://access.line.me/oauth2/v2.1/authorize` / `https://api.line.me/oauth2/v2.1/token` / `https://api.line.me/oauth2/v2.1/userinfo` | `openid profile` | `sub` | 設定だけ |
| GitHub | `https://github.com/login/oauth/authorize` / `https://github.com/login/oauth/access_token` / `https://api.github.com/user` | 不要 | `id`（整数） | 設定だけ。`name` は空のことがあるので、`login` を代わりに使うなら `OAuthSocialClient` に手を入れる |
| X | `https://x.com/i/oauth2/authorize` / `https://api.x.com/2/oauth2/token` / `https://api.x.com/2/users/me` | `tweet.read users.read` | `data` の中の `id` | tokenの要求のBasic認証、入れ子の読み取り。APIの利用は従量課金 |
| Apple | `https://appleid.apple.com/auth/authorize` / `https://appleid.apple.com/auth/token` / なし | 付けない | ID tokenの `sub` | 専用の `SocialClientInterface` の実装 |

設定だけで足りるサービスは、`SocialProvider` に1行、`SocialClientsProvider` の2つの `match` に1つずつ、`account.json` の `linked` の `enum` に1つ足す。`match` は足し忘れを静的解析が見つける。

Appleが違う点:

- `client_secret` は固定の文字列ではなく、Appleから受け取った秘密鍵で署名したJWT（ES256）。期限があるので作り直す。
- 本人の情報を返すURLが無い。tokenの応答のID tokenを、Appleの公開鍵による署名、`iss`、`aud`、`exp`、`nonce` で検証して読む。Appleの公開情報にPKCEの対応は無く、codeの差し込みは `nonce` で防ぐ。値は `codeVerifier` のハッシュから作れる。
- 名前やemailのscopeを付けると、callbackがよそのサイトからのPOST（`form_post`）になる。`SameSite=Lax` のsession cookieが届かず、stateを確かめられない。scopeを付けなければGETで戻せるが、名前は届かないので、利用者に入力してもらう。
- 戻り先のURLに `localhost` とIPアドレスを使えない。手元で試すにはHTTPSのドメインが要る。

## Naming

| 役割 | 命名 | 例 |
|---|---|---|
| サービスの一覧 | enum `SocialProvider` | 値はDBに入る。会員ができたあとは変えない |
| サービスとの通信 | `SocialClientInterface` | `authorizationUrl()` / `identity()` |
| 設定済みのサービス | `SocialClients` | `get()` / `providers()` |
| 会員の登録と追加 | `MemberRegistrar` | `signIn()` / `link()` |
| session境界 | `MemberSessionInterface`（実装 `NativeMemberSession`） | `issueState()` / `consumeState()` / `login()` / `logout()` |
| 会員だけのページの門 | `MemberGuard` | `member()` は未ログインなら401 |

> 命名規則の全容は [conventions.md](../docs/conventions.md#3-naming) を参照。

## 着手前チェック（Before）

- [ ] 使うのは誰でもか、登録済みの人だけか。後者なら [`admin-session-login`](./admin-session-login.md) を使うと決めたか。
- [ ] 会員の鍵を `(provider, subject)` だけにし、emailの一致では結び付けないと決めたか。
- [ ] 会員とidentityを1つのトランザクションで書き、同時の初回ログインは主キーで止めて読み直すと理解したか。
- [ ] ログインと追加をどちらもPOSTで始め、stateにサービス、追加先の会員、PKCEのverifierを結び付けると決めたか。
- [ ] サービスとの通信に時間の上限を付けたか（Guzzleの既定は無制限）。

## Source

- [`src/Resource/Page/Login.php`](../src/Resource/Page/Login.php) / [`LoginCallback.php`](../src/Resource/Page/LoginCallback.php) / [`Account.php`](../src/Resource/Page/Account.php) / [`Logout.php`](../src/Resource/Page/Logout.php)
- [`src/Resource/App/Account.php`](../src/Resource/App/Account.php) / [`var/json_schema/account.json`](../var/json_schema/account.json)
- [`src/Service/SocialLogin/MemberRegistrar.php`](../src/Service/SocialLogin/MemberRegistrar.php)
- [`src/Service/SocialLogin/OAuthSocialClient.php`](../src/Service/SocialLogin/OAuthSocialClient.php)
- [`src/Service/SocialLogin/NativeMemberSession.php`](../src/Service/SocialLogin/NativeMemberSession.php)
- [`src/Service/SocialLogin/MemberGuard.php`](../src/Service/SocialLogin/MemberGuard.php)
- [`src/Provider/SocialClientsProvider.php`](../src/Provider/SocialClientsProvider.php) / [`HttpClientProvider.php`](../src/Provider/HttpClientProvider.php)
- [`src/Query/MemberQueryInterface.php`](../src/Query/MemberQueryInterface.php) / [`MemberIdentityCommandInterface.php`](../src/Query/MemberIdentityCommandInterface.php)
- [`var/db/migrations/Version20260425000009.php`](../var/db/migrations/Version20260425000009.php)

## Tests

- [`tests/Resource/Page/SocialLoginTest.php`](../tests/Resource/Page/SocialLoginTest.php) — 登録、再ログイン、キャンセル、stateの使い回し、サービスの追加、他人のidentityの409
- [`tests/Resource/App/AccountTest.php`](../tests/Resource/App/AccountTest.php) — 本人の情報だけが返り、未ログインなら会員のidを渡しても断る
- [`tests/Provider/SocialClientsProviderTest.php`](../tests/Provider/SocialClientsProviderTest.php) — サービスごとのURLとパラメータ、応答の読み取り、失敗の応答（HTTPの応答だけを差し替える）
- [`tests/Service/SocialLogin/NativeMemberSessionTest.php`](../tests/Service/SocialLogin/NativeMemberSessionTest.php) — 実際のPHP sessionでのstateと会員
- [`tests/Smoke/SocialLoginSqliteTest.php`](../tests/Smoke/SocialLoginSqliteTest.php) — 実DBで、同時の初回ログインが会員を1人だけ作る
- [`tests/Integration/MemberMySQLTest.php`](../tests/Integration/MemberMySQLTest.php) — MySQLで、大文字小文字だけが違う `subject` を別人として扱う
- [`tests/Fake/FakeSocialClient.php`](../tests/Fake/FakeSocialClient.php) — codeがそのまま本人になるFake

本物のGoogleとFacebookでのログインの成功は、認証情報が要るのでテストしていない。

## Key points

本人の情報の型にemailを入れず、会員の鍵を `(provider, subject)` だけにする。初回は会員とidentityを1つのトランザクションで作り、同時の登録は主キーで止めて読み直す。stateには、選んだサービス、追加先の会員、PKCEのverifierを結び付け、1回だけ使う。サービスの違いは設定で表し、手順が違うものだけ `SocialClientInterface` を実装する。サービスの失敗は `SocialLoginFailedException` にまとめ、理由はログに、利用者には決まった文だけを返す。

## Do not

- emailが同じだけで、別のサービスの会員と結び付けない — サービスによっては、確認していないemailが返る。他人のemailを名乗るだけで、その人の会員に入れる。
- `POST /login` をGETのリンクにしない — ログインや追加を、よそのページから始められる。
- callbackのURLのパラメータでサービスを選ばない — stateを発行したときに選ばれたサービスを、sessionから取り出す。
- access tokenを保存しない — ログインで使うのは本人の確認だけ。APIを呼ぶ用事ができてから、保存の仕方を決める。
- サービスの失敗の理由を画面に出さない — 設定の誤りやサービス側の内部の情報が漏れる。

## マスター確認（After）

- [ ] 初回のログインで会員とidentityが1つずつ増え、2回目は増えない — `SocialLoginTest` 相当で green。
- [ ] 違うstate、使用済みのstate、codeなし、サービスに断られたcodeが401になり、誰もログインしない — 同テストで green。
- [ ] ログイン中の会員がサービスを追加でき、どちらからでも同じ会員になる。他人のidentityは409で動かない — 同テストで green。
- [ ] 追加を始めた会員がログインしていないcallbackは401になり、何も書かれない — `SocialLoginTest` 相当で green。
- [ ] 認可URLに `code_challenge`、tokenの要求に `code_verifier` が載る — `SocialClientsProviderTest` 相当で green。
- [ ] `app://self/account` は本人の情報だけを返し、保存できない応答になる — `AccountTest` 相当で green。
- [ ] 同時の初回ログインで会員が1人だけできる — `SocialLoginSqliteTest` 相当で green。
- [ ] `grep -rni email src/Service/SocialLogin` が0件。

## See also

- [`admin-session-login`](./admin-session-login.md) — 登録済みの著者だけを通すログイン
- [`session-cookie-hardening`](./session-cookie-hardening.md) — 2つのログインが共有する `PhpSession` の回転と破棄、`SameSite=Lax` の理由
- [`csrf-same-origin-protection`](./csrf-same-origin-protection.md) — ログイン、追加、ログアウトのPOSTを守る
- [`guarded-resource-no-http-cache`](./guarded-resource-no-http-cache.md) — `/account` の応答を保存させない
- [`db-transactional`](./db-transactional.md) — 会員とidentityを1つにまとめるトランザクション
- [`db-read-by-natural-key`](./db-read-by-natural-key.md) — `(provider, subject)` で会員を引く読み取り
