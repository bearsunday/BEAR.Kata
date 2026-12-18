<?php

declare(strict_types=1);

/**
 * Runs a command resource of src/Resource/Command. cron runs the imports every 5 minutes:
 *
 *     php bin/command.php post /run-imports
 *
 * What the command defers (the notices, deleting finished files) runs after its response is written.
 * In production, set BEAR_CONTEXT=prod-command-cli-api-app.
 */

use MyVendor\SalesImport\Bootstrap;

require dirname(__DIR__) . '/vendor/autoload.php';
exit((new Bootstrap())(getenv('BEAR_CONTEXT') ?: 'command-cli-api-app', $GLOBALS, $_SERVER));
