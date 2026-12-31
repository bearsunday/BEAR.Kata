<?php

declare(strict_types=1);

namespace MyVendor\Event\Service\Auth;

use MyVendor\Event\Query\OrganizerQueryInterface;
use Override;

use function rawurlencode;

/** Signs in as whoever is picked on /dev-sign-in, with no password. Bound only in the `dev` and `fake` contexts. */
final readonly class PickedIdentityProvider implements IdentityProviderInterface
{
    private const string PROVIDER = 'dev';

    public function __construct(
        private OrganizerQueryInterface $organizer,
    ) {
    }

    #[Override]
    public function authorizeUrl(string $state): string
    {
        return '/dev-sign-in?state=' . rawurlencode($state);
    }

    #[Override]
    public function identity(string $code): Identity|null
    {
        $organizer = $this->organizer->byEmail($code);

        return $organizer === null ? null : new Identity(self::PROVIDER, (string) $organizer->organizerId, $organizer->email, true);
    }

    /** @return list<Organizer> */
    public function organizers(): array
    {
        return $this->organizer->list();
    }
}
