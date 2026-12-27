<?php

declare(strict_types=1);

namespace MyVendor\Todo\Resource\Page;

use BEAR\RepositoryModule\Annotation\Cacheable;
use BEAR\RepositoryModule\Annotation\DependsOn;
use BEAR\Resource\Annotation\Embed;
use BEAR\Resource\Code;
use BEAR\Resource\ResourceInterface;
use BEAR\Resource\ResourceObject;
use Koriym\HttpConstants\ResponseHeader;

use function array_filter;

#[Cacheable(expiry: 'never')]
class Todo extends ResourceObject
{
    public function __construct(
        private readonly ResourceInterface $resource,
    ) {
    }

    #[DependsOn(uri: 'app://self/todo?todoId={todoId}')]
    #[DependsOn(uri: 'app://self/todos?listId={listId}')]
    #[Embed(rel: '_self', src: 'app://self/todo{?todoId}')]
    public function onGet(string $todoId): static
    {
        return $this;
    }

    public function onPost(
        string $todoId,
        string|null $title = null,
        string|null $note = null,
        string|null $dueDate = null,
        string|null $priority = null,
    ): static {
        $sent = array_filter(
            ['title' => $title, 'note' => $note, 'dueDate' => $dueDate, 'priority' => $priority],
            static fn (string|null $value): bool => $value !== null,
        );

        $app = $this->resource->put('app://self/todo', ['todoId' => $todoId] + $sent);
        $this->code = $app->code;
        $this->body = $app->body;
        if ($app->code === Code::SEE_OTHER) {
            $this->headers[ResponseHeader::LOCATION] = $app->headers[ResponseHeader::LOCATION];
        }

        return $this;
    }
}
