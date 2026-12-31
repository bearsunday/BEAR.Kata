<?php

declare(strict_types=1);

use MyVendor\Library\Bootstrap;

require dirname(__DIR__) . '/vendor/autoload.php';
// BEAR_CONTEXT=hal-api-app serves the HAL API instead of the pages.
exit((new Bootstrap())(getenv('BEAR_CONTEXT') ?: (PHP_SAPI === 'cli-server' ? 'html-app' : 'prod-html-app'), $GLOBALS, $_SERVER));
