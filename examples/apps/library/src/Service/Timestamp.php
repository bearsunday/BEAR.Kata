<?php

declare(strict_types=1);

namespace MyVendor\Library\Service;

use DateTimeImmutable;
use DateTimeInterface;
use DateTimeZone;
use Override;
use Ray\MediaQuery\ToScalarInterface;

/** A moment whose order within a second matters: stored in UTC with microseconds. */
final readonly class Timestamp implements ToScalarInterface
{
    public function __construct(
        private DateTimeInterface $at,
    ) {
    }

    #[Override]
    public function toScalar(): string
    {
        return DateTimeImmutable::createFromInterface($this->at)->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s.u');
    }
}
