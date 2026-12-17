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
 *     files?: array<string, string>,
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
            'User splits todos into lists' => [
                'uri' => 'app://self/lists#link=self:doCreateList?' . http_build_query(['listName' => 'Study']) . ',self:goListIndex',
                'code' => 200,
                'path' => '/lists',
                'body' => ['lists.8.listName' => 'Study', 'lists.8.openCount' => 0],
                'description' => 'The user creates a new list "Study" from the list of lists and goes back to the list of lists. The new list comes last with 0 open todos.',
                'flow' => 'flow-user-split-lists',
            ],
            'User cannot create two lists with the same name' => [
                'uri' => 'app://self/lists#link=self:doCreateList?' . http_build_query(['listName' => 'Work']),
                'code' => 409,
                'path' => '/lists',
                'body' => ['message' => 'List name is already used', 'listName' => 'Work'],
                'description' => 'Creating a list with the existing name "Work" is refused with 409.',
                'flow' => 'flow-user-split-lists',
            ],
            'User writes down a todo with a due date and a priority' => [
                'uri' => 'app://self/todos?listId=2#link=self:doCreateTodo?'
                    . http_build_query(['title' => 'Dentist appointment', 'dueDate' => '2026-01-20', 'priority' => 'high']),
                'code' => 200,
                'path' => '/todo',
                'body' => [
                    'listId' => 2,
                    'title' => 'Dentist appointment',
                    'note' => null,
                    'dueDate' => '2026-01-20',
                    'priority' => 'high',
                    'done' => false,
                    'completedAt' => null,
                ],
                'description' => 'The user adds a todo with a due date and a priority to the list "Personal". The new todo is not done and shows the due date and the priority.',
                'flow' => 'flow-user-write-todo',
            ],
            'User sees the todos that are not done first, nearest due date first' => [
                'uri' => 'app://self/lists#link=self:goTodoList?listId=1',
                'code' => 200,
                'path' => '/todos',
                'body' => [
                    'listName' => 'Work',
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
                'description' => 'The user opens the list "Work" from the list of lists. Open todos come in order of the nearest due date, those without a due date follow, and done todos come last.',
                'flow' => 'flow-user-pick-next',
            ],
            'User picks the next todo' => [
                'uri' => 'app://self/lists#link=self:goTodoList?listId=1&done=0,self:goTodo?todoId=d447aebc-2c14-4666-9879-41d2f4d6914a',
                'code' => 200,
                'path' => '/todo',
                'body' => ['title' => 'Send the estimate', 'dueDate' => '2026-01-05', 'done' => false],
                'description' => 'The user looks at only the open todos of the list "Work" and opens the one with the nearest due date.',
                'flow' => 'flow-user-pick-next',
            ],
            'User edits a todo and the fields left alone stay' => [
                'uri' => 'app://self/todos?listId=1#link=self:goTodo?todoId=d447aebc-2c14-4666-9879-41d2f4d6914a,self:doUpdateTodo?'
                    . http_build_query(['title' => 'Resend the estimate', 'priority' => 'high']),
                'code' => 200,
                'path' => '/todo',
                'body' => [
                    'title' => 'Resend the estimate',
                    'priority' => 'high',
                    'note' => 'Do it in the morning',
                    'dueDate' => '2026-01-05',
                    'done' => false,
                ],
                'description' => 'The user changes the title and the priority of a todo. The note and the due date that were not sent keep their previous values.',
                'flow' => 'flow-user-edit-todo',
            ],
            'User removes the due date of a todo' => [
                'uri' => 'app://self/todos?listId=1#link=self:goTodo?todoId=d447aebc-2c14-4666-9879-41d2f4d6914a,self:doUpdateTodo?dueDate=',
                'code' => 200,
                'path' => '/todo',
                'body' => ['title' => 'Send the estimate', 'dueDate' => null, 'priority' => 'normal'],
                'description' => 'The user sends an empty due date to remove it. The title and the priority keep their previous values.',
                'flow' => 'flow-user-edit-todo',
            ],
            'User marks a finished todo as done' => [
                'uri' => 'app://self/todos?listId=1#link=self:goTodo?todoId=d447aebc-2c14-4666-9879-41d2f4d6914a,self:doCompleteTodo',
                'code' => 200,
                'path' => '/todo',
                'body' => ['done' => true, 'completedAt' => '2026-01-15T09:00:00Z'],
                'description' => 'The user marks a finished todo as done. The todo shows the completion time.',
                'flow' => 'flow-user-mark-done',
            ],
            'User unmarks a todo marked by mistake' => [
                'uri' => 'app://self/todos?listId=1#link=self:goTodo?todoId=d447aebc-2c14-4666-9879-41d2f4d6914a'
                    . ',self:doCompleteTodo,self:doReopenTodo',
                'code' => 200,
                'path' => '/todo',
                'body' => ['done' => false, 'completedAt' => null],
                'description' => 'The user unmarks a todo marked as done by mistake. The mark and the completion time are gone.',
                'flow' => 'flow-user-unmark-done',
            ],
            'User marks a todo as done from the list' => [
                'uri' => 'app://self/todos?listId=1#link=self:doCompleteTodo?todoId=d447aebc-2c14-4666-9879-41d2f4d6914a,self:goTodoList',
                'code' => 200,
                'path' => '/todos',
                'body' => [
                    'todos.16.done' => false,
                    'todos.17.todoId' => 'd447aebc-2c14-4666-9879-41d2f4d6914a',
                    'todos.17.done' => true,
                ],
                'description' => 'The user marks a todo as done from the list. It moves behind the open todos, to the front of the done todos.',
                'flow' => 'flow-user-mark-done',
            ],
            'User deletes a todo no longer needed' => [
                'uri' => 'app://self/todos?listId=1#link=self:goTodo?todoId=d447aebc-2c14-4666-9879-41d2f4d6914a,self:doDeleteTodo',
                'code' => 200,
                'path' => '/todos',
                'body' => ['todos.0.todoId' => 'd557f480-07eb-4a87-a5d7-bc3e148a55f2', 'todos.0.title' => 'Prepare for the interview'],
                'description' => 'The user opens a todo no longer needed, deletes it and goes back to the list. The deleted todo is gone and the next todo comes first.',
                'flow' => 'flow-user-clean-up',
            ],
            'User cannot open a deleted todo' => [
                'uri' => 'app://self/todos?listId=1#link=self:goTodo?todoId=d447aebc-2c14-4666-9879-41d2f4d6914a,self:doDeleteTodo'
                    . ',self:goTodo?todoId=d447aebc-2c14-4666-9879-41d2f4d6914a',
                'code' => 404,
                'path' => '/todo',
                'body' => ['message' => 'Todo not found'],
                'description' => 'Opening a deleted todo again gives 404.',
                'flow' => 'flow-user-clean-up',
            ],
            'User clears the done todos in bulk' => [
                'uri' => 'app://self/todos?listId=1#link=self:doClearCompleted,self:goTodoList?done=1',
                'code' => 200,
                'path' => '/todos',
                'body' => ['listName' => 'Work', 'todos' => []],
                'description' => 'The user deletes the done todos of the list "Work" in bulk. Looking at only the done todos shows none.',
                'flow' => 'flow-user-clean-up',
            ],
            'User renames a list' => [
                'uri' => 'app://self/todos?listId=7#link=self:doRenameList?' . http_build_query(['listName' => 'Later']),
                'code' => 200,
                'path' => '/todos',
                'body' => ['listId' => 7, 'listName' => 'Later'],
                'description' => 'The user renames the list "Someday" to "Later".',
                'flow' => 'flow-user-rename-list',
            ],
            'User cannot rename a list to the name of another list' => [
                'uri' => 'app://self/todos?listId=7#link=self:doRenameList?' . http_build_query(['listName' => 'Work']),
                'code' => 409,
                'path' => '/list-rename',
                'body' => ['message' => 'List name is already used', 'listName' => 'Work'],
                'description' => 'Renaming to the existing name "Work" is refused with 409.',
                'flow' => 'flow-user-rename-list',
            ],
            'User deletes a list no longer needed' => [
                'uri' => 'app://self/todos?listId=6#link=self:doDeleteList',
                'code' => 200,
                'path' => '/lists',
                'body' => ['lists.4.listName' => 'Trip prep', 'lists.5.listName' => 'Someday'],
                'description' => 'The user deletes the list "Moving" and goes back to the list of lists. "Moving" is no longer listed.',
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
            'User marks a todo that is already marked' => [
                'uri' => 'app://self/todo?todoId=0a85731b-741b-466b-8e2b-6553bf1da7bd#link=self:doCompleteTodo',
                'code' => 200,
                'path' => '/todo',
                'body' => ['done' => true, 'completedAt' => '2026-01-04T03:33:08Z'],
                'description' => 'Marking a done todo as done again changes nothing. The completion time stays the first one.',
                'flow' => 'flow-user-mark-done',
            ],
        ];
    }
}
