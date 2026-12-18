<?php

declare(strict_types=1);

namespace MyVendor\SalesImport\Exception;

use RuntimeException;

final class NoticeLogException extends RuntimeException
{
    public function __construct(string $logFile)
    {
        parent::__construct('Cannot write the notice to ' . $logFile);
    }
}
