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
            '利用者がやることをリストに分ける' => [
                'uri' => 'app://self/lists#link=self:doCreateList?' . http_build_query(['listName' => '勉強']) . ',self:goListIndex',
                'code' => 200,
                'path' => '/lists',
                'body' => ['lists.8.listName' => '勉強', 'lists.8.openCount' => 0],
                'description' => '利用者がリストの一覧から新しいリスト「勉強」を作り、一覧に戻る。作ったリストは未完了 0 件で一覧の最後に出る。',
                'flow' => 'flow-user-split-lists',
            ],
            '利用者は同じ名前のリストを 2 つ作れない' => [
                'uri' => 'app://self/lists#link=self:doCreateList?' . http_build_query(['listName' => '仕事']),
                'code' => 409,
                'path' => '/lists',
                'body' => ['message' => 'List name is already used', 'listName' => '仕事'],
                'description' => '既にある名前「仕事」でリストを作ろうとすると 409 で断られる。',
                'flow' => 'flow-user-split-lists',
            ],
            '利用者が期日と優先度を付けて ToDo を書き留める' => [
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
            '利用者が終わっていない ToDo を期日の近い順に先に見る' => [
                'uri' => 'app://self/lists#link=self:goTodoList?listId=1',
                'code' => 200,
                'path' => '/todos',
                'body' => [
                    'listName' => '仕事',
                    'page' => 1,
                    'lastPage' => 2,
                    'todos.0.done' => false,
                    'todos.0.dueDate' => '2026-01-05',
                    'todos.12.done' => false,
                    'todos.12.dueDate' => '2026-02-08',
                    'todos.13.done' => false,
                    'todos.13.dueDate' => null,
                    'todos.17.done' => false,
                    'todos.18.done' => true,
                    'todos.18.dueDate' => '2026-01-11',
                ],
                'description' => '利用者がリストの一覧からリスト「仕事」を開く。未完了の ToDo が期日の近い順に並び、期日のないものがその後、完了した ToDo が最後に並ぶ。',
                'flow' => 'flow-user-pick-next',
            ],
            '利用者が次にやる ToDo を選ぶ' => [
                'uri' => 'app://self/lists#link=self:goTodoList?listId=1&done=0,self:goTodo?todoId=d447aebc-2c14-4666-9879-41d2f4d6914a',
                'code' => 200,
                'path' => '/todo',
                'body' => ['title' => '見積もりを送る', 'dueDate' => '2026-01-05', 'done' => false],
                'description' => '利用者がリスト「仕事」の未完了の ToDo だけを見て、期日がいちばん近い ToDo を開く。',
                'flow' => 'flow-user-pick-next',
            ],
            '利用者が ToDo を直しても、直さなかった項目は残る' => [
                'uri' => 'app://self/todos?listId=1#link=self:goTodo?todoId=d447aebc-2c14-4666-9879-41d2f4d6914a,self:doUpdateTodo?'
                    . http_build_query(['title' => '見積もりを送り直す', 'priority' => 'high']),
                'code' => 200,
                'path' => '/todo',
                'body' => [
                    'title' => '見積もりを送り直す',
                    'priority' => 'high',
                    'note' => '午前中に済ませる',
                    'dueDate' => '2026-01-05',
                    'done' => false,
                ],
                'description' => '利用者が ToDo の題名と優先度を直す。送らなかったメモと期日は前の値のまま出る。',
                'flow' => 'flow-user-edit-todo',
            ],
            '利用者が ToDo の期日を外す' => [
                'uri' => 'app://self/todos?listId=1#link=self:goTodo?todoId=d447aebc-2c14-4666-9879-41d2f4d6914a,self:doUpdateTodo?dueDate=',
                'code' => 200,
                'path' => '/todo',
                'body' => ['title' => '見積もりを送る', 'dueDate' => null, 'priority' => 'normal'],
                'description' => '利用者が ToDo の期日を空にして送り、期日を外す。題名と優先度は前の値のまま出る。',
                'flow' => 'flow-user-edit-todo',
            ],
            '利用者が終わった ToDo に印を付ける' => [
                'uri' => 'app://self/todos?listId=1#link=self:goTodo?todoId=d447aebc-2c14-4666-9879-41d2f4d6914a,self:doCompleteTodo',
                'code' => 200,
                'path' => '/todo',
                'body' => ['done' => true, 'completedAt' => '2026-01-15T09:00:00Z'],
                'description' => '利用者が終わった ToDo に完了の印を付ける。ToDo に完了日時が出る。',
                'flow' => 'flow-user-mark-done',
            ],
            '利用者が間違えて付けた印を外す' => [
                'uri' => 'app://self/todos?listId=1#link=self:goTodo?todoId=d447aebc-2c14-4666-9879-41d2f4d6914a'
                    . ',self:doCompleteTodo,self:doReopenTodo',
                'code' => 200,
                'path' => '/todo',
                'body' => ['done' => false, 'completedAt' => null],
                'description' => '利用者が間違えて付けた完了の印を外す。印と完了日時が消える。',
                'flow' => 'flow-user-unmark-done',
            ],
            '利用者が一覧から ToDo に印を付ける' => [
                'uri' => 'app://self/todos?listId=1#link=self:doCompleteTodo?todoId=d447aebc-2c14-4666-9879-41d2f4d6914a,self:goTodoList',
                'code' => 200,
                'path' => '/todos',
                'body' => [
                    'todos.16.done' => false,
                    'todos.17.todoId' => 'd447aebc-2c14-4666-9879-41d2f4d6914a',
                    'todos.17.done' => true,
                ],
                'description' => '利用者が一覧から ToDo に完了の印を付ける。その ToDo は未完了の ToDo の後ろ、完了した ToDo の先頭に移る。',
                'flow' => 'flow-user-mark-done',
            ],
            '利用者が要らなくなった ToDo を消す' => [
                'uri' => 'app://self/todos?listId=1#link=self:goTodo?todoId=d447aebc-2c14-4666-9879-41d2f4d6914a,self:doDeleteTodo',
                'code' => 200,
                'path' => '/todos',
                'body' => ['todos.0.todoId' => 'd557f480-07eb-4a87-a5d7-bc3e148a55f2', 'todos.0.title' => '採用面接の準備'],
                'description' => '利用者が要らなくなった ToDo を開いて消し、一覧に戻る。消した ToDo は出ず、次の ToDo が先頭に出る。',
                'flow' => 'flow-user-clean-up',
            ],
            '利用者は消した ToDo を開けない' => [
                'uri' => 'app://self/todos?listId=1#link=self:goTodo?todoId=d447aebc-2c14-4666-9879-41d2f4d6914a,self:doDeleteTodo'
                    . ',self:goTodo?todoId=d447aebc-2c14-4666-9879-41d2f4d6914a',
                'code' => 404,
                'path' => '/todo',
                'body' => ['message' => 'Todo not found'],
                'description' => '消した ToDo をもう一度開こうとすると 404 になる。',
                'flow' => 'flow-user-clean-up',
            ],
            '利用者が終わった ToDo をまとめて片付ける' => [
                'uri' => 'app://self/todos?listId=1#link=self:doClearCompleted,self:goTodoList?done=1',
                'code' => 200,
                'path' => '/todos',
                'body' => ['listName' => '仕事', 'todos' => []],
                'description' => '利用者がリスト「仕事」の完了した ToDo をまとめて消す。完了した ToDo だけを見ると 1 件も出ない。',
                'flow' => 'flow-user-clean-up',
            ],
            '利用者がリストの名前を直す' => [
                'uri' => 'app://self/todos?listId=7#link=self:doRenameList?' . http_build_query(['listName' => 'そのうち']),
                'code' => 200,
                'path' => '/todos',
                'body' => ['listId' => 7, 'listName' => 'そのうち'],
                'description' => '利用者がリスト「いつかやる」の名前を「そのうち」に変える。',
                'flow' => 'flow-user-rename-list',
            ],
            '利用者はリストの名前をほかのリストと同じ名前に直せない' => [
                'uri' => 'app://self/todos?listId=7#link=self:doRenameList?' . http_build_query(['listName' => '仕事']),
                'code' => 409,
                'path' => '/list-rename',
                'body' => ['message' => 'List name is already used', 'listName' => '仕事'],
                'description' => '既にある名前「仕事」には変えられず、409 で断られる。',
                'flow' => 'flow-user-rename-list',
            ],
            '利用者が要らなくなったリストを消す' => [
                'uri' => 'app://self/todos?listId=6#link=self:doDeleteList',
                'code' => 200,
                'path' => '/lists',
                'body' => ['lists.4.listName' => '旅行の準備', 'lists.5.listName' => 'いつかやる'],
                'description' => '利用者がリスト「引っ越し」を消してリストの一覧に戻る。一覧に「引っ越し」は出ない。',
                'flow' => 'flow-user-delete-list',
            ],
        ];
    }

    /**
     * Stories of a link the pages do not offer: a page shows doCompleteTodo only on an open todo.
     *
     * @return array<string, Story>
     */
    public static function apiOnly(): array
    {
        return [
            '利用者が印の付いた ToDo にもう一度印を付ける' => [
                'uri' => 'app://self/todo?todoId=0a85731b-741b-466b-8e2b-6553bf1da7bd#link=self:doCompleteTodo',
                'code' => 200,
                'path' => '/todo',
                'body' => ['done' => true, 'completedAt' => '2026-01-04T03:33:08Z'],
                'description' => '完了した ToDo にもう一度完了の印を付けても何も変わらない。完了日時は最初のまま出る。',
                'flow' => 'flow-user-mark-done',
            ],
        ];
    }
}
