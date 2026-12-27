<?php

declare(strict_types=1);

namespace MyVendor\Event\Resource\App;

use BEAR\ApiDoc\Annotation\Alps;
use BEAR\RepositoryModule\Annotation\NoHttpCache;
use BEAR\Resource\ResourceObject;
use BEAR\Streamer\StreamTransferInject;
use Koriym\HttpConstants\ResponseHeader;
use MyVendor\Event\Attribute\OrganizerOnly;
use MyVendor\Event\Query\ApplicationQueryInterface;
use MyVendor\Event\Query\EventQueryInterface;
use MyVendor\Event\Service\ApplicantCsvInterface;
use MyVendor\Event\Service\AppResponseInterface;

use function assert;
use function fopen;
use function fwrite;
use function rewind;
use function strlen;

#[Alps('applicantCsv')]
#[NoHttpCache]
class ApplicantsCsv extends ResourceObject
{
    use StreamTransferInject;

    public function __construct(
        private readonly EventQueryInterface $event,
        private readonly ApplicationQueryInterface $application,
        private readonly ApplicantCsvInterface $csv,
        private readonly AppResponseInterface $response,
    ) {
    }

    /** The body is a CSV file. */
    #[Alps('goApplicantCsv')]
    #[OrganizerOnly]
    public function onGet(string $eventId): static
    {
        if ($this->event->item($eventId) === null) {
            return $this->response->eventNotFound($this);
        }

        $content = $this->csv->write($this->application->list($eventId));
        $stream = fopen('php://temp', 'r+b');
        assert($stream !== false);
        fwrite($stream, $content);
        rewind($stream);
        $this->headers[ResponseHeader::CONTENT_TYPE] = 'text/csv; charset=UTF-8';
        $this->headers[ResponseHeader::CONTENT_LENGTH] = (string) strlen($content);
        $this->headers[ResponseHeader::CONTENT_DISPOSITION] = 'attachment; filename="applicants.csv"';
        $this->body = $stream;

        return $this;
    }
}
