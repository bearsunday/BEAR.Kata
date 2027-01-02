<?php

declare(strict_types=1);

namespace MyVendor\Event\Resource\Page;

use BEAR\Csrf\Attribute\CsrfToken;
use BEAR\Csrf\Attribute\SameOrigin;
use BEAR\Resource\ResourceInterface;
use BEAR\Resource\ResourceObject;
use MyVendor\Event\Service\EventFormInterface;
use MyVendor\Event\Service\PageResponseInterface;

class EventEdit extends ResourceObject
{
    public function __construct(
        private readonly ResourceInterface $resource,
        private readonly PageResponseInterface $response,
        private readonly EventFormInterface $form,
    ) {
    }

    /** @param string $shown What the form showed before the organizer changed it */
    #[SameOrigin]
    #[CsrfToken]
    public function onPost(
        string $eventId,
        string|null $title = null,
        string|null $startsAt = null,
        string|null $endsAt = null,
        string|null $place = null,
        string|null $capacity = null,
        string|null $description = null,
        string $shown = '',
    ): static {
        $changed = $this->form->changed([
            'title' => $title,
            'startsAt' => $startsAt,
            'endsAt' => $endsAt,
            'place' => $place,
            'capacity' => $capacity,
            'description' => $description,
        ], $shown);

        return $this->response->relay($this, $this->resource->put('app://self/event-edit', ['eventId' => $eventId] + $changed));
    }
}
