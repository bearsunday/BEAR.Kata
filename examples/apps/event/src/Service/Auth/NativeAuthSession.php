<?php

declare(strict_types=1);

namespace MyVendor\Event\Service\Auth;

use BEAR\Csrf\CsrfTokenInterface;
use MyVendor\Event\Exception\SessionException;
use Override;

use function bin2hex;
use function hash_equals;
use function is_array;
use function is_int;
use function is_string;
use function random_bytes;
use function session_destroy;
use function session_get_cookie_params;
use function session_name;
use function session_regenerate_id;
use function session_start;
use function session_status;
use function setcookie;

use const PHP_SESSION_ACTIVE;

/** @SuppressWarnings("PHPMD.Superglobals") Session adapter boundary. */
final readonly class NativeAuthSession implements AuthSessionInterface
{
    private const string USER = 'event_organizer';
    private const string STATE = 'event_oauth_state';

    public function __construct(
        private CsrfTokenInterface $csrfToken,
    ) {
    }

    /** Starts no session for a browser that has none: an attendee who only reads gets no cookie. */
    #[Override]
    public function currentUser(): UserInterface
    {
        if (session_status() !== PHP_SESSION_ACTIVE && ! isset($_COOKIE[(string) session_name()])) {
            return new Visitor();
        }

        $this->start();
        $user = $_SESSION[self::USER] ?? null;
        if (! is_array($user) || ! is_int($user['organizerId'] ?? null) || ! is_string($user['name'] ?? null) || ! is_string($user['email'] ?? null)) {
            return new Visitor();
        }

        return new Organizer($user['organizerId'], $user['name'], $user['email']);
    }

    #[Override]
    public function issueState(): string
    {
        $this->start();
        $state = bin2hex(random_bytes(16));
        $_SESSION[self::STATE] = $state;

        return $state;
    }

    #[Override]
    public function consumeState(string $state): bool
    {
        $this->start();
        $issued = $_SESSION[self::STATE] ?? null;
        unset($_SESSION[self::STATE]);

        return is_string($issued) && hash_equals($issued, $state);
    }

    /** The session id and the CSRF token of the visitor do not outlive the sign-in. */
    #[Override]
    public function login(Organizer $organizer): void
    {
        $this->start();
        if (! session_regenerate_id(true)) {
            throw new SessionException('The session id could not be rotated');
        }

        $this->csrfToken->clear();
        $_SESSION[self::USER] = ['organizerId' => $organizer->organizerId, 'name' => $organizer->name, 'email' => $organizer->email];
    }

    /** Leaves nothing behind: no user, no token, no session and no cookie. */
    #[Override]
    public function logout(): void
    {
        $this->start();
        $this->csrfToken->clear();
        $_SESSION = [];
        $name = (string) session_name();
        $cookie = session_get_cookie_params();
        setcookie($name, '', [
            'expires' => 1,
            'path' => $cookie['path'],
            'domain' => $cookie['domain'],
            'secure' => $cookie['secure'],
            'httponly' => $cookie['httponly'],
            'samesite' => $cookie['samesite'],
        ]);
        unset($_COOKIE[$name]);
        if (! session_destroy()) {
            throw new SessionException('The session could not be destroyed');
        }
    }

    private function start(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }

        if (! session_start()) {
            throw new SessionException('The session could not be started');
        }
    }
}
