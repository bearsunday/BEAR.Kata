<?php

declare(strict_types=1);

use MyVendor\Approval\Bootstrap;
use MyVendor\Approval\Injector;
use MyVendor\Approval\Story\ActorModule;

require dirname(__DIR__, 2) . '/vendor/autoload.php';

putenv('APPROVAL_DB_DSN=sqlite:' . dirname(__DIR__, 2) . '/var/db/http.sqlite3');
$actor = $_SERVER['HTTP_X_TEST_ACTOR'] ?? null;
$injector = $actor === null
    ? Injector::getInstance('hal-api-app')
    : Injector::getOverrideInstance('hal-api-app', new ActorModule((int) $actor));
exit((new Bootstrap())->run($injector, $GLOBALS, $_SERVER));
