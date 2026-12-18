<?php

declare(strict_types=1);

use MyVendor\SalesImport\Bootstrap;

require dirname(__DIR__) . '/vendor/autoload.php';
exit((new Bootstrap())(getenv('BEAR_CONTEXT') ?: (PHP_SAPI === 'cli' ? 'dev-cli-hal-api-app' : 'hal-api-app'), $GLOBALS, $_SERVER));
