<?php

declare(strict_types=1);

namespace MyVendor\Event\Resource\Page;

use BEAR\Csrf\Attribute\CsrfToken;
use BEAR\Csrf\Attribute\SameOrigin;
use BEAR\Resource\ResourceInterface;
use BEAR\Resource\ResourceObject;
use MyVendor\Event\Service\PageResponseInterface;

class Applications extends ResourceObject
{
    public function __construct(
        private readonly ResourceInterface $resource,
        private readonly PageResponseInterface $response,
    ) {
    }

    #[SameOrigin]
    #[CsrfToken]
    public function onPost(string $eventId, string $attendeeName, string $email, string $idempotencyKey): static
    {
        return $this->response->relay($this, $this->resource->post('app://self/applications', [
            'eventId' => $eventId,
            'attendeeName' => $attendeeName,
            'email' => $email,
            'idempotencyKey' => $idempotencyKey,
        ]));
    }
}
