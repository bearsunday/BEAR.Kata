<?php

declare(strict_types=1);

namespace MyVendor\SalesImport\Notice;

/** The mail that tells the manager an import has finished. */
final readonly class ImportNotice
{
    public function __construct(
        public string $subject,
        public string $body,
    ) {
    }
}
