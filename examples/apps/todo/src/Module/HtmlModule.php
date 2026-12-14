<?php

declare(strict_types=1);

namespace MyVendor\Todo\Module;

use BEAR\QiqModule\QiqErrorModule;
use BEAR\QiqModule\QiqModule;
use Override;
use Ray\Di\AbstractModule;

use function dirname;

final class HtmlModule extends AbstractModule
{
    #[Override]
    protected function configure(): void
    {
        $this->install(new QiqModule(dirname(__DIR__, 2) . '/templates'));
        $this->install(new QiqErrorModule());
    }
}
