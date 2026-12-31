<?php

declare(strict_types=1);

namespace MyVendor\Library\Service\Auth;

/** The person signed in. Staff are residents too. */
final readonly class LibraryUser implements UserInterface
{
    public function __construct(
        public int $memberId,
        public string $name,
        public bool $isStaff,
    ) {
    }
}
