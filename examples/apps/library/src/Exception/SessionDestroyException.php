<?php

declare(strict_types=1);

namespace MyVendor\Library\Exception;

use RuntimeException;

/**
 * The session could not be destroyed on logout.
 *
 * The CSRF token is cleared and the cookie expired before this is thrown. When the
 * failure is the final destroy, the stored session has already been emptied; when it is
 * the write of that empty session, the signed-in record may remain in storage.
 */
final class SessionDestroyException extends RuntimeException
{
    public function __construct()
    {
        parent::__construct('Could not destroy the session on logout.');
    }
}
