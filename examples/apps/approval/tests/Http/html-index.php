<?php

declare(strict_types=1);

use MyVendor\Approval\Bootstrap;
use MyVendor\Approval\Http\HtmlEntryModule;
use MyVendor\Approval\Injector;

require dirname(__DIR__, 2) . '/vendor/autoload.php';

// A notice or warning while rendering would otherwise end up in the page body with the expected status code.
set_error_handler(static function (int $severity, string $message, string $file, int $line): never {
    throw new ErrorException($message, 0, $severity, $file, $line);
});

putenv('APPROVAL_DB_DSN=sqlite:' . dirname(__DIR__, 2) . '/var/db/html.sqlite3');
$actor = $_SERVER['HTTP_X_TEST_ACTOR'] ?? null;
$injector = Injector::getOverrideInstance('html-app', new HtmlEntryModule($actor === null ? null : (int) $actor));
exit((new Bootstrap())->run($injector, $GLOBALS, $_SERVER));
