<?php

declare(strict_types=1);

use MyVendor\Event\Bootstrap;
use MyVendor\Event\Injector;
use MyVendor\Event\Story\PersistedModule;
use MyVendor\Event\Story\SignedInModule;
use MyVendor\Event\Story\TestDb;

require dirname(__DIR__, 2) . '/vendor/autoload.php';

// The clock is fixed, or the events of the test database would be over some day. The ids are real.
$module = new PersistedModule((new TestDb())->dsn('http'));
$module->override(new SignedInModule(isset($_SERVER['HTTP_X_TEST_ORGANIZER'])));

exit((new Bootstrap())->run(Injector::getOverrideInstance('hal-api-app', $module), $GLOBALS, $_SERVER));
