<?php

declare(strict_types=1);

namespace MyVendor\SalesImport\Entity;

/** What became of one row of an uploaded file. */
final readonly class ImportLine
{
    public const string IMPORTED = 'imported';
    public const string DUPLICATE = 'duplicate';
    public const string FAILED = 'failed';

    public function __construct(
        public int $rowNumber,
        public string $outcome,
        public string|null $rowText,
        public string|null $failReason,
    ) {
    }
}
