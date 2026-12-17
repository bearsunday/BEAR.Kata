<?php

declare(strict_types=1);

/**
 * The entry of app.phar, which wasm/sw.js runs with php-cgi-wasm.
 *
 * The browser keeps /persist in IndexedDB. The first visit and a reset start the database from the sample data.
 */

use MyVendor\Todo\Bootstrap;

require dirname(__DIR__) . '/vendor/autoload.php';

$database = '/persist/todo.sqlite3';
$seed = dirname(__DIR__) . '/var/db/wasm.sqlite3';

// Before Bootstrap, so a reset also recovers a broken database.
if (($_SERVER['REQUEST_URI'] ?? '') === '/?reset') {
    copy($seed, $database);
    header('Content-Type: text/plain; charset=UTF-8');
    echo "The demo data has been reset.\n";
    exit(0);
}

if (! is_file($database)) {
    copy($seed, $database);
}

exit((new Bootstrap())('prod-html-app', $GLOBALS, $_SERVER));
