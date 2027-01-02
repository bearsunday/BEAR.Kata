<?php

declare(strict_types=1);

namespace MyVendor\Event\Service;

interface IdGeneratorInterface
{
    /** @return string A new UUID */
    public function next(): string;
}
