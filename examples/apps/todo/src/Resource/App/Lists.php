<?php

declare(strict_types=1);

namespace MyVendor\Todo\Resource\App;

use BEAR\ApiDoc\Annotation\Alps;
use BEAR\Resource\Annotation\JsonSchema;
use BEAR\Resource\Annotation\Link;
use BEAR\Resource\Code;
use BEAR\Resource\ResourceObject;
use Koriym\HttpConstants\ResponseHeader;
use MyVendor\Todo\Entity\TodoList;
use MyVendor\Todo\Query\ListCommandInterface;
use MyVendor\Todo\Query\ListQueryInterface;

use function array_map;
use function assert;

#[Alps('ListIndex')]
class Lists extends ResourceObject
{
    private const int CONFLICT = 409;

    public function __construct(
        private readonly ListQueryInterface $list,
        private readonly ListCommandInterface $listCmd,
    ) {
    }

    #[Alps('goListIndex')]
    #[Link(rel: 'goTodoList', href: 'app://self/todos{?listId}')]
    #[Link(rel: 'doCreateList', href: 'app://self/lists', method: 'post')]
    #[JsonSchema('listIndex.json')]
    public function onGet(): static
    {
        $this->body = [
            'lists' => array_map(static fn (TodoList $list): array => [
                'listId' => $list->listId,
                'listName' => $list->listName,
                'openCount' => $list->openCount,
            ], $this->list->list()),
        ];

        return $this;
    }

    #[Alps('doCreateList')]
    #[JsonSchema(schema: 'list.json', params: 'list_create.json')]
    public function onPost(string $listName): static
    {
        if ($this->list->byName($listName) !== null) {
            $this->code = self::CONFLICT;
            $this->body = ['message' => 'List name is already used', 'listName' => $listName];

            return $this;
        }

        $this->listCmd->add($listName);
        $created = $this->list->byName($listName);
        assert($created !== null);

        $this->code = Code::CREATED;
        $this->headers[ResponseHeader::LOCATION] = '/todos?listId=' . $created->listId;
        $this->body = ['listId' => $created->listId, 'listName' => $created->listName];

        return $this;
    }
}
