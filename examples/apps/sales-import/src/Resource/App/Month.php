<?php

declare(strict_types=1);

namespace MyVendor\SalesImport\Resource\App;

use BEAR\ApiDoc\Annotation\Alps;
use BEAR\Resource\Annotation\JsonSchema;
use BEAR\Resource\Annotation\Link;
use BEAR\Resource\Code;
use BEAR\Resource\ResourceObject;
use MyVendor\SalesImport\Entity\ProductSales;
use MyVendor\SalesImport\Query\MonthQueryInterface;

use function array_map;

#[Alps('Month')]
class Month extends ResourceObject
{
    public function __construct(
        private readonly MonthQueryInterface $month,
    ) {
    }

    #[Alps('goMonth')]
    #[Link(rel: 'goMonthList', href: 'app://self/months')]
    #[JsonSchema(schema: 'month.json', params: 'month.json')]
    public function onGet(string $month): static
    {
        $sales = $this->month->item($month);
        if ($sales->isEmpty()) {
            $this->code = Code::NOT_FOUND;
            $this->body = ['message' => 'No sales in the month', 'month' => $month];

            return $this;
        }

        $this->body = [
            'month' => $month,
            'monthTotal' => $sales->total(),
            'products' => array_map(static fn (ProductSales $p): array => [
                'productName' => $p->productName,
                'quantity' => $p->quantity,
                'amount' => $p->amount,
            ], $sales->products),
        ];

        return $this;
    }
}
