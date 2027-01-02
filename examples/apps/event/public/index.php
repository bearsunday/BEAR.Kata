<?php

declare(strict_types=1);

use MyVendor\Event\Bootstrap;

require dirname(__DIR__) . '/vendor/autoload.php';
exit((new Bootstrap())(getenv('BEAR_CONTEXT') ?: (PHP_SAPI === 'cli-server' ? 'html-app' : 'prod-html-app'), $GLOBALS, $_SERVER));
