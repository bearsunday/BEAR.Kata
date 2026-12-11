<?php

declare(strict_types=1);

namespace MyVendor\Todo\Story;

use function http_build_query;

/**
 * @psalm-type Story = array{
 *     uri: string,
 *     code: int,
 *     path: string,
 *     body: array<string, mixed>,
 *     description?: string,
 *     flow?: string|list<string>,
 *     notes?: array<string, string>
 * }
 */
final class Stories
{
    /** @return array<string, Story> */
    public static function followable(): array
    {
        return [
            'user splits todos into lists' => [
                'uri' => 'app://self/lists#link=self:doCreateList?' . http_build_query(['listName' => '勉強']) . ',self:goListIndex',
                'code' => 200,
                'path' => '/lists',
                'body' => ['lists.8.listName' => '勉強', 'lists.8.openCount' => 0],
                'description' => '利用者がリストの一覧から新しいリスト「勉強」を作り、一覧に戻る。作ったリストは未完了 0 件で一覧の最後に出る。',
                'flow' => 'flow-user-split-lists',
            ],
            'user cannot reuse a list name' => [
                'uri' => 'app://self/lists#link=self:doCreateList?' . http_build_query(['listName' => '仕事']),
                'code' => 409,
                'path' => '/lists',
                'body' => ['message' => 'List name is already used', 'listName' => '仕事'],
                'description' => '既にある名前「仕事」でリストを作ろうとすると 409 で断られる。',
                'flow' => 'flow-user-split-lists',
            ],
            'user writes a todo with a due date and priority' => [
                'uri' => 'app://self/todos?listId=2#link=self:doCreateTodo?'
                    . http_build_query(['title' => '歯医者の予約', 'dueDate' => '2026-01-20', 'priority' => 'high']),
                'code' => 200,
                'path' => '/todo',
                'body' => [
                    'listId' => 2,
                    'title' => '歯医者の予約',
                    'note' => null,
                    'dueDate' => '2026-01-20',
                    'priority' => 'high',
                    'done' => false,
                    'completedAt' => null,
                ],
                'description' => '利用者がリスト「私用」に、期日と優先度を付けた ToDo を足す。足した ToDo は未完了で、期日と優先度が出る。',
                'flow' => 'flow-user-write-todo',
            ],
        ];
    }
}
