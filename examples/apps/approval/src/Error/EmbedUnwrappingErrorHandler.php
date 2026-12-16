<?php

declare(strict_types=1);

namespace MyVendor\Approval\Error;

use BEAR\QiqModule\QiqErrorHandler;
use BEAR\Resource\Exception\BadRequestException;
use BEAR\Resource\Exception\EmbedException;
use BEAR\Sunday\Extension\Error\ErrorInterface;
use BEAR\Sunday\Extension\Router\RouterMatch as Request;
use Override;
use Throwable;

/** Shows an embedded resource's own refusal (401, 400, 404) instead of the embed wrapper's 500. */
final class EmbedUnwrappingErrorHandler implements ErrorInterface
{
    public function __construct(
        private readonly QiqErrorHandler $inner,
    ) {
    }

    #[Override]
    public function handle(Throwable $e, Request $request): ErrorInterface
    {
        $cause = $e->getPrevious();
        if ($e instanceof EmbedException && $cause instanceof BadRequestException) {
            $e = $cause;
        }

        $this->inner->handle($e, $request);

        return $this;
    }

    #[Override]
    public function transfer(): void
    {
        $this->inner->transfer();
    }
}
