<?php

declare(strict_types=1);

use MyVendor\Todo\Bootstrap;

require dirname(__DIR__, 2) . '/vendor/autoload.php';

putenv('TODO_DB_DSN=sqlite:' . dirname(__DIR__, 2) . '/var/db/html.sqlite3');
exit((new Bootstrap())('html-app', $GLOBALS, $_SERVER));
