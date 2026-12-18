<?php

declare(strict_types=1);

namespace MyVendor\SalesImport\Fake;

use MyVendor\SalesImport\Service\IdGeneratorInterface;
use Override;

use function sprintf;

/** Sequential ids, so a story names the todo it has just made. */
final class FakeIdGenerator implements IdGeneratorInterface
{
    private int $count = 0;

    #[Override]
    public function next(): string
    {
        return sprintf('00000000-0000-4000-8000-%012d', ++$this->count);
    }
}
