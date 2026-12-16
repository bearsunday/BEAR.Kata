<?php

declare(strict_types=1);

/**
 * The entry of app.phar, which wasm/sw.js runs with php-cgi-wasm.
 *
 * The browser keeps /persist in IndexedDB. The first visit starts the database from the sample data.
 */

use MyVendor\Approval\Bootstrap;

require dirname(__DIR__) . '/vendor/autoload.php';

$database = '/persist/approval.sqlite3';
if (! is_file($database)) {
    copy(dirname(__DIR__) . '/var/db/wasm.sqlite3', $database);
}

// php-cgi-wasm starts PHP again after a non-zero exit or a service worker restart, which empties /tmp.
$sessions = '/persist/sessions';
if (! is_dir($sessions)) {
    mkdir($sessions);
}

ini_set('session.save_path', $sessions);

exit((new Bootstrap())('prod-html-app', $GLOBALS, $_SERVER));
