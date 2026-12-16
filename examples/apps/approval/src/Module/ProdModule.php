<?php

declare(strict_types=1);

namespace MyVendor\Approval\Module;

use BEAR\Package\Context\ProdModule as PackageProdModule;
use BEAR\Package\Module\ReadOnlyAppModule;
use BEAR\QiqModule\QiqProdModule;
use Override;
use Ray\Di\AbstractModule;

final class ProdModule extends AbstractModule
{
    #[Override]
    protected function configure(): void
    {
        $this->install(new PackageProdModule());
        $this->install(new ReadOnlyAppModule());
        $this->install(new QiqProdModule());
    }
}
