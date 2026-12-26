<?php

declare(strict_types=1);

/**
 * One applicant of ConcurrentApplyTest: gets ready, waits for a line on STDIN, applies and prints the status code.
 *
 * Usage: php apply.php <database> <event id> <email>
 */

use BEAR\Resource\ResourceInterface;
use MyVendor\Event\Injector;
use MyVendor\Event\Story\PersistedModule;

require dirname(__DIR__, 2) . '/vendor/autoload.php';

[, $db, $eventId, $email] = $_SERVER['argv'];
$resource = Injector::getOverrideInstance('hal-api-app', new PersistedModule($db))->getInstance(ResourceInterface::class);
echo "ready\n";
fgets(STDIN);
echo $resource->post('app://self/applications', ['eventId' => $eventId, 'attendeeName' => '参加者', 'email' => $email])->code;
