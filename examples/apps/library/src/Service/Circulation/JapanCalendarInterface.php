<?php

declare(strict_types=1);

namespace MyVendor\Library\Service\Circulation;

/** Dates of the library, `Y-m-d`: a day begins at midnight in Japan. */
interface JapanCalendarInterface
{
    public function today(): string;

    public function after(string $date, int $days): string;

    public function daysBetween(string $from, string $to): int;
}
