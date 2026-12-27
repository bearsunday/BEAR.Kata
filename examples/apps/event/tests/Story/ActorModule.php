<?php

declare(strict_types=1);

namespace MyVendor\Event\Story;

use MyVendor\Event\Service\Auth\Organizer;
use MyVendor\Event\Service\Auth\UserInterface;
use Override;
use Ray\Di\AbstractModule;

/** Signs in the first organizer of var/fake/organizer.jsonl. Without it nobody is signed in. */
final class ActorModule extends AbstractModule
{
    #[Override]
    protected function configure(): void
    {
        $this->bind(UserInterface::class)->toInstance(new Organizer(1, '森川恵'));
    }
}
