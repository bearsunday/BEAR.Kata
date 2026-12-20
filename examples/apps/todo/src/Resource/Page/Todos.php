<?php

declare(strict_types=1);

namespace MyVendor\Todo\Resource\Page;

use BEAR\Resource\Annotation\Embed;
use BEAR\Resource\Code;
use BEAR\Resource\ResourceInterface;
use BEAR\Resource\ResourceObject;
use Koriym\HttpConstants\ResponseHeader;

class Todos extends ResourceObject
{
    public function __construct(
        private readonly ResourceInterface $resource,
    ) {
    }

    /** @param int|null $done 1 for completed todos only, 0 for open ones only */
    #[Embed(rel: '_self', src: 'app://self/todos{?listId,done,page}')]
    public function onGet(int $listId, int|null $done = null, int $page = 1): static
    {
        $this->body += ['doneFilter' => $done];

        return $this;
    }

    public function onPost(int $listId, string $title, string $note = '', string $dueDate = '', string $priority = 'normal'): static
    {
        $app = $this->resource->post('app://self/todos', [
            'listId' => $listId,
            'title' => $title,
            'note' => $note,
            'dueDate' => $dueDate,
            'priority' => $priority,
        ]);
        if ($app->code === Code::CREATED) {
            $this->code = Code::SEE_OTHER;
            $this->headers[ResponseHeader::LOCATION] = $app->headers[ResponseHeader::LOCATION];

            return $this;
        }

        $this->code = $app->code;
        $this->body = $app->body;

        return $this;
    }
}
