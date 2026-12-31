<?php

declare(strict_types=1);

namespace MyVendor\Event\Resource\Page;

use BEAR\RepositoryModule\Annotation\NoHttpCache;
use BEAR\Resource\ResourceInterface;
use BEAR\Resource\ResourceObject;
use MyVendor\Event\Service\PageResponseInterface;

use function is_resource;
use function stream_get_contents;

#[NoHttpCache]
class ApplicantsCsv extends ResourceObject
{
    public function __construct(
        private readonly ResourceInterface $resource,
        private readonly PageResponseInterface $response,
    ) {
    }

    /** The file as the app wrote it, always as a download. */
    public function onGet(string $eventId): static
    {
        $app = $this->resource->get('app://self/applicants-csv', ['eventId' => $eventId]);
        if (! is_resource($app->body)) {
            return $this->response->relay($this, $app);
        }

        $this->view = (string) stream_get_contents($app->body);
        $this->headers += $app->headers;

        return $this;
    }
}
