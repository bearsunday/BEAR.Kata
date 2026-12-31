<?php

declare(strict_types=1);

namespace MyVendor\Event\Service\Auth;

use MyVendor\Event\Query\OrganizerCommandInterface;
use MyVendor\Event\Query\OrganizerQueryInterface;

use function strtolower;

/** Finds the organizer an identity stands for; the first sign-in binds the identity to the organizer with that email. */
final readonly class OrganizerDirectory
{
    public function __construct(
        private OrganizerQueryInterface $organizer,
        private OrganizerCommandInterface $organizerCmd,
    ) {
    }

    public function signIn(Identity $identity): Organizer|null
    {
        $bound = $this->organizer->byProviderSubject($identity->provider, $identity->subject);
        if ($bound !== null || ! $identity->emailTrusted) {
            return $bound;
        }

        $organizer = $this->organizer->byEmail(strtolower($identity->email));
        if ($organizer === null) {
            return null;
        }

        $this->organizerCmd->bind($organizer->organizerId, $identity->provider, $identity->subject);

        // Read again: another request may have bound the organizer first, to this identity or to another one.
        return $this->organizer->byProviderSubject($identity->provider, $identity->subject);
    }
}
