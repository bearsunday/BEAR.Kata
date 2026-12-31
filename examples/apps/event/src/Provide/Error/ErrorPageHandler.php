<?php

declare(strict_types=1);

namespace MyVendor\Event\Provide\Error;

use BEAR\Resource\Code;
use BEAR\Resource\Exception\BadRequestException;
use BEAR\Resource\Exception\ResourceNotFoundException;
use BEAR\Sunday\Extension\Error\ErrorInterface;
use BEAR\Sunday\Extension\Router\RouterMatch as Request;
use BEAR\Sunday\Extension\Transfer\TransferInterface;
use Koriym\HttpConstants\ResponseHeader;
use MyVendor\Event\Exception\UnauthenticatedException;
use Override;
use Psr\Log\LoggerInterface;
use Qiq\Template;
use Throwable;

use function preg_match;

/** Answers what the pages do not: a sentence and the way back, with nothing of the server, or the way to the sign-in. */
final readonly class ErrorPageHandler implements ErrorInterface
{
    private const string SIGN_IN = '/login';
    private const string ORGANIZERS_PATH = '#\A(?:page://self)?/(?:organizer-|event-|applicants)#';

    public function __construct(
        private ErrorPage $page,
        private Template $template,
        private InputSentences $sentences,
        private TransferInterface $transfer,
        private LoggerInterface $logger,
    ) {
    }

    #[Override]
    public function handle(Throwable $e, Request $request): ErrorInterface
    {
        $this->page->headers['content-type'] = 'text/html; charset=utf-8';
        if ($e instanceof UnauthenticatedException) {
            $this->page->code = Code::SEE_OTHER;
            $this->page->headers[ResponseHeader::LOCATION] = self::SIGN_IN;
            $this->page->view = '';

            return $this;
        }

        $code = $e instanceof ResourceNotFoundException || $e instanceof BadRequestException ? $e->getCode() : Code::SERVICE_UNAVAILABLE;
        if ($code >= Code::ERROR) {
            $this->logger->error((string) $e);
        }

        $template = clone $this->template;
        $template->setView('Error');
        $template->setData([
            'code' => $code,
            'problems' => $code === Code::BAD_REQUEST ? $this->sentences->fromMessage($e->getMessage()) : [],
            'forOrganizers' => preg_match(self::ORGANIZERS_PATH, $request->path) === 1,
        ]);
        $this->page->code = $code;
        $this->page->view = $template();

        return $this;
    }

    #[Override]
    public function transfer(): void
    {
        ($this->transfer)($this->page, []);
    }
}
