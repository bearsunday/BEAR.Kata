<?php

declare(strict_types=1);

namespace MyVendor\Event\Service\Auth;

use MyVendor\Event\Query\OrganizerCommandInterface;
use MyVendor\Event\Query\OrganizerQueryInterface;
use Override;

use function strtolower;

final readonly class OrganizerDirectory implements OrganizerDirectoryInterface
{
    public function __construct(
        private OrganizerQueryInterface $organizer,
        private OrganizerCommandInterface $organizerCmd,
    ) {
    }

    #[Override]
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
