<?php

declare(strict_types=1);

namespace MyVendor\Event\Query;

use MyVendor\Event\Entity\Application;
use MyVendor\Event\Factory\ApplicationFactory;
use Ray\MediaQuery\Annotation\DbQuery;

interface ApplicationQueryInterface
{
    #[DbQuery('application_item', factory: ApplicationFactory::class)]
    public function item(string $applicationId): Application|null;

    /** @phpstan-impure Another request may apply between two calls. */
    #[DbQuery('application_by_event_email', factory: ApplicationFactory::class)]
    public function byEventEmail(string $eventId, string $email): Application|null;

    /** Without a key it finds nothing. */
    #[DbQuery('application_by_idempotency_key', factory: ApplicationFactory::class)]
    public function byIdempotencyKey(string $eventId, string $email, string|null $idempotencyKey): Application|null;

    /** @return list<Application> In application order */
    #[DbQuery('application_list', factory: ApplicationFactory::class)]
    public function list(string $eventId): array;
}
