<?php

declare(strict_types=1);

namespace MyVendor\Todo\Entity;

enum TodoPriority: string
{
    case Low = 'low';
    case Normal = 'normal';
    case High = 'high';
}
