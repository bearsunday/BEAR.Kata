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
        ];
    }
}
