<?php

declare(strict_types=1);

namespace MyVendor\Event\Service;

interface IdGeneratorInterface
{
    /** @return string A new UUID */
    public function next(): string;

    /** The same name always gives the same UUID. */
    public function of(string $name): string;
}
