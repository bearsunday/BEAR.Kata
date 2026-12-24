<?php

declare(strict_types=1);

namespace BEAR\Kata\Service\SocialLogin;

interface MemberSessionInterface
{
    public function memberId(): string|null;

    public function issueState(LoginAttempt $attempt): string;

    /** The attempt `$state` was issued for. It works once, and not after another login or logout. */
    public function consumeState(string $state): LoginAttempt|null;

    public function login(string $memberId): void;

    public function logout(): void;
}
