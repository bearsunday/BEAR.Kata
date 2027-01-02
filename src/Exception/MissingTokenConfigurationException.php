<?php

declare(strict_types=1);

namespace BEAR\Kata\Exception;

use RuntimeException;

final class MissingTokenConfigurationException extends RuntimeException
{
    public function __construct(string $name)
    {
        parent::__construct("Missing access token configuration: {$name}.");
    }
}
