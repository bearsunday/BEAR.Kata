<?php

declare(strict_types=1);

namespace MyVendor\SalesImport\Service;

interface IdGeneratorInterface
{
    /** @return string A new UUID */
    public function next(): string;
}
