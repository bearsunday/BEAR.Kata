<?php

declare(strict_types=1);

/**
 * The entry of app.phar, which wasm/sw.js runs with php-cgi-wasm.
 *
 * The browser keeps /persist in IndexedDB. The first visit and a reset start the database from the sample data.
 */

use BEAR\RepositoryModule\Annotation\ResourceObjectPool;
use MyVendor\Todo\Bootstrap;
use MyVendor\Todo\Injector;
use Symfony\Component\Cache\Adapter\AdapterInterface;

require dirname(__DIR__) . '/vendor/autoload.php';

$database = '/persist/todo.sqlite3';
$seed = dirname(__DIR__) . '/var/db/wasm.sqlite3';

// Before Bootstrap, so a reset also recovers a broken database.
if (($_SERVER['REQUEST_URI'] ?? '') === '/?reset') {
    copy($seed, $database);
    // The stored todo pages belong to the old database.
    Injector::getInstance('prod-html-app')->getInstance(AdapterInterface::class, ResourceObjectPool::class)->clear();
    header('Content-Type: text/plain; charset=UTF-8');
    echo "The demo data has been reset.\n";
    exit(0);
}

// /?level=2 (wireframe) and /?level=3 (production) pick the stylesheet of every page.
// The cookie keeps the choice. Demos on the same origin share cookies, so its name carries the app's name.
$levelCookie = 'todo_level';
$levelRequest = '#^/\?level=([123])$#';
// Only the layout's tag: the page escapes its data, so no data can make a <link> tag.
$stylesheet = '#<link rel="stylesheet" href="/css/level[123]\.css">#';
if (preg_match($levelRequest, $_SERVER['REQUEST_URI'] ?? '', $match) === 1) {
    setcookie($levelCookie, $match[1], ['path' => '/']);
    header('Location: /lists', true, 303);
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

// The static index.html answers /. With another query, such as ?ref=, / reaches here and goes to the lists.
if (parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH) === '/') {
    header('Location: /lists', true, 303);
    exit(0);
}

if (! is_file($database)) {
    copy($seed, $database);
}

exit((new Bootstrap())('prod-html-app', $GLOBALS, $_SERVER));
