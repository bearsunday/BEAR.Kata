<?php

declare(strict_types=1);

namespace MyVendor\Todo\Service;

use Override;

use function gmdate;

final class SystemClock implements ClockInterface
{
    #[Override]
    public function now(): string
    {
        return gmdate('Y-m-d\TH:i:s\Z');
    }
}
