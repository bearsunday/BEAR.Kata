<?php

declare(strict_types=1);

namespace MyVendor\Event\Resource\Page;

use BEAR\RepositoryModule\Annotation\NoHttpCache;
use BEAR\Resource\Code;
use BEAR\Resource\ResourceInterface;
use BEAR\Resource\ResourceObject;
use MyVendor\Event\Service\EventFormInterface;
use MyVendor\Event\Service\MarkdownRendererInterface;
use MyVendor\Event\Service\PageResponseInterface;

#[NoHttpCache]
class OrganizerEvent extends ResourceObject
{
    public function __construct(
        private readonly ResourceInterface $resource,
        private readonly PageResponseInterface $response,
        private readonly MarkdownRendererInterface $markdown,
        private readonly EventFormInterface $form,
    ) {
    }

    public function onGet(string $eventId): static
    {
        $this->response->relay($this, $this->resource->get('app://self/organizer-event', ['eventId' => $eventId]));
        if ($this->code !== Code::OK) {
            return $this;
        }

        /** @var array<string, mixed>&array{description: string, ...} $event */
        $event = $this->body;
        $values = $this->form->values($event);
        $this->body = $event + [
            'descriptionHtml' => $this->markdown->render($event['description']),
            'values' => $values,
            'shown' => $this->form->shown($values),
        ];

        return $this;
    }
}
