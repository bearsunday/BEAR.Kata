<?php

declare(strict_types=1);

/**
 * The entry of app.phar, which wasm/sw.js runs with php-cgi-wasm.
 *
 * The browser keeps /persist in IndexedDB. The first visit starts the database from the sample data.
 */

use MyVendor\Todo\Bootstrap;

require dirname(__DIR__) . '/vendor/autoload.php';

$database = '/persist/todo.sqlite3';
if (! is_file($database)) {
    copy(dirname(__DIR__) . '/var/db/wasm.sqlite3', $database);
}

exit((new Bootstrap())('prod-html-app', $GLOBALS, $_SERVER));
