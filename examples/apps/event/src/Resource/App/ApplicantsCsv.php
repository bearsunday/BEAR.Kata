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
use MyVendor\Event\Service\ApplicantSheet;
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
        private readonly ApplicantSheet $sheet,
        private readonly AppResponseInterface $response,
    ) {
    }

    /** The body is the file: the same people in the same order as the list. */
    #[Alps('goApplicantCsv')]
    #[OrganizerOnly]
    public function onGet(string $eventId): static
    {
        if ($this->event->item($eventId) === null) {
            return $this->response->eventNotFound($this);
        }

        $csv = $this->sheet->csv($this->application->list($eventId));
        $stream = fopen('php://temp', 'r+b');
        assert($stream !== false);
        fwrite($stream, $csv);
        rewind($stream);
        $this->headers[ResponseHeader::CONTENT_TYPE] = 'text/csv; charset=UTF-8';
        $this->headers[ResponseHeader::CONTENT_LENGTH] = (string) strlen($csv);
        $this->headers[ResponseHeader::CONTENT_DISPOSITION] = 'attachment; filename="applicants.csv"';
        $this->body = $stream;

        return $this;
    }
}
