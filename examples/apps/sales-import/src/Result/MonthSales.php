<?php

declare(strict_types=1);

namespace MyVendor\SalesImport\Result;

use ArrayIterator;
use Countable;
use IteratorAggregate;
use MyVendor\SalesImport\Entity\ProductSales;
use Override;
use Ray\MediaQuery\Result\PostQueryContext;
use Ray\MediaQuery\Result\PostQueryInterface;

use function array_map;
use function array_sum;
use function count;

/**
 * The products of one month, largest amount first, and the month's total.
 *
 * @implements IteratorAggregate<int, ProductSales>
 */
final readonly class MonthSales implements PostQueryInterface, IteratorAggregate, Countable
{
    /** @param list<ProductSales> $products */
    public function __construct(
        public array $products,
    ) {
    }

    #[Override]
    public static function fromContext(PostQueryContext $context): static
    {
        /** @var list<ProductSales> $products */
        $products = $context->rows;

        return new static($products);
    }

    /** The sum of the amounts in yen; returns are already negative. */
    public function total(): int
    {
        return array_sum(array_map(static fn (ProductSales $p): int => $p->amount, $this->products));
    }

    public function isEmpty(): bool
    {
        return $this->products === [];
    }

    #[Override]
    public function count(): int
    {
        return count($this->products);
    }

    /** @return ArrayIterator<int, ProductSales> */
    #[Override]
    public function getIterator(): ArrayIterator
    {
        return new ArrayIterator($this->products);
    }
}
