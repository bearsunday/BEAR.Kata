<?php

declare(strict_types=1);

namespace MyVendor\Event\Service\Auth;

use MyVendor\Event\Query\OrganizerQueryInterface;
use Override;

/** Binds no identity: an organizer picked for a trial can still sign in with Google on the same database. */
final readonly class PickedOrganizerDirectory implements OrganizerDirectoryInterface
{
    public function __construct(
        private OrganizerQueryInterface $organizer,
    ) {
    }

    #[Override]
    public function signIn(Identity $identity): Organizer|null
    {
        return $this->organizer->byEmail($identity->email);
    }
}
