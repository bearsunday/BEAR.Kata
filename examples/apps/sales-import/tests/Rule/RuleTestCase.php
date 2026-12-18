<?php

declare(strict_types=1);

namespace MyVendor\SalesImport\Rule;

use BEAR\Defer\DeferInterface;
use BEAR\Resource\ResourceInterface;
use BEAR\Resource\ResourceObject;
use Koriym\FileUpload\FileUpload;
use MyVendor\SalesImport\Fake\FakeNoticeMailer;
use MyVendor\SalesImport\Injector;
use MyVendor\SalesImport\Service\Notice\NoticeMailerInterface;
use PHPUnit\Framework\TestCase;
use Ray\Di\AbstractModule;
use Ray\Di\InjectorInterface;

use function assert;
use function dirname;
use function is_array;

/**
 * The rules a story row cannot show: what the batch does, run from the command line.
 *
 * Each test gets its own injector over var/fake, so what one test writes is not seen by the next.
 */
abstract class RuleTestCase extends TestCase
{
    protected const string DECEMBER_15 = 'db201ee6-3de7-4611-8448-23a0079ffebc';
    protected const string RUNNING = 'af70324f-8406-450f-9ee2-b3f9280f05a7';
    protected const string WAITING = 'a7fd720b-0b22-4ef0-a814-2eb19faae8e3';
    protected const string FIRST_NEW_ID = '00000000-0000-4000-8000-000000000001';

    protected InjectorInterface $injector;
    protected ResourceInterface $resource;

    protected function setUp(): void
    {
        $this->injector = $this->newInjector();
        $this->resource = $this->injector->getInstance(ResourceInterface::class);
    }

    protected function newInjector(): InjectorInterface
    {
        return Injector::getOverrideInstance('fake-hal-api-app', new class extends AbstractModule {
            protected function configure(): void
            {
            }
        });
    }

    protected function upload(string $fixture): ResourceObject
    {
        return $this->resource->post('app://self/imports', ['salesFile' => FileUpload::fromFile(dirname(__DIR__) . '/fixtures/' . $fixture)]);
    }

    /** Runs the waiting imports, then what the run deferred, as bin/command.php does after its response. */
    protected function runImports(): ResourceObject
    {
        $ro = $this->resource->post('command://self/run-imports');
        $this->injector->getInstance(DeferInterface::class)->flush();

        return $ro;
    }

    /** @return array<string, mixed> */
    protected function import(string $importId): array
    {
        $ro = $this->resource->get('app://self/import', ['importId' => $importId]);
        $this->assertSame(200, $ro->code);
        assert(is_array($ro->body));
        /** @var array<string, mixed> $body */
        $body = $ro->body;

        return $body;
    }

    protected function monthTotal(string $month): int
    {
        $ro = $this->resource->get('app://self/month', ['month' => $month]);
        assert(is_array($ro->body));

        return (int) $ro->body['monthTotal'];
    }

    protected function mailer(): FakeNoticeMailer
    {
        $mailer = $this->injector->getInstance(NoticeMailerInterface::class);
        assert($mailer instanceof FakeNoticeMailer);

        return $mailer;
    }
}
