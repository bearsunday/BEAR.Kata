<?php

declare(strict_types=1);

namespace MyVendor\Library\Rule;

use PHPUnit\Framework\Attributes\DataProvider;

use function array_column;
use function sort;
use function str_repeat;

/** 題名か著者の一部で探す */
final class SearchTest extends RuleTestCase
{
    /** @return array<string, array{string, list<int>}> */
    public static function keywords(): array
    {
        return [
            'part of a title' => ['三四', [21]],
            'part of an author' => ['芥川', [6, 16]],
            'a space in the word' => ['夏目 漱石 ', [1, 2, 22, 21, 12, 3]],
            'a full-width space' => ['樋口　一葉', [19]],
            'upper case' => ['HEMINGWAY', [14]],
            'a percent sign is a character' => ['100%', [15]],
            'a percent sign alone' => ['%', [15]],
            'an underscore' => ['_', []],
            'a quote' => ["'", []],
            'the end of a title does not run into the author' => ['こころ夏目', []],
        ];
    }

    /** @param list<int> $bookIds */
    #[DataProvider('keywords')]
    public function testKeyword(string $keyword, array $bookIds): void
    {
        $found = $this->found($keyword);
        sort($found);
        sort($bookIds);
        $this->assertSame($bookIds, $found);
    }

    public function testNoWordAndSpacesAloneListEveryBookByTwenty(): void
    {
        $this->assertCount(20, $this->found(''));
        $this->assertCount(20, $this->found(' 　'));
        $page = $this->body(self::HANAKO, '/books', ['page' => 2]);
        $this->assertIsArray($page['books']);
        $this->assertCount(6, $page['books']);
        $this->assertSame(2, $page['lastPage']);
    }

    public function testAPageOutOfRangeIsTheNearestOne(): void
    {
        $this->assertSame(2, $this->body(self::HANAKO, '/books', ['page' => 99])['page']);
        $this->assertSame(1, $this->body(self::HANAKO, '/books', ['page' => -1])['page']);
    }

    public function testInvalidUtf8IsNotAnError(): void
    {
        $this->assertSame([], $this->found("\xff"));
        $this->assertSame([], $this->found(str_repeat('あ', 100)));
    }

    /** @return list<int> */
    private function found(string $keyword): array
    {
        /** @var list<array{bookId: int}> $books */
        $books = $this->body(self::HANAKO, '/books', ['keyword' => $keyword])['books'];

        return array_column($books, 'bookId');
    }
}
