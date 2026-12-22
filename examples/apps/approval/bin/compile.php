<?php

declare(strict_types=1);

/**
 * Compiles prod-html-app and packs it into app.phar, the app wasm/ runs in the browser.
 *
 * Usage: composer sqlite:wasm && composer install --no-dev && php bin/compile.php
 */

use BEAR\Package\Compiler;

require dirname(__DIR__) . '/vendor/autoload.php';

if (! is_file(dirname(__DIR__) . '/var/db/wasm.sqlite3')) {
    fwrite(STDERR, "var/db/wasm.sqlite3 is missing. Run composer sqlite:wasm first.\n");
    exit(1);
}

// AppModule reads these while compiling: the database the browser keeps, and the sign-in that needs no identity provider.
putenv('APPROVAL_DB_DSN=sqlite:/persist/approval.sqlite3');
putenv('APPROVAL_DEV_SIGN_IN=1');
// php-cgi-wasm passes no Origin to PHP, so an origin left in the shell would refuse every POST.
putenv('APPROVAL_ALLOWED_ORIGIN=');

$compiler = new Compiler('MyVendor\Approval', 'prod-html-app', dirname(__DIR__));
$code = $compiler();
exit($code === 0 ? $compiler->phar('bin/wasm.php') : $code);
