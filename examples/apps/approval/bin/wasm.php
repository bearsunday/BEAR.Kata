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
$sessions = '/persist/approval-sessions';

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

// /?level=2 (wireframe) and /?level=3 (production) pick the stylesheet of every page.
// The cookie keeps the choice. Demos on the same origin share cookies, so its name carries the app's name.
$levelCookie = 'approval_level';
$levelRequest = '#^/\?level=([123])$#';
// Only the layout's tag: the page escapes its data, so no data can make a <link> tag.
$stylesheet = '#<link rel="stylesheet" href="/css/level[123]\.css">#';
if (preg_match($levelRequest, $_SERVER['REQUEST_URI'] ?? '', $match) === 1) {
    setcookie($levelCookie, $match[1], ['path' => '/']);
    header('Location: /', true, 303);
    exit(0);
}

$level = $_COOKIE[$levelCookie] ?? null;
if (in_array($level, ['1', '2', '3'], true)) {
    ob_start(static function (string $output) use ($stylesheet, $level): string {
        // A download names its type. A page names none and goes out as PHP's default text/html.
        $isPage = preg_grep('#^Content-Type:(?! *text/html)#i', headers_list()) === [];

        return $isPage ? (string) preg_replace($stylesheet, "<link rel=\"stylesheet\" href=\"/css/level{$level}.css\">", $output, 1) : $output;
    });
}

if (! is_file($database)) {
    copy($seed, $database);
}

if (! is_dir($sessions)) {
    mkdir($sessions);
}

ini_set('session.save_path', $sessions);

exit((new Bootstrap())('prod-html-app', $GLOBALS, $_SERVER));
