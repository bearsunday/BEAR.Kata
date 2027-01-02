<?php

declare(strict_types=1);

namespace MyVendor\Event\Service\Auth;

use BEAR\Csrf\CsrfTokenInterface;
use MyVendor\Event\Exception\SessionException;
use MyVendor\Event\Query\OrganizerQueryInterface;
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
    private const string ORGANIZER = 'event_organizer';
    private const string STATE = 'event_oauth_state';

    public function __construct(
        private CsrfTokenInterface $csrfToken,
        private OrganizerQueryInterface $organizer,
    ) {
    }

    /** Starts no session for a browser that has none. */
    #[Override]
    public function currentUser(): UserInterface
    {
        if (session_status() !== PHP_SESSION_ACTIVE && ! isset($_COOKIE[(string) session_name()])) {
            return new Visitor();
        }

        $this->start();
        $signedIn = $_SESSION[self::ORGANIZER] ?? null;
        if (! is_array($signedIn) || ! is_int($signedIn['organizerId'] ?? null)) {
            return new Visitor();
        }

        // Read at every request: a person taken off the table organizers is signed out at once.
        $organizer = $this->organizer->item($signedIn['organizerId']);

        // The id alone is not enough: a database may give the id of a deleted row to the next person.
        return $organizer !== null && $organizer->email === ($signedIn['email'] ?? null) ? $organizer : new Visitor();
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
        /** @var mixed $issued */
        $issued = $_SESSION[self::STATE] ?? null;
        unset($_SESSION[self::STATE]);

        return is_string($issued) && hash_equals($issued, $state);
    }

    #[Override]
    public function login(Organizer $organizer): void
    {
        $this->start();
        if (! session_regenerate_id(true)) {
            throw new SessionException('The session id could not be rotated');
        }

        $this->csrfToken->clear();
        $_SESSION[self::ORGANIZER] = ['organizerId' => $organizer->organizerId, 'email' => $organizer->email];
    }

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
