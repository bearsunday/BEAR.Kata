<?php

declare(strict_types=1);

namespace MyVendor\Event\Story;

use MyVendor\Event\Service\Auth\Organizer;
use MyVendor\Event\Service\Auth\UserInterface;
use MyVendor\Event\Service\Auth\Visitor;
use Override;
use Ray\Di\AbstractModule;

/** Signs in as the first organizer of var/fake/organizer.jsonl, or as nobody. */
final class SignedInModule extends AbstractModule
{
    public function __construct(
        private readonly bool $isOrganizer,
    ) {
        parent::__construct();
    }

    #[Override]
    protected function configure(): void
    {
        $this->bind(UserInterface::class)->toInstance($this->isOrganizer ? new Organizer(1, '森川恵', 'megumi@example.com') : new Visitor());
    }
}
