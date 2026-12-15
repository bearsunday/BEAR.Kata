<?php

declare(strict_types=1);

namespace MyVendor\Todo\Module;

use BEAR\Package\AbstractAppModule;
use BEAR\QiqModule\QiqErrorModule;
use BEAR\QiqModule\QiqModule;
use Override;

final class HtmlModule extends AbstractAppModule
{
    #[Override]
    protected function configure(): void
    {
        $this->install(new QiqModule($this->appMeta->appDir . '/templates'));
        $this->install(new QiqErrorModule());
    }
}
