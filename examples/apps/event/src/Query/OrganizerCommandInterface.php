<?php

declare(strict_types=1);

namespace MyVendor\Event\Query;

use Ray\MediaQuery\Annotation\DbQuery;
use Ray\MediaQuery\Result\AffectedRows;

interface OrganizerCommandInterface
{
    /** Only an organizer bound to no identity yet: one who has signed in cannot be taken over by another account with the same email. */
    #[DbQuery('organizer_bind')]
    public function bind(int $organizerId, string $provider, string $subject): AffectedRows;
}
