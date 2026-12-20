<?php

declare(strict_types=1);

namespace MyVendor\SalesImport\Entity;

enum ImportStatus: string
{
    case Waiting = 'waiting';
    case Running = 'running';
    case Finished = 'finished';
}
