<?php

declare(strict_types=1);

namespace MyVendor\SalesImport\Entity;

/** The quantity and the amount of one product in one month. */
final readonly class ProductSales
{
    public function __construct(
        public string $productName,
        public int $quantity,
        public int $amount,
    ) {
    }
}
