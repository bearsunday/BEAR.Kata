<?php

declare(strict_types=1);

namespace MyVendor\SalesImport\Rule;

use BEAR\Defer\DeferInterface;
use BEAR\Defer\Exception\DeferFlushException;
use MyVendor\SalesImport\Fake\ThrowingNoticeMailer;
use MyVendor\SalesImport\Injector;
use MyVendor\SalesImport\Query\ImportFileQueryInterface;
use MyVendor\SalesImport\Service\Notice\NoticeMailerInterface;
use Override;
use Ray\Di\AbstractModule;
use Ray\Di\InjectorInterface;
use Ray\Di\Scope;

use function assert;

/** Story 4: a notice that cannot be sent is not resent, and the sales it tells about are already in. */
final class NoticeFailureTest extends RuleTestCase
{
    #[Override]
    protected function newInjector(): InjectorInterface
    {
        return Injector::getOverrideInstance('test-hal-api-app', new class extends AbstractModule {
            protected function configure(): void
            {
                $this->bind(NoticeMailerInterface::class)->to(ThrowingNoticeMailer::class)->in(Scope::SINGLETON);
            }
        });
    }

    public function testAFailedNoticeDoesNotStopTheOthersAndTheFailureIsReported(): void
    {
        $this->resource->post('command://self/run-imports');

        try {
            $this->injector->getInstance(DeferInterface::class)->flush();
            $this->fail('The failed notice is reported');
        } catch (DeferFlushException) {
        }

        $mailer = $this->injector->getInstance(NoticeMailerInterface::class);
        assert($mailer instanceof ThrowingNoticeMailer);
        $this->assertCount(2, $mailer->tried, 'The second notice is still sent');
        $this->assertSame('finished', $this->import(self::RUNNING)['importStatus']);
        $this->assertNull($this->injector->getInstance(ImportFileQueryInterface::class)->item(self::WAITING), 'The files are deleted too');

        $this->injector->getInstance(DeferInterface::class)->flush();
        $this->assertCount(2, $mailer->tried, 'Nothing is resent');
    }
}
