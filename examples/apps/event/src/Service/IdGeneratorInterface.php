<?php

declare(strict_types=1);

namespace MyVendor\Event\Service;

interface IdGeneratorInterface
{
    /** @return string A new UUID */
    public function next(): string;

    /** @return string The UUID of the name: always the same one, and another one for another name */
    public function of(string $name): string;
}
