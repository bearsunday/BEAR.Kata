<?php

declare(strict_types=1);

use MyVendor\Event\Bootstrap;
use MyVendor\Event\Injector;
use MyVendor\Event\Story\ActorModule;
use MyVendor\Event\Story\PersistedModule;

require dirname(__DIR__, 2) . '/vendor/autoload.php';

// The clock is fixed, or the events of the test database would be over some day. The ids are real.
$module = new PersistedModule(dirname(__DIR__, 2) . '/var/db/http.sqlite3');
if (isset($_SERVER['HTTP_X_TEST_ORGANIZER'])) {
    $module->override(new ActorModule());
}

exit((new Bootstrap())->run(Injector::getOverrideInstance('hal-api-app', $module), $GLOBALS, $_SERVER));
