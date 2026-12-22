<?php

declare(strict_types=1);

namespace MyVendor\SalesImport\Module;

use BEAR\Csrf\CsrfModule;
use BEAR\Defer\Attribute\Defer;
use BEAR\Defer\DeferInterceptor;
use BEAR\Defer\DeferInterceptorInterface;
use BEAR\Defer\DeferInterface;
use BEAR\Defer\SyncDefer;
use BEAR\Package\AbstractAppModule;
use BEAR\Package\PackageModule;
use BEAR\Resource\Module\JsonSchemaModule;
use BEAR\Resource\SchemeCollectionInterface;
use DateTimeZone;
use MyVendor\SalesImport\Factory\ImportFactory;
use MyVendor\SalesImport\Factory\ImportFileFactory;
use MyVendor\SalesImport\Factory\ImportLineFactory;
use MyVendor\SalesImport\Factory\ProductSalesFactory;
use MyVendor\SalesImport\Provider\MailerProvider;
use MyVendor\SalesImport\Service\IdGeneratorInterface;
use MyVendor\SalesImport\Service\Import\RowChecker;
use MyVendor\SalesImport\Service\Import\SalesFile;
use MyVendor\SalesImport\Service\Import\SalesFileInterface;
use MyVendor\SalesImport\Service\Import\SalesImporter;
use MyVendor\SalesImport\Service\Notice\LogNoticeMailer;
use MyVendor\SalesImport\Service\Notice\NoticeMailerInterface;
use MyVendor\SalesImport\Service\Notice\NoticeWriter;
use MyVendor\SalesImport\Service\Notice\SymfonyNoticeMailer;
use MyVendor\SalesImport\Service\UuidGenerator;
use Override;
use Ray\AuraSqlModule\AuraSqlModule;
use Ray\Di\Scope;
use Ray\MediaQuery\MediaQuerySqlModule;
use Symfony\Component\Mailer\MailerInterface;

use function getenv;

final class AppModule extends AbstractAppModule
{
    #[Override]
    protected function configure(): void
    {
        $appDir = $this->appMeta->appDir;
        $this->install(new PackageModule());
        // `command://self` reaches src/Resource/Command, the resources cron starts (bin/command.php).
        $this->bind(SchemeCollectionInterface::class)->toProvider(CommandSchemeCollectionProvider::class);
        $dsn = $this->env('SALES_DB_DSN', 'sqlite:' . $appDir . '/var/db/sales.sqlite3');
        $this->install(new AuraSqlModule($dsn, (string) getenv('SALES_DB_USER'), (string) getenv('SALES_DB_PASSWORD')));
        $this->install(new MediaQuerySqlModule($appDir . '/src/Query', $appDir . '/var/db/sql'));
        $this->install(new JsonSchemaModule($appDir . '/var/json_schema', $appDir . '/var/json_validate'));
        $allowedOrigin = (string) getenv('SALES_ALLOWED_ORIGIN');
        $this->install($allowedOrigin === '' ? CsrfModule::withoutSameOriginCheck() : CsrfModule::withSameOriginCheck($allowedOrigin));
        $this->installDefer();
        $this->installNotice();
        $this->bind(ImportFactory::class)->in(Scope::SINGLETON);
        $this->bind(ImportLineFactory::class)->in(Scope::SINGLETON);
        $this->bind(ImportFileFactory::class)->in(Scope::SINGLETON);
        $this->bind(ProductSalesFactory::class)->in(Scope::SINGLETON);
        $this->bind(RowChecker::class)->in(Scope::SINGLETON);
        $this->bind(SalesFileInterface::class)->to(SalesFile::class)->in(Scope::SINGLETON);
        $this->bind(SalesImporter::class);
        // The current time (DateTimeInterface) that Ray.MediaQuery binds is created in this timezone.
        $this->bind(DateTimeZone::class)->toInstance(new DateTimeZone('UTC'));
        $this->bind(IdGeneratorInterface::class)->to(UuidGenerator::class);
    }

    /** One queue for the request; `command` flushes it after the response (CommandModule), a test flushes it itself. */
    private function installDefer(): void
    {
        $this->bind(DeferInterface::class)->to(SyncDefer::class)->in(Scope::SINGLETON);
        $this->bind(DeferInterceptorInterface::class)->to(DeferInterceptor::class);
        $this->bindInterceptor(
            $this->matcher->any(),
            $this->matcher->annotatedWith(Defer::class),
            [DeferInterceptorInterface::class],
        );
    }

    /** The environment variable, or $default when it is not set or empty. */
    private function env(string $name, string $default): string
    {
        $value = getenv($name);

        return $value === false || $value === '' ? $default : $value;
    }

    /** Without MAILER_DSN the notice is written to notice.log in the log directory of the context. */
    private function installNotice(): void
    {
        $this->bind()->annotatedWith('app_url')->toInstance($this->env('SALES_APP_URL', 'http://127.0.0.1:8080'));
        $this->bind(NoticeWriter::class);
        $mailerDsn = (string) getenv('MAILER_DSN');
        if ($mailerDsn === '') {
            $this->bind(NoticeMailerInterface::class)->to(LogNoticeMailer::class);

            return;
        }

        $this->bind()->annotatedWith('mailer_dsn')->toInstance($mailerDsn);
        $this->bind(MailerInterface::class)->toProvider(MailerProvider::class)->in(Scope::SINGLETON);
        $this->bind()->annotatedWith('notice_from')->toInstance((string) getenv('SALES_NOTICE_FROM'));
        $this->bind()->annotatedWith('notice_to')->toInstance((string) getenv('SALES_NOTICE_TO'));
        $this->bind(NoticeMailerInterface::class)->to(SymfonyNoticeMailer::class);
    }
}
