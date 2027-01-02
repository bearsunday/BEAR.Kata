<?php

declare(strict_types=1);

namespace MyVendor\Event\Module;

use BEAR\Package\AbstractAppModule;
use BEAR\QiqModule\QiqModule;
use BEAR\Sunday\Extension\Error\ErrorInterface;
use MyVendor\Event\Provide\Error\ErrorPage;
use MyVendor\Event\Provide\Error\ErrorPageHandler;
use MyVendor\Event\Provide\Error\InputSentences;
use MyVendor\Event\Provide\Representation\EventHelpers;
use MyVendor\Event\Provider\CurrentUserProvider;
use MyVendor\Event\Service\Auth\UserInterface;
use Override;
use Qiq\Helpers;

final class HtmlModule extends AbstractAppModule
{
    #[Override]
    protected function configure(): void
    {
        $this->install(new QiqModule($this->appMeta->appDir . '/templates'));
        $this->bind(Helpers::class)->to(EventHelpers::class);
        $this->bind(ErrorPage::class);
        $this->bind(InputSentences::class);
        $this->bind(ErrorInterface::class)->to(ErrorPageHandler::class);

        $this->bind(UserInterface::class)->toProvider(CurrentUserProvider::class);
    }
}
