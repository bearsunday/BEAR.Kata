<?php

declare(strict_types=1);

namespace BEAR\Kata\Service\SocialLogin;

use BEAR\Kata\Service\Auth\PhpSession;
use Override;

use function bin2hex;
use function hash_equals;
use function is_array;
use function is_string;
use function random_bytes;

/** @SuppressWarnings("PHPMD.Superglobals") Session adapter boundary. */
final readonly class NativeMemberSession implements MemberSessionInterface
{
    private const string MEMBER_ID = 'member_id';
    private const string ATTEMPT = 'member_login_attempt';

    public function __construct(private PhpSession $session)
    {
    }

    #[Override]
    public function memberId(): string|null
    {
        if (! $this->session->exists()) {
            return null;
        }

        $this->session->start();
        $memberId = $_SESSION[self::MEMBER_ID] ?? null;

        return is_string($memberId) ? $memberId : null;
    }

    #[Override]
    public function issueState(LoginAttempt $attempt): string
    {
        $this->session->start();
        $state = bin2hex(random_bytes(16));
        $_SESSION[self::ATTEMPT] = [
            'state' => $state,
            'provider' => $attempt->provider->value,
            'linkTo' => $attempt->linkTo,
            'codeVerifier' => $attempt->codeVerifier,
        ];

        return $state;
    }

    #[Override]
    public function consumeState(string $state): LoginAttempt|null
    {
        if (! $this->session->exists()) {
            return null;
        }

        $this->session->start();
        $attempt = $_SESSION[self::ATTEMPT] ?? null;
        unset($_SESSION[self::ATTEMPT]);
        if (! is_array($attempt) || ! is_string($attempt['state'] ?? null) || ! hash_equals($attempt['state'], $state)) {
            return null;
        }

        $provider = is_string($attempt['provider'] ?? null) ? SocialProvider::tryFrom($attempt['provider']) : null;
        $linkTo = $attempt['linkTo'] ?? null;
        $codeVerifier = $attempt['codeVerifier'] ?? null;
        if ($provider === null || ! is_string($codeVerifier)) {
            return null;
        }

        return new LoginAttempt($provider, is_string($linkTo) ? $linkTo : null, $codeVerifier);
    }

    #[Override]
    public function login(string $memberId): void
    {
        $this->session->start();
        $this->session->rotate();
        $_SESSION[self::MEMBER_ID] = $memberId;
    }

    #[Override]
    public function logout(): void
    {
        $this->session->start();
        unset($_SESSION[self::MEMBER_ID], $_SESSION[self::ATTEMPT]);
        $this->session->destroy();
    }
}
