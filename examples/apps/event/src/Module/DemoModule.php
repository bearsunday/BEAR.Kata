<?php

declare(strict_types=1);

namespace MyVendor\Event\Module;

use BEAR\Csrf\Http\AllowedOrigin;
use Override;
use Ray\Di\AbstractModule;

/** Demo context: `prod-demo-html-app`, the app bin/wasm.php runs in the visitor's own browser. */
final class DemoModule extends AbstractModule
{
    #[Override]
    protected function configure(): void
    {
        $this->install(new DevModule());
        // php-cgi-wasm passes no Origin to PHP, so the origin check would refuse every POST. The CSRF token stays.
        $this->bind(AllowedOrigin::class)->toInstance(new AllowedOrigin(null));
    }
}
