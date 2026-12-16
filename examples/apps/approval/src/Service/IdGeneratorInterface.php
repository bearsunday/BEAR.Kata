<?php

declare(strict_types=1);

namespace MyVendor\Approval\Service;

interface IdGeneratorInterface
{
    /** @return string A new UUID */
    public function next(): string;
}
