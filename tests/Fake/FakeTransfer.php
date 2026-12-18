<?php

declare(strict_types=1);

namespace BEAR\Kata\Fake;

use BEAR\Resource\ResourceObject;
use BEAR\Sunday\Extension\Transfer\TransferInterface;

/** Captures the transferred ResourceObject. */
final class FakeTransfer implements TransferInterface
{
    public ResourceObject|null $captured = null;

    /** @param array<string, mixed> $server */
    public function __invoke(ResourceObject $ro, array $server): void
    {
        $this->captured = $ro;
    }
}
