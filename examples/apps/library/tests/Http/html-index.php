<?php

declare(strict_types=1);

use BEAR\Csrf\CsrfTokenInterface;
use MyVendor\Library\Bootstrap;
use MyVendor\Library\Fake\FakeCsrfToken;
use MyVendor\Library\Injector;
use MyVendor\Library\Story\ActorModule;
use MyVendor\Library\Story\PersistedModule;
use MyVendor\Library\Story\TestDb;
use Ray\Di\AbstractModule;
use Ray\Di\InjectorInterface;

require dirname(__DIR__, 2) . '/vendor/autoload.php';

// A notice or warning while rendering would otherwise end up in the page body with the expected status code.
set_error_handler(static function (int $severity, string $message, string $file, int $line): never {
    throw new ErrorException($message, 0, $severity, $file, $line);
});
putenv('LIBRARY_ALLOWED_ORIGIN=http://127.0.0.1');
$module = new PersistedModule((new TestDb())->dsn('html'));
$actor = $_SERVER['HTTP_X_TEST_ACTOR'] ?? null;
// With the header, the actor is signed in and has one CSRF token. Without it, the session decides, as in production.
if ($actor !== null) {
    $module->override(new ActorModule((int) $actor));
    $module->override(new class extends AbstractModule {
        protected function configure(): void
        {
            $this->bind(CsrfTokenInterface::class)->to(FakeCsrfToken::class);
        }
    });
}

exit((new Bootstrap())->run(static fn (): InjectorInterface => Injector::getOverrideInstance('html-app', $module), $GLOBALS, $_SERVER));
