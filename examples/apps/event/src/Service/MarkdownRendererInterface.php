<?php

declare(strict_types=1);

namespace MyVendor\Event\Service;

interface MarkdownRendererInterface
{
    /** @return string HTML that is safe to emit raw */
    public function render(string $markdown): string;
}
