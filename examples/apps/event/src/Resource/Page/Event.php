<?php

declare(strict_types=1);

namespace MyVendor\Event\Resource\Page;

use BEAR\RepositoryModule\Annotation\NoHttpCache;
use BEAR\Resource\Code;
use BEAR\Resource\ResourceInterface;
use BEAR\Resource\ResourceObject;
use MyVendor\Event\Service\IdGeneratorInterface;
use MyVendor\Event\Service\MarkdownRendererInterface;
use MyVendor\Event\Service\PageResponseInterface;

#[NoHttpCache]
class Event extends ResourceObject
{
    public function __construct(
        private readonly ResourceInterface $resource,
        private readonly PageResponseInterface $response,
        private readonly MarkdownRendererInterface $markdown,
        private readonly IdGeneratorInterface $idGenerator,
    ) {
    }

    /** The key makes a form that is sent twice one application (app://self/applications). */
    public function onGet(string $eventId): static
    {
        $this->response->relay($this, $this->resource->get('app://self/event', ['eventId' => $eventId]));
        if ($this->code !== Code::OK) {
            return $this;
        }

        /** @var array{description: string} $event */
        $event = $this->body;
        $this->body = $event + [
            'descriptionHtml' => $this->markdown->render($event['description']),
            'idempotencyKey' => $this->idGenerator->next(),
        ];

        return $this;
    }
}
