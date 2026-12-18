<?php

declare(strict_types=1);

namespace MyVendor\SalesImport\Provide\Transfer;

use BEAR\Defer\DeferTransfer;
use BEAR\Resource\ResourceObject;
use BEAR\Sunday\Extension\Transfer\TransferInterface;
use Override;

/** Writes the response of a command, then runs what it deferred (DeferTransfer). */
final readonly class CommandResponder implements TransferInterface
{
    public function __construct(
        private DeferTransfer $deferTransfer,
    ) {
    }

    /** {@inheritDoc} */
    #[Override]
    public function __invoke(ResourceObject $ro, array $server)
    {
        ($this->deferTransfer)($ro, $server);
    }
}
