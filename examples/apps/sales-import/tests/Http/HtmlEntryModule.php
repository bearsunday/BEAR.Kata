<?php

declare(strict_types=1);

namespace MyVendor\SalesImport\Http;

use BEAR\Csrf\CsrfTokenInterface;
use MyVendor\SalesImport\Fake\FakeCsrfToken;
use Override;
use Ray\Di\AbstractModule;
use Ray\Di\Scope;

/** What tests/Http/html-index.php changes on `html-app`: one CSRF token, so a test can follow a form across processes. */
final class HtmlEntryModule extends AbstractModule
{
    #[Override]
    protected function configure(): void
    {
        $this->bind(CsrfTokenInterface::class)->to(FakeCsrfToken::class)->in(Scope::SINGLETON);
    }
}
