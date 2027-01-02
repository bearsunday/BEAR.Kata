<?php

declare(strict_types=1);

namespace BEAR\Kata\Fake;

use Psr\Log\AbstractLogger;
use Stringable;

final class FakeLogger extends AbstractLogger
{
    /** @var list<string> */
    public array $messages = [];

    /** @param array<array-key, mixed> $context */
    public function log(mixed $level, string|Stringable $message, array $context = []): void
    {
        $this->messages[] = (string) $message;
    }
}
