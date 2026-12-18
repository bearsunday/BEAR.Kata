<?php

declare(strict_types=1);

namespace MyVendor\SalesImport\Service\Import;

use function implode;

/** One row of the register's CSV that can go into the sales. */
final readonly class SaleRow
{
    public function __construct(
        public string $saleDate,
        public string $receiptNumber,
        public string $receiptLineNumber,
        public string $productName,
        public int $quantity,
        public int $amount,
    ) {
    }

    /** The same line of the same receipt on the same day is the same sale. */
    public function key(): string
    {
        return implode("\0", [$this->saleDate, $this->receiptNumber, $this->receiptLineNumber]);
    }
}
