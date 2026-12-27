<?php

declare(strict_types=1);

namespace MyVendor\Event\Service\Auth;

/** Any organizer may handle every event. */
final readonly class Organizer implements UserInterface
{
    public function __construct(
        public int $organizerId,
        public string $name,
    ) {
    }
}
