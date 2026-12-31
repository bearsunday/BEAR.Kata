<?php

declare(strict_types=1);

use MyVendor\Library\Bootstrap;
use MyVendor\Library\Injector;
use MyVendor\Library\Story\ActorModule;
use MyVendor\Library\Story\PersistedModule;
use MyVendor\Library\Story\TestDb;
use Ray\Di\InjectorInterface;

require dirname(__DIR__, 2) . '/vendor/autoload.php';

// The clock is fixed, or every loan of the test database would be overdue some day. The ids are real.
$module = new PersistedModule((new TestDb())->dsn('http'));
$actor = $_SERVER['HTTP_X_TEST_ACTOR'] ?? null;
// Without the header, the Bearer token says who it is.
if ($actor !== null) {
    $module->override(new ActorModule((int) $actor));
}

exit((new Bootstrap())->run(static fn (): InjectorInterface => Injector::getOverrideInstance('hal-api-app', $module), $GLOBALS, $_SERVER));
