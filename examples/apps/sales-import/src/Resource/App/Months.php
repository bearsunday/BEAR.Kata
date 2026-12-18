<?php

declare(strict_types=1);

namespace MyVendor\SalesImport\Resource\App;

use BEAR\ApiDoc\Annotation\Alps;
use BEAR\Resource\Annotation\JsonSchema;
use BEAR\Resource\Annotation\Link;
use BEAR\Resource\ResourceObject;
use MyVendor\SalesImport\Query\MonthQueryInterface;
use Ray\AuraSqlModule\Pagerfanta\Page;

use function array_map;
use function assert;
use function ceil;
use function count;
use function max;
use function min;

#[Alps('MonthList')]
class Months extends ResourceObject
{
    private const int PER_PAGE = 20;

    public function __construct(
        private readonly MonthQueryInterface $month,
    ) {
    }

    #[Alps('goMonthList')]
    #[Link(rel: 'goMonth', href: 'app://self/month{?month}')]
    #[Link(rel: 'goMonthList', href: 'app://self/months{?page}')]
    #[Link(rel: 'goImportList', href: 'app://self/imports')]
    #[JsonSchema('monthList.json')]
    public function onGet(int $page = 1): static
    {
        $pages = $this->month->list(self::PER_PAGE);
        $lastPage = max(1, (int) ceil(count($pages) / self::PER_PAGE));
        $page = min(max(1, $page), $lastPage);
        $monthPage = $pages[$page];
        assert($monthPage instanceof Page);
        /** @var list<array{month: string, month_total: int|string}> $rows */
        $rows = $monthPage->data;
        $this->body = [
            'page' => $page,
            'lastPage' => $lastPage,
            'months' => array_map(static fn (array $row): array => [
                'month' => $row['month'],
                'monthTotal' => (int) $row['month_total'],
            ], $rows),
        ];

        return $this;
    }
}
