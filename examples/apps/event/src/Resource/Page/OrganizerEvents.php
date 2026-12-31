<?php

declare(strict_types=1);

namespace MyVendor\Event\Resource\Page;

use BEAR\Csrf\Attribute\CsrfToken;
use BEAR\Csrf\Attribute\SameOrigin;
use BEAR\RepositoryModule\Annotation\NoHttpCache;
use BEAR\Resource\ResourceInterface;
use BEAR\Resource\ResourceObject;
use MyVendor\Event\Service\EventFormInterface;
use MyVendor\Event\Service\PageResponseInterface;

#[NoHttpCache]
class OrganizerEvents extends ResourceObject
{
    public function __construct(
        private readonly ResourceInterface $resource,
        private readonly PageResponseInterface $response,
        private readonly EventFormInterface $form,
    ) {
    }

    public function onGet(int $page = 1): static
    {
        return $this->response->relay($this, $this->resource->get('app://self/organizer-events', ['page' => $page]));
    }

    #[SameOrigin]
    #[CsrfToken]
    public function onPost(string $title, string $startsAt, string $endsAt, string $place, string $capacity, string $description): static
    {
        return $this->response->relay($this, $this->resource->post('app://self/organizer-events', $this->form->arguments([
            'title' => $title,
            'startsAt' => $startsAt,
            'endsAt' => $endsAt,
            'place' => $place,
            'capacity' => $capacity,
            'description' => $description,
        ])));
    }
}
