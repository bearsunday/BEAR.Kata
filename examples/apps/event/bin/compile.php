<?php

declare(strict_types=1);

/**
 * Compiles prod-demo-html-app and packs it into app.phar, the app wasm/ runs in the browser.
 *
 * Usage: composer sqlite:wasm && composer install --no-dev && php bin/compile.php
 */

use BEAR\Package\Compiler;

require dirname(__DIR__) . '/vendor/autoload.php';

if (! is_file(dirname(__DIR__) . '/var/db/wasm.sqlite3')) {
    fwrite(STDERR, "var/db/wasm.sqlite3 is missing. Run composer sqlite:wasm first.\n");
    exit(1);
}

// AppModule reads the DSN while compiling, so the compiled app opens the database bin/wasm.php keeps.
putenv('EVENT_DB_DSN=sqlite:/persist/event.sqlite3');

$compiler = new Compiler('MyVendor\Event', 'prod-demo-html-app', dirname(__DIR__));
$code = $compiler();
exit($code === 0 ? $compiler->phar('bin/wasm.php') : $code);
