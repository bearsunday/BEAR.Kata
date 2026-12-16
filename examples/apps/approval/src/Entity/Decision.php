<?php

declare(strict_types=1);

namespace MyVendor\Approval\Entity;

final readonly class Decision
{
    public function __construct(
        public string $decisionId,
        public string $requestId,
        public string $approverName,
        public string $decision,
        public string|null $comment,
        public string $decidedAt,
    ) {
    }
}
