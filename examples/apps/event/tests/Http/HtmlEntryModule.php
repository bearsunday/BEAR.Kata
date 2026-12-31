<?php

declare(strict_types=1);

namespace MyVendor\Event\Http;

use BEAR\Csrf\CsrfTokenInterface;
use MyVendor\Event\Fake\FakeCsrfToken;
use MyVendor\Event\Story\PersistedModule;
use MyVendor\Event\Story\SignedInModule;
use MyVendor\Event\Story\TestDb;
use Override;
use Ray\Di\AbstractModule;
use Ray\Di\Scope;

final class HtmlEntryModule extends AbstractModule
{
    /** @param bool $isOrganizer False leaves who is signed in to the session. */
    public function __construct(
        private readonly bool $isOrganizer,
    ) {
        parent::__construct();
    }

    #[Override]
    protected function configure(): void
    {
        $this->install(new PersistedModule((new TestDb())->dsn('html')));
        $this->bind(CsrfTokenInterface::class)->to(FakeCsrfToken::class)->in(Scope::SINGLETON);
        if (! $this->isOrganizer) {
            return;
        }

        $this->install(new SignedInModule(true));
    }
}
