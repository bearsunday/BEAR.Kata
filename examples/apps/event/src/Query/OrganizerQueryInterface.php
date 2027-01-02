<?php

declare(strict_types=1);

namespace MyVendor\Event\Query;

use MyVendor\Event\Service\Auth\Organizer;
use Ray\MediaQuery\Annotation\DbQuery;

interface OrganizerQueryInterface
{
    #[DbQuery('organizer_item')]
    public function item(int $organizerId): Organizer|null;

    #[DbQuery('organizer_by_provider_subject')]
    public function byProviderSubject(string $provider, string $subject): Organizer|null;

    #[DbQuery('organizer_by_email')]
    public function byEmail(string $email): Organizer|null;

    /** @return list<Organizer> */
    #[DbQuery('organizer_list')]
    public function list(): array;
}
