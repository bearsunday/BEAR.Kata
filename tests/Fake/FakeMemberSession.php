<?php

declare(strict_types=1);

namespace BEAR\Kata\Fake;

use BEAR\Kata\Service\SocialLogin\LoginAttempt;
use BEAR\Kata\Service\SocialLogin\MemberSessionInterface;

final class FakeMemberSession implements MemberSessionInterface
{
    public const string STATE = 'fake-state';

    private string|null $memberId = null;
    private LoginAttempt|null $attempt = null;

    public function memberId(): string|null
    {
        return $this->memberId;
    }

    public function issueState(LoginAttempt $attempt): string
    {
        $this->attempt = $attempt;

        return self::STATE;
    }

    public function consumeState(string $state): LoginAttempt|null
    {
        $attempt = $this->attempt;
        $this->attempt = null;

        return $state === self::STATE ? $attempt : null;
    }

    public function login(string $memberId): void
    {
        $this->memberId = $memberId;
        $this->attempt = null;
    }

    public function logout(): void
    {
        $this->memberId = null;
        $this->attempt = null;
    }
}
