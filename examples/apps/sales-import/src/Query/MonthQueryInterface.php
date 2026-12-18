<?php

declare(strict_types=1);

namespace MyVendor\SalesImport\Query;

use MyVendor\SalesImport\Factory\ProductSalesFactory;
use MyVendor\SalesImport\Result\MonthSales;
use Ray\MediaQuery\Annotation\DbQuery;
use Ray\MediaQuery\Annotation\Pager;
use Ray\MediaQuery\PagesInterface;

interface MonthQueryInterface
{
    /** Months with sales and their totals, latest first. */
    #[DbQuery('month_list')]
    #[Pager(perPage: 'perPage')]
    public function list(int $perPage = 20): PagesInterface;

    /** The products of the month, largest amount first. */
    #[DbQuery('month_item', factory: ProductSalesFactory::class)]
    public function item(string $month): MonthSales;
}
