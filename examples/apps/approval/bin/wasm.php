<?php

declare(strict_types=1);

/**
 * The entry of app.phar, which wasm/sw.js runs with php-cgi-wasm.
 *
 * The browser keeps /persist in IndexedDB. The first visit and a reset start the database from the sample data.
 */

use MyVendor\Approval\Bootstrap;

require dirname(__DIR__) . '/vendor/autoload.php';

// php-wasm has no fileinfo extension, which koriym/file-upload calls. Name the three types the app accepts by their signatures.
if (! function_exists('mime_content_type')) {
    function mime_content_type(string $filename): string|false
    {
        $head = (string) file_get_contents($filename, false, null, 0, 8);

        return match (true) {
            str_starts_with($head, '%PDF-') => 'application/pdf',
            str_starts_with($head, "\x89PNG\r\n\x1a\n") => 'image/png',
            str_starts_with($head, "\xFF\xD8\xFF") => 'image/jpeg',
            default => 'application/octet-stream',
        };
    }
}

$database = '/persist/approval.sqlite3';
$seed = dirname(__DIR__) . '/var/db/wasm.sqlite3';
// php-cgi-wasm starts PHP again after a non-zero exit or a service worker restart, which empties /tmp.
$sessions = '/persist/sessions';

// Before Bootstrap, so a reset also recovers a broken database.
if (($_SERVER['REQUEST_URI'] ?? '') === '/?reset') {
    copy($seed, $database);
    foreach (glob($sessions . '/*') ?: [] as $session) {
        unlink($session);
    }

    header('Content-Type: text/plain; charset=UTF-8');
    echo "リセットされました\n";
    exit(0);
}

if (! is_file($database)) {
    copy($seed, $database);
}

if (! is_dir($sessions)) {
    mkdir($sessions);
}

ini_set('session.save_path', $sessions);

exit((new Bootstrap())('prod-html-app', $GLOBALS, $_SERVER));
