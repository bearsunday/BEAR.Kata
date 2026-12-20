<?php

declare(strict_types=1);

namespace MyVendor\SalesImport\Exception;

use LogicException;

use function sprintf;

/** An import to run has lost its file, which the upload saves in the same transaction as the import. */
final class ImportFileNotFoundException extends LogicException
{
    public function __construct(string $importId)
    {
        parent::__construct(sprintf('Import %s has no file', $importId));
    }
}
