<?php

declare(strict_types=1);

namespace MyVendor\Library\Module;

use BEAR\Package\Context\ProdModule as PackageProdModule;
use BEAR\Package\Module\ReadOnlyAppModule;
use BEAR\QiqModule\QiqProdModule;
use MyVendor\Library\Exception\MissingAllowedOriginException;
use Override;
use Ray\Di\AbstractModule;

use function getenv;

/** Production context: prefix the app context with `prod-` (`prod-html-app`, `prod-hal-api-app`). */
final class ProdModule extends AbstractModule
{
    private const string ALLOWED_ORIGIN_ENV = 'LIBRARY_ALLOWED_ORIGIN';

    #[Override]
    protected function configure(): void
    {
        // Without an origin the same-origin check stands down for every request, with nothing in the log to say so.
        if ((string) getenv(self::ALLOWED_ORIGIN_ENV) === '') {
            throw new MissingAllowedOriginException(self::ALLOWED_ORIGIN_ENV);
        }

        $this->install(new PackageProdModule());
        $this->install(new ReadOnlyAppModule());
        $this->install(new QiqProdModule());
    }
}
