<?php

declare(strict_types=1);

namespace MyVendor\Approval\Module;

use BEAR\Package\AbstractAppModule;
use BEAR\QiqModule\QiqErrorHandler;
use BEAR\QiqModule\QiqErrorModule;
use BEAR\QiqModule\QiqModule;
use BEAR\Resource\RenderInterface;
use BEAR\Sunday\Extension\Error\ErrorInterface;
use MyVendor\Approval\Provide\Error\ApprovalErrorPageRenderer;
use MyVendor\Approval\Provide\Error\EmbedUnwrappingErrorHandler;
use MyVendor\Approval\Provide\Error\ValidationSentences;
use MyVendor\Approval\Provide\Representation\ApprovalHelpers;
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
        $this->bind(RenderInterface::class)->annotatedWith('error_page')->to(ApprovalErrorPageRenderer::class);
        $this->bind(Helpers::class)->to(ApprovalHelpers::class);
    }
}
