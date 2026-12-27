<?php

declare(strict_types=1);

namespace MyVendor\Todo\Resource\App;

use BEAR\ApiDoc\Annotation\Alps;
use BEAR\RepositoryModule\Annotation\Purge;
use BEAR\Resource\Code;
use BEAR\Resource\ResourceObject;
use Koriym\HttpConstants\ResponseHeader;
use MyVendor\Todo\Query\TodoCommandInterface;
use MyVendor\Todo\Query\TodoQueryInterface;

class TodoReopen extends ResourceObject
{
    public function __construct(
        private readonly TodoQueryInterface $todo,
        private readonly TodoCommandInterface $todoCmd,
    ) {
    }

    #[Alps('doReopenTodo')]
    #[Purge(uri: 'app://self/todo?todoId={todoId}')]
    public function onPut(string $todoId): static
    {
        $todo = $this->todo->item($todoId);
        if ($todo === null) {
            $this->code = Code::NOT_FOUND;
            $this->body = ['message' => 'Todo not found', 'todoId' => $todoId];

            return $this;
        }

        $this->todoCmd->reopen($todoId);
        $this->code = Code::SEE_OTHER;
        $this->headers[ResponseHeader::LOCATION] = '/todo?todoId=' . $todo->todoId;
        $this->body = ['todoId' => $todoId];

        return $this;
    }
}
