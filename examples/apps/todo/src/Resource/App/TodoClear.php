<?php

declare(strict_types=1);

namespace MyVendor\Todo\Resource\App;

use BEAR\ApiDoc\Annotation\Alps;
use BEAR\RepositoryModule\Annotation\Purge;
use BEAR\Resource\Code;
use BEAR\Resource\ResourceObject;
use Koriym\HttpConstants\ResponseHeader;
use MyVendor\Todo\Query\ListQueryInterface;
use MyVendor\Todo\Query\TodoCommandInterface;

class TodoClear extends ResourceObject
{
    public function __construct(
        private readonly ListQueryInterface $list,
        private readonly TodoCommandInterface $todoCmd,
    ) {
    }

    #[Alps('doClearCompleted')]
    #[Purge(uri: 'app://self/todos?listId={listId}')]
    public function onDelete(int $listId): static
    {
        if ($this->list->item($listId) === null) {
            $this->code = Code::NOT_FOUND;
            $this->body = ['message' => 'List not found', 'listId' => $listId];

            return $this;
        }

        $this->todoCmd->clear($listId);
        $this->code = Code::SEE_OTHER;
        $this->headers[ResponseHeader::LOCATION] = '/todos?listId=' . $listId;
        $this->body = ['listId' => $listId];

        return $this;
    }
}
