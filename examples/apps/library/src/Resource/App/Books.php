<?php

declare(strict_types=1);

namespace MyVendor\Library\Resource\App;

use BEAR\ApiDoc\Annotation\Alps;
use BEAR\RepositoryModule\Annotation\NoHttpCache;
use BEAR\Resource\Annotation\JsonSchema;
use BEAR\Resource\Annotation\Link;
use BEAR\Resource\ResourceObject;
use MyVendor\Library\Attribute\RequiredPermission;
use MyVendor\Library\Entity\Availability;
use MyVendor\Library\Query\BookQueryInterface;
use MyVendor\Library\Service\Circulation\JapanCalendarInterface;
use MyVendor\Library\Service\Permission\Permission;
use Ray\AuraSqlModule\Pagerfanta\Page;

use function array_map;
use function assert;
use function ceil;
use function count;
use function max;
use function mb_scrub;
use function min;
use function preg_replace;

#[Alps('BookList')]
#[NoHttpCache]
class Books extends ResourceObject
{
    private const int PER_PAGE = 20;

    public function __construct(
        private readonly BookQueryInterface $book,
        private readonly JapanCalendarInterface $calendar,
    ) {
    }

    /** Spaces do not count, half or full width: 夏目漱石 finds 夏目 漱石. */
    #[Alps('goBookList')]
    #[RequiredPermission(Permission::Resident)]
    #[Link(rel: 'goBook', href: 'app://self/book{?bookId}')]
    #[Link(rel: 'goBookList', href: 'app://self/books{?keyword,page}')]
    #[Link(rel: 'goMyShelf', href: 'app://self/my-shelf')]
    #[JsonSchema(schema: 'bookList.json', params: 'books.json')]
    public function onGet(string $keyword = '', int $page = 1): static
    {
        $keyword = mb_scrub($keyword);
        $pages = $this->book->list((string) preg_replace('/\s+/u', '', $keyword), $this->calendar->today(), self::PER_PAGE);
        $lastPage = max(1, (int) ceil(count($pages) / self::PER_PAGE));
        $page = min(max(1, $page), $lastPage);
        $current = $pages[$page];
        assert($current instanceof Page);
        /** @var list<array{bookId: int, title: string, author: string, waitingCount: int, loanId: string|null}> $rows */
        $rows = $current->data;
        $this->body = [
            'keyword' => $keyword,
            'page' => $page,
            'lastPage' => $lastPage,
            'books' => array_map(static fn (array $row): array => [
                'bookId' => $row['bookId'],
                'title' => $row['title'],
                'author' => $row['author'],
                'availability' => Availability::of($row['loanId'] !== null, $row['waitingCount'])->value,
            ], $rows),
        ];

        return $this;
    }
}
