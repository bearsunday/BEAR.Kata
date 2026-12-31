<?php

declare(strict_types=1);

namespace MyVendor\Event\Module;

use BEAR\Package\Context\ProdModule as PackageProdModule;
use BEAR\Package\Module\ReadOnlyAppModule;
use BEAR\QiqModule\QiqProdModule;
use Override;
use Ray\Di\AbstractModule;

/** Production context: prefix the app context with `prod-` (`prod-html-app`, `prod-hal-api-app`). */
final class ProdModule extends AbstractModule
{
    #[Override]
    protected function configure(): void
    {
        $this->install(new ReadOnlyAppModule());
        $this->install(new PackageProdModule());
        $this->install(new QiqProdModule());
    }
}
