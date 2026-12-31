<?php

declare(strict_types=1);

namespace MyVendor\Event\Query;

use Ray\MediaQuery\Annotation\DbQuery;
use Ray\MediaQuery\Result\AffectedRows;

interface OrganizerCommandInterface
{
    /** Changes nothing once the organizer is bound to an identity. */
    #[DbQuery('organizer_bind')]
    public function bind(int $organizerId, string $provider, string $subject): AffectedRows;
}
