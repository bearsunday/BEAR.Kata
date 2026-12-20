<?php

declare(strict_types=1);

namespace MyVendor\SalesImport\Factory;

use MyVendor\SalesImport\Entity\ProductSales;

final readonly class ProductSalesFactory
{
    public function factory(string $productName, int $quantity, int $amount): ProductSales
    {
        return new ProductSales($productName, $quantity, $amount);
    }
}
