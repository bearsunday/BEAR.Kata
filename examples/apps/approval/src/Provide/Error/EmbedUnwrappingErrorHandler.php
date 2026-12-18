<?php

declare(strict_types=1);

namespace MyVendor\Approval\Provide\Error;

use BEAR\QiqModule\QiqErrorHandler;
use BEAR\Resource\Code;
use BEAR\Resource\Exception\BadRequestException;
use BEAR\Resource\Exception\EmbedException;
use BEAR\Sunday\Extension\Error\ErrorInterface;
use BEAR\Sunday\Extension\Router\RouterMatch as Request;
use MyVendor\Approval\Exception\UnauthenticatedException;
use Override;
use Throwable;

use function header;
use function http_response_code;

/** Shows an embedded resource's own refusal (400, 404) instead of the embed wrapper's 500, and sends a visitor to the sign-in page. */
final class EmbedUnwrappingErrorHandler implements ErrorInterface
{
    private const string SIGN_IN = '/login';

    private bool $signInRequired = false;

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

        $this->signInRequired = $e instanceof UnauthenticatedException;
        $this->inner->handle($e, $request);

        return $this;
    }

    #[Override]
    public function transfer(): void
    {
        if ($this->signInRequired) {
            http_response_code(Code::SEE_OTHER);
            header('Location: ' . self::SIGN_IN);

            return;
        }

        $this->inner->transfer();
    }
}
