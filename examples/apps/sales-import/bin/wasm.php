<?php

declare(strict_types=1);

/**
 * The entry of app.phar, which wasm/sw.js runs with php-cgi-wasm.
 *
 * The browser keeps /persist in IndexedDB. The first visit and a reset start the database from the sample data.
 */

use BEAR\Defer\DeferInterface;
use BEAR\Resource\ResourceInterface;
use MyVendor\SalesImport\Bootstrap;
use MyVendor\SalesImport\Injector;

require dirname(__DIR__) . '/vendor/autoload.php';

$database = '/persist/sales-import.sqlite3';
$seed = dirname(__DIR__) . '/var/db/wasm.sqlite3';
// php-cgi-wasm starts PHP again after a non-zero exit or a service worker restart, which empties /tmp.
// Demos on the same origin share /persist and cookies, so the names carry the app's name.
$sessions = '/persist/sales-import-sessions';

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

// /?level=2 (wireframe) and /?level=3 (production) pick the stylesheet of every page; the cookie keeps the choice.
$levelCookie = 'sales_import_level';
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
ini_set('session.name', 'sales_import_session');

$injector = Injector::getInstance('prod-html-app');
$code = (new Bootstrap())->run($injector, $GLOBALS, $_SERVER);

// The browser has no cron. An accepted upload, saved by now, runs the waiting imports from the saved files
// once its response is written, then what the run deferred: the notices (to notice.log, no mail) and the purge.
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $_SERVER['REQUEST_URI'] === '/imports' && http_response_code() === 303) {
    $injector->getInstance(ResourceInterface::class)->post('command://self/run-imports');
    $injector->getInstance(DeferInterface::class)->flush();
}

exit($code);
