<?php

declare(strict_types=1);

/**
 * The entry of app.phar, which wasm/sw.js runs with php-cgi-wasm.
 *
 * The browser keeps /persist in IndexedDB. The first visit and a reset start the database from the sample data.
 */

use MyVendor\Event\Bootstrap;

require dirname(__DIR__) . '/vendor/autoload.php';

$database = '/persist/event.sqlite3';
// php-cgi-wasm starts PHP again after a non-zero exit or a service worker restart, which empties /tmp.
// Demos on the same origin share /persist and cookies, so the names carry the app's name.
$sessions = '/persist/event-sessions';

// Moves the sample dates from the "today" of var/fake to today, as bin/seed.php --from-today does:
// the demo is built once and opened for months, and an event that has started takes no application.
$seed = static function () use ($database): void {
    copy(dirname(__DIR__) . '/var/db/wasm.sqlite3', $database);
    $japan = new DateTimeZone('Asia/Tokyo');
    $days = (new DateTimeImmutable('2026-12-26', $japan))->diff(new DateTimeImmutable('today', $japan))->format('%r%a days');
    $pdo = new PDO('sqlite:' . $database);
    $pdo->beginTransaction();
    foreach (['events' => ['starts_at', 'ends_at', 'created_at'], 'applications' => ['applied_at']] as $table => $columns) {
        // datetime() drops the microseconds that order the applications.
        $moves = array_map(static fn (string $column): string => "{$column} = datetime({$column}, '{$days}') || substr({$column}, 20)", $columns);
        $pdo->exec("UPDATE {$table} SET " . implode(', ', $moves));
    }

    // The title of 60 characters is there for the tests.
    $pdo->exec("DELETE FROM events WHERE id = 'e0000000-0000-4000-8000-000000000012'");
    $pdo->commit();
};

// Before Bootstrap, so a reset also recovers a broken database.
if (($_SERVER['REQUEST_URI'] ?? '') === '/?reset') {
    $seed();
    foreach (glob($sessions . '/*') ?: [] as $session) {
        unlink($session);
    }

    header('Content-Type: text/plain; charset=UTF-8');
    echo "リセットされました\n";
    exit(0);
}

// /?level=2 (wireframe) and /?level=3 (production) pick the stylesheet of every page; the cookie keeps the choice.
$levelCookie = 'event_level';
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
    $seed();
}

if (! is_dir($sessions)) {
    mkdir($sessions);
}

ini_set('session.save_path', $sessions);
ini_set('session.name', 'event_session');
// No secret: the links it signs open only the database in this browser.
putenv('EVENT_TOKEN_KEY=for-trying-the-app-only-0123456789');

exit((new Bootstrap())('prod-demo-html-app', $GLOBALS, $_SERVER));
