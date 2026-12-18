<?php

declare(strict_types=1);

namespace MyVendor\Todo\Resource\App;

use BEAR\ApiDoc\Annotation\Alps;
use BEAR\Resource\Annotation\JsonSchema;
use BEAR\Resource\Code;
use BEAR\Resource\ResourceObject;
use Koriym\HttpConstants\ResponseHeader;
use MyVendor\Todo\Query\ListCommandInterface;
use MyVendor\Todo\Query\ListQueryInterface;

class ListRename extends ResourceObject
{
    private const int CONFLICT = 409;

    public function __construct(
        private readonly ListQueryInterface $list,
        private readonly ListCommandInterface $listCmd,
    ) {
    }

    #[Alps('doRenameList')]
    #[JsonSchema(schema: 'list.json', params: 'list_update.json')]
    public function onPut(int $listId, string $listName): static
    {
        if ($this->list->item($listId) === null) {
            $this->code = Code::NOT_FOUND;
            $this->body = ['message' => 'List not found', 'listId' => $listId];

            return $this;
        }

        $sameName = $this->list->byName($listName);
        if ($sameName !== null && $sameName->listId !== $listId) {
            $this->code = self::CONFLICT;
            $this->body = ['message' => 'List name is already used', 'listName' => $listName];

            return $this;
        }

        $this->listCmd->update($listId, $listName);
        $this->code = Code::SEE_OTHER;
        $this->headers[ResponseHeader::LOCATION] = '/todos?listId=' . $listId;
        $this->body = [];

        return $this;
    }
}
