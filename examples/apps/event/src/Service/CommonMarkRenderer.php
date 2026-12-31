<?php

declare(strict_types=1);

namespace MyVendor\Event\Service;

use League\CommonMark\CommonMarkConverter;
use Override;

/** HTML in the text comes out as text, and a `javascript:` link has no address (CommonMarkConverterProvider). */
final readonly class CommonMarkRenderer implements MarkdownRendererInterface
{
    public function __construct(
        private CommonMarkConverter $converter,
    ) {
    }

    #[Override]
    public function render(string $markdown): string
    {
        return $this->converter->convert($markdown)->getContent();
    }
}
