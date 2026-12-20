<?php

declare(strict_types=1);

namespace MyVendor\Approval\Service\Auth;

use BEAR\Csrf\CsrfTokenInterface;
use RuntimeException;

use function bin2hex;
use function hash_equals;
use function is_array;
use function is_bool;
use function is_int;
use function is_string;
use function random_bytes;
use function session_destroy;
use function session_name;
use function session_regenerate_id;
use function session_start;
use function session_status;

use const PHP_SESSION_ACTIVE;

/** @SuppressWarnings("PHPMD.Superglobals") Session adapter boundary. */
final class NativeAuthSession implements AuthSessionInterface
{
    private const string USER = 'approval_user';
    private const string STATE = 'approval_oauth_state';

    public function __construct(
        private readonly CsrfTokenInterface $csrf,
    ) {
    }

    public function currentUser(): UserInterface
    {
        if (session_status() !== PHP_SESSION_ACTIVE && ! isset($_COOKIE[session_name()])) {
            return new Visitor();
        }

        $this->start();
        $user = $_SESSION[self::USER] ?? null;
        if (! is_array($user) || ! isset($user['userId'], $user['name'], $user['isApprover'])) {
            return new Visitor();
        }

        if (! is_int($user['userId']) || ! is_string($user['name']) || ! is_bool($user['isApprover'])) {
            return new Visitor();
        }

        return new Member($user['userId'], $user['name'], $user['isApprover']);
    }

    public function issueState(): string
    {
        $this->start();
        $state = bin2hex(random_bytes(16));
        $_SESSION[self::STATE] = $state;

        return $state;
    }

    public function consumeState(string $state): bool
    {
        $this->start();
        $expected = $_SESSION[self::STATE] ?? null;
        unset($_SESSION[self::STATE]);

        return is_string($expected) && hash_equals($expected, $state);
    }

    public function login(Member $member): void
    {
        $this->start();
        if (! session_regenerate_id(true)) {
            throw new RuntimeException('The session id could not be rotated');
        }

        $this->csrf->clear();
        $_SESSION[self::USER] = ['userId' => $member->userId, 'name' => $member->name, 'isApprover' => $member->isApprover];
    }

    public function logout(): void
    {
        $this->start();
        $this->csrf->clear();
        $_SESSION = [];
        session_destroy();
    }

    private function start(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }

        session_start();
    }
}
