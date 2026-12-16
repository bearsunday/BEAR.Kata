<?php

declare(strict_types=1);

use MyVendor\Approval\Bootstrap;

require dirname(__DIR__) . '/vendor/autoload.php';
exit((new Bootstrap())('html-app', $GLOBALS, $_SERVER));
