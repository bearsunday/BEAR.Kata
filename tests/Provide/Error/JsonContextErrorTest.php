<?php

declare(strict_types=1);

namespace BEAR\Kata\Provide\Error;

use BEAR\Kata\Exception\ValidationException;
use BEAR\Kata\Fake\FakeTransfer;
use BEAR\Kata\Injector;
use BEAR\Resource\Code;
use BEAR\Resource\ResourceInterface;
use BEAR\Sunday\Extension\Error\ThrowableHandlerInterface;
use BEAR\Sunday\Extension\Router\RouterMatch as Request;
use BEAR\Sunday\Extension\Transfer\TransferInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Ray\Di\AbstractModule;

/** The JSON contexts report domain exceptions through AppThrowableHandler. */
final class JsonContextErrorTest extends TestCase
{
    #[DataProvider('jsonContexts')]
    public function testJsonContextBindsAppThrowableHandler(string $context): void
    {
        $handler = Injector::getInstance($context)->getInstance(ThrowableHandlerInterface::class);

        $this->assertInstanceOf(AppThrowableHandler::class, $handler);
    }

    /** @return iterable<string, array{string}> */
    public static function jsonContexts(): iterable
    {
        yield 'hal-app' => ['hal-app'];
        yield 'hal-api-app' => ['hal-api-app'];
        yield 'fake-hal-api-app' => ['fake-hal-api-app'];
        yield 'test-hal-api-app' => ['test-hal-api-app'];
    }

    public function testInvalidInputBecomes400WithFieldErrors(): void
    {
        $transfer = new FakeTransfer();
        $injector = Injector::getOverrideInstance('test-hal-api-app', new class ($transfer) extends AbstractModule {
            public function __construct(private readonly FakeTransfer $transfer)
            {
                parent::__construct();
            }

            protected function configure(): void
            {
                $this->bind(TransferInterface::class)->toInstance($this->transfer);
            }
        });

        try {
            $injector->getInstance(ResourceInterface::class)->post('app://self/article', [
                'slug' => 'NG',
                'title' => 'Title',
                'body' => 'Body',
                'authorId' => 1,
                'categoryId' => 1,
            ]);
            $this->fail('The input schema should reject the slug.');
        } catch (ValidationException $e) {
            $injector->getInstance(ThrowableHandlerInterface::class)->handle($e, new Request())->transfer();
        }

        $this->assertNotNull($transfer->captured);
        $this->assertSame(Code::BAD_REQUEST, $transfer->captured->code);
        $this->assertSame('Validation failed.', $transfer->captured->body['message']);
        $this->assertArrayHasKey('slug', $transfer->captured->body['errors']);
    }
}
