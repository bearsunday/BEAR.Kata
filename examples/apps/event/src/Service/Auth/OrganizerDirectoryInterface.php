<?php

declare(strict_types=1);

namespace MyVendor\Event\Service\Auth;

interface OrganizerDirectoryInterface
{
    /** @return Organizer|null Null when the identity belongs to no organizer */
    public function signIn(Identity $identity): Organizer|null;
}
