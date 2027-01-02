<?php

declare(strict_types=1);

use MyVendor\Event\Bootstrap;
use MyVendor\Event\Http\HtmlEntryModule;
use MyVendor\Event\Injector;

require dirname(__DIR__, 2) . '/vendor/autoload.php';

// A notice or warning while rendering would otherwise end up in the page body with the expected status code.
set_error_handler(static function (int $severity, string $message, string $file, int $line): never {
    throw new ErrorException($message, 0, $severity, $file, $line);
});

putenv('EVENT_ALLOWED_ORIGIN=http://' . $_SERVER['HTTP_HOST']);
$context = isset($_SERVER['HTTP_X_TEST_DEV']) ? 'dev-html-app' : 'html-app';
$injector = Injector::getOverrideInstance($context, new HtmlEntryModule(isset($_SERVER['HTTP_X_TEST_ORGANIZER'])));
exit((new Bootstrap())->run($injector, $GLOBALS, $_SERVER));
