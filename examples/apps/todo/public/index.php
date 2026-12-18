<?php

declare(strict_types=1);

use MyVendor\Todo\Bootstrap;

require dirname(__DIR__) . '/vendor/autoload.php';
exit((new Bootstrap())(getenv('BEAR_CONTEXT') ?: 'html-app', $GLOBALS, $_SERVER));
