<?php

declare(strict_types=1);

namespace MyVendor\Approval\Http;

use BEAR\Csrf\CsrfTokenInterface;
use MyVendor\Approval\Fake\FakeClock;
use MyVendor\Approval\Fake\FakeCsrfToken;
use MyVendor\Approval\Service\ClockInterface;
use MyVendor\Approval\Story\ActorModule;
use Override;
use Ray\Di\AbstractModule;
use Ray\Di\Scope;

/** What tests/Http/html-index.php changes on `html-app`: the date and the CSRF token are fixed, and a request names who is signed in. */
final class HtmlEntryModule extends AbstractModule
{
    /** @param int|null $actor The user of var/fake/user.jsonl who is signed in; null leaves the visitor to the session. */
    public function __construct(
        private readonly int|null $actor,
    ) {
        parent::__construct();
    }

    #[Override]
    protected function configure(): void
    {
        $this->bind(ClockInterface::class)->to(FakeClock::class);
        $this->bind(CsrfTokenInterface::class)->to(FakeCsrfToken::class)->in(Scope::SINGLETON);
        if ($this->actor === null) {
            return;
        }

        $this->install(new ActorModule($this->actor));
    }
}
