<?php

declare(strict_types=1);

namespace BEAR\Kata\Service;

use DateTimeImmutable;
use DateTimeZone;

/** Ray.MediaQuery writes a date in the timezone it carries, so a stored date must already be in UTC. */
final class UtcDateTime
{
    public function fromRfc3339(string|null $value): DateTimeImmutable|null
    {
        if ($value === null || $value === '') {
            return null;
        }

        return (new DateTimeImmutable($value))->setTimezone(new DateTimeZone('UTC'));
    }
}
