<?php

declare(strict_types=1);

namespace BEAR\Kata\Entity;

final readonly class Member
{
    public function __construct(
        public string $id,
        public string $name,
    ) {
    }
}
