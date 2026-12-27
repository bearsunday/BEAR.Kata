<?php

declare(strict_types=1);

namespace MyVendor\Event\Service;

use MyVendor\Event\Entity\Application;

interface ApplicantCsvInterface
{
    /**
     * @param list<Application> $applications
     *
     * @return string UTF-8 with a BOM, for spreadsheet software
     */
    public function write(array $applications): string;
}
