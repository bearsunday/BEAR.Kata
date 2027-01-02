<?php

declare(strict_types=1);

namespace MyVendor\Event\Module;

use BEAR\Csrf\CsrfModule;
use BEAR\Csrf\SameOriginEnvModule;
use BEAR\Package\AbstractAppModule;
use BEAR\QiqModule\QiqModule;
use BEAR\Sunday\Extension\Error\ErrorInterface;
use League\CommonMark\CommonMarkConverter;
use League\OAuth2\Client\Provider\Google;
use MyVendor\Event\Provide\Error\ErrorPage;
use MyVendor\Event\Provide\Error\ErrorPageHandler;
use MyVendor\Event\Provide\Error\InputSentences;
use MyVendor\Event\Provide\Representation\EventHelpers;
use MyVendor\Event\Provider\CommonMarkConverterProvider;
use MyVendor\Event\Provider\CurrentUserProvider;
use MyVendor\Event\Provider\GoogleProvider;
use MyVendor\Event\Service\Auth\AuthSessionInterface;
use MyVendor\Event\Service\Auth\GoogleIdentityProvider;
use MyVendor\Event\Service\Auth\IdentityProviderInterface;
use MyVendor\Event\Service\Auth\NativeAuthSession;
use MyVendor\Event\Service\Auth\OrganizerDirectory;
use MyVendor\Event\Service\Auth\OrganizerDirectoryInterface;
use MyVendor\Event\Service\Auth\UserInterface;
use MyVendor\Event\Service\CommonMarkRenderer;
use MyVendor\Event\Service\EventForm;
use MyVendor\Event\Service\EventFormInterface;
use MyVendor\Event\Service\MarkdownRendererInterface;
use MyVendor\Event\Service\PageResponse;
use MyVendor\Event\Service\PageResponseInterface;
use Override;
use Qiq\Helpers;
use Ray\Di\Scope;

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

        // override(): installed beside withoutSameOriginCheck(), the origin check would stay off without an error.
        $this->install(CsrfModule::withoutSameOriginCheck());
        $this->override(new SameOriginEnvModule('EVENT_ALLOWED_ORIGIN'));

        $this->bind(AuthSessionInterface::class)->to(NativeAuthSession::class)->in(Scope::SINGLETON);
        $this->bind(UserInterface::class)->toProvider(CurrentUserProvider::class);
        $this->bind(Google::class)->toProvider(GoogleProvider::class);
        $this->bind(IdentityProviderInterface::class)->to(GoogleIdentityProvider::class);
        $this->bind(OrganizerDirectoryInterface::class)->to(OrganizerDirectory::class);

        $this->bind(CommonMarkConverter::class)->toProvider(CommonMarkConverterProvider::class)->in(Scope::SINGLETON);
        $this->bind(MarkdownRendererInterface::class)->to(CommonMarkRenderer::class)->in(Scope::SINGLETON);
        $this->bind(EventFormInterface::class)->to(EventForm::class)->in(Scope::SINGLETON);
        $this->bind(PageResponseInterface::class)->to(PageResponse::class)->in(Scope::SINGLETON);
    }
}
