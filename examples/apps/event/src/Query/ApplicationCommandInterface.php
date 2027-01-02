<?php

declare(strict_types=1);

namespace MyVendor\Event\Query;

use MyVendor\Event\Service\Timestamp;
use Ray\MediaQuery\Annotation\DbQuery;
use Ray\MediaQuery\Result\AffectedRows;

interface ApplicationCommandInterface
{
    #[DbQuery('application_add')]
    public function add(string $applicationId, string $eventId, string $attendeeName, string $email, Timestamp $appliedAt, string|null $idempotencyKey): void;

    /** The name and the email go with the row. */
    #[DbQuery('application_delete')]
    public function delete(string $applicationId): AffectedRows;
}
