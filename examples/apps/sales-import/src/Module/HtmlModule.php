<?php

declare(strict_types=1);

namespace MyVendor\SalesImport\Module;

use BEAR\Package\AbstractAppModule;
use BEAR\QiqModule\QiqErrorModule;
use BEAR\QiqModule\QiqModule;
use MyVendor\SalesImport\Provide\Representation\SalesHelpers;
use Override;
use Qiq\Helpers;

final class HtmlModule extends AbstractAppModule
{
    #[Override]
    protected function configure(): void
    {
        $this->install(new QiqModule($this->appMeta->appDir . '/templates'));
        $this->install(new QiqErrorModule());
        $this->bind(Helpers::class)->to(SalesHelpers::class);
    }
}
