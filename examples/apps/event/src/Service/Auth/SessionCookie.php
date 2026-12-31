<?php

declare(strict_types=1);

namespace MyVendor\Event\Service\Auth;

use MyVendor\Event\Exception\SessionException;

use function ini_set;
use function session_set_cookie_params;
use function session_status;
use function str_starts_with;
use function strtolower;

use const PHP_SESSION_ACTIVE;

/** The session cookie as the app wants it, whatever php.ini says. */
final class SessionCookie
{
    /**
     * Called before anything starts the session, since PHP ignores the settings after that.
     *
     * The id travels in the cookie and nowhere else: an id taken from the URL would go around the attributes below.
     * SameSite is Lax, not Strict: the sign-in service sends the browser back from another site.
     *
     * @psalm-suppress DeprecatedFunction PHP deprecates only the unsafe values of these settings; these are the safe ones.
     */
    public function configure(string $publicOrigin): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            throw new SessionException('The session is already started');
        }

        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');
        ini_set('session.use_trans_sid', '0');
        session_set_cookie_params([
            'httponly' => true,
            'samesite' => 'Lax',
            // The public origin tells it even behind a proxy that takes HTTPS off.
            'secure' => str_starts_with(strtolower($publicOrigin), 'https://'),
        ]);
    }
}
