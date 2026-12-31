<?php

declare(strict_types=1);

namespace MyVendor\Event\Fake;

use MyVendor\Event\Service\IdGeneratorInterface;
use MyVendor\Event\Service\UuidGenerator;
use Override;

use function sprintf;

/** Sequential ids, so that two runs give the same answers. */
final class FakeIdGenerator implements IdGeneratorInterface
{
    private int $count = 0;

    #[Override]
    public function next(): string
    {
        return sprintf('00000000-0000-4000-8000-%012d', ++$this->count);
    }

    #[Override]
    public function of(string $name): string
    {
        return (new UuidGenerator())->of($name);
    }
}
