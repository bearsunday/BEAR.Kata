<?php

declare(strict_types=1);

namespace BEAR\Kata\Service\Auth;

use BEAR\Csrf\CsrfTokenInterface;
use BEAR\Kata\Exception\SessionDestroyException;
use BEAR\Kata\Exception\SessionRotationException;

use function ini_get;
use function ini_set;
use function restore_error_handler;
use function session_destroy;
use function session_get_cookie_params;
use function session_id;
use function session_name;
use function session_regenerate_id;
use function session_start;
use function session_status;
use function session_write_close;
use function set_error_handler;
use function setcookie;
use function time;

use const E_WARNING;
use const PHP_SESSION_ACTIVE;

/**
 * The PHP session that the admin login and the member login share: destroy() ends both.
 *
 * @SuppressWarnings("PHPMD.Superglobals") Session adapter boundary.
 */
final readonly class PhpSession
{
    public function __construct(private CsrfTokenInterface $csrf)
    {
    }

    /**
     * A request without a session cookie has no session to read. Starting one
     * anyway would hand every anonymous visitor a cookie and a session file, and
     * PHP's default cache limiter would mark every public page no-store.
     */
    public function exists(): bool
    {
        return session_status() === PHP_SESSION_ACTIVE || isset($_COOKIE[session_name()]);
    }

    public function start(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }

        session_start();
    }

    /**
     * A session id and token minted before the authentication change must not
     * survive it: a fixated session or a leaked token would otherwise carry over.
     */
    public function rotate(): void
    {
        if (! session_regenerate_id(true)) {
            throw new SessionRotationException();
        }

        $this->csrf->clear();
    }

    /**
     * The cookie is expired before the server-side destroy, and dropped from
     * $_COOKIE so a later read in this request does not resume it.
     * The emptied session is written before destroy, so a failed destroy
     * leaves an empty record rather than the signed-in one. The reopen must not
     * send a cookie: PHP would replace the expired one with the live id.
     */
    public function destroy(): void
    {
        $this->csrf->clear();
        $name = session_name();
        $id = session_id();
        $params = session_get_cookie_params();
        setcookie($name, '', [
            'expires' => time() - 3600,
            'path' => $params['path'],
            'domain' => $params['domain'],
            'secure' => $params['secure'],
            'httponly' => $params['httponly'],
            'samesite' => $params['samesite'],
        ]);
        unset($_COOKIE[$name]);
        $_SESSION = [];
        if (! $this->writeAndClose()) {
            throw new SessionDestroyException();
        }

        session_id((string) $id);
        $useCookies = (string) ini_get('session.use_cookies');
        try {
            $destroyed = session_start(['use_cookies' => 0]) && session_destroy();
        } finally {
            ini_set('session.use_cookies', $useCookies); // the option outlives the call
        }

        if (! $destroyed) {
            throw new SessionDestroyException();
        }
    }

    /**
     * session_write_close() returns true even when the save handler fails to
     * write; the failure surfaces only as a warning.
     */
    private function writeAndClose(): bool
    {
        $warned = false;
        set_error_handler(static function () use (&$warned): bool {
            $warned = true;

            return true;
        }, E_WARNING);
        try {
            $closed = session_write_close();
        } finally {
            restore_error_handler();
        }

        return $closed && ! $warned;
    }
}
