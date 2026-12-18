<?php

declare(strict_types=1);

namespace MyVendor\SalesImport\Exception;

use RuntimeException;

/** The lock file that keeps two runs of the imports apart cannot be opened. */
final class RunImportsLockException extends RuntimeException
{
    public function __construct(string $lockFile)
    {
        parent::__construct('Cannot open ' . $lockFile);
    }
}
