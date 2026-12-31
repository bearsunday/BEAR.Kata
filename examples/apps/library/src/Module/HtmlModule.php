<?php

declare(strict_types=1);

namespace MyVendor\Library\Module;

use BEAR\Package\AbstractAppModule;
use BEAR\QiqModule\QiqErrorHandler;
use BEAR\QiqModule\QiqErrorModule;
use BEAR\QiqModule\QiqModule;
use BEAR\Resource\RenderInterface;
use BEAR\Sunday\Extension\Error\ErrorInterface;
use MyVendor\Library\Provide\Error\EmbedUnwrappingErrorHandler;
use MyVendor\Library\Provide\Error\LibraryErrorPageRenderer;
use MyVendor\Library\Provide\Error\ValidationSentences;
use MyVendor\Library\Provide\Representation\LibraryHelpers;
use MyVendor\Library\Provider\SessionUserProvider;
use MyVendor\Library\Service\Auth\UserInterface;
use Override;
use Qiq\Helpers;

final class HtmlModule extends AbstractAppModule
{
    #[Override]
    protected function configure(): void
    {
        $this->install(new QiqModule($this->appMeta->appDir . '/templates'));
        $this->install(new QiqErrorModule());
        $this->bind(QiqErrorHandler::class);
        $this->bind(ErrorInterface::class)->to(EmbedUnwrappingErrorHandler::class);
        $this->bind(ValidationSentences::class);
        $this->bind(RenderInterface::class)->annotatedWith('error_page')->to(LibraryErrorPageRenderer::class);
        $this->bind(Helpers::class)->to(LibraryHelpers::class);
        $this->bind(UserInterface::class)->toProvider(SessionUserProvider::class);
    }
}
