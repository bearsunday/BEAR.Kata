<?php

declare(strict_types=1);

namespace MyVendor\Approval\Story;

use function http_build_query;

/**
 * Ids are those of var/fake.
 *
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
    public const int APPLICANT = 1;
    public const int APPROVER = 2;

    /** The user of var/fake/user.jsonl who signs in for a row; the applicant unless listed. */
    public static function actor(string $title): int
    {
        return self::APPLICANT;
    }

    /** @return array<string, Story> */
    public static function followable(): array
    {
        return [
            '申請者が稟議を下書きとして書き留める' => [
                'uri' => 'app://self/requests#link=self:doCreateRequest?' . http_build_query([
                    'title' => '大阪出張の宿泊費',
                    'body' => '2 泊分です。',
                    'amount' => 18000,
                ]),
                'code' => 200,
                'path' => '/request',
                'body' => ['status' => 'draft', 'title' => '大阪出張の宿泊費', 'amount' => 18000],
                'description' => '申請者が題名・内容・金額を書いて、下書きの稟議を作る。',
                'flow' => 'flow-applicant-draft-request',
            ],
        ];
    }

    /** @return array<string, Story> */
    public static function apiOnly(): array
    {
        return [];
    }
}
