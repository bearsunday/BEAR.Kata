<?php

declare(strict_types=1);

namespace MyVendor\Library\Service\Auth;

use Override;

use function is_int;

/** @SuppressWarnings("PHPMD.Superglobals") Session adapter boundary. */
final readonly class NativeAuthSession implements AuthSessionInterface
{
    private const string MEMBER_ID = 'library_member_id';

    public function __construct(
        private PhpSession $session,
    ) {
    }

    #[Override]
    public function memberId(): int|null
    {
        if (! $this->session->exists()) {
            return null;
        }

        $this->session->start();
        $memberId = $_SESSION[self::MEMBER_ID] ?? null;

        return is_int($memberId) ? $memberId : null;
    }

    #[Override]
    public function login(int $memberId): void
    {
        $this->session->start();
        $this->session->rotate();
        $_SESSION[self::MEMBER_ID] = $memberId;
    }

    #[Override]
    public function logout(): void
    {
        $this->session->start();
        $this->session->destroy();
    }
}
