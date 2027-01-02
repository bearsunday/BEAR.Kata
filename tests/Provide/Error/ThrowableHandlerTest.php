<?php

declare(strict_types=1);

namespace BEAR\Kata\Provide\Error;

use BEAR\Kata\Exception\ValidationException;
use BEAR\Kata\Fake\FakeError;
use BEAR\Kata\Fake\FakeTransfer;
use BEAR\Resource\Code;
use BEAR\Sunday\Extension\Router\RouterMatch as Request;
use PHPUnit\Framework\TestCase;

/**
 * Integration tests: ValidationException → handler → response body.
 *
 * Verifies that the errors field map reaches the response in both
 * the JSON (AppThrowableHandler) and HTML (HtmlThrowableHandler) paths.
 */
final class ThrowableHandlerTest extends TestCase
{
    public function testAppThrowableHandlerSurfacesErrorsInJsonBody(): void
    {
        $transfer = new FakeTransfer();
        $handler = new AppThrowableHandler($transfer, new FakeError(), new ExceptionStatusMapper(), new NoAuthChallenge());

        $errors = ['email' => ['Invalid email address.']];
        $handler->handle(new ValidationException($errors), new Request());

        $handler->transfer();

        $this->assertNotNull($transfer->captured);
        $this->assertSame(Code::BAD_REQUEST, $transfer->captured->code);
        $this->assertSame('Validation failed.', $transfer->captured->body['message']);
        $this->assertSame($errors, $transfer->captured->body['errors']);
    }

    public function testAppThrowableHandlerOmitsErrorsWhenEmpty(): void
    {
        $transfer = new FakeTransfer();
        $handler = new AppThrowableHandler($transfer, new FakeError(), new ExceptionStatusMapper(), new NoAuthChallenge());

        $handler->handle(new ValidationException([]), new Request());
        $handler->transfer();

        $this->assertNotNull($transfer->captured);
        $this->assertArrayNotHasKey('errors', $transfer->captured->body);
    }

    public function testHtmlThrowableHandlerSurfacesErrorsInHtml(): void
    {
        $transfer = new FakeTransfer();
        $handler = new HtmlThrowableHandler($transfer, new FakeError(), new ExceptionStatusMapper());

        $handler->handle(
            new ValidationException(['email' => ['Invalid email address.']]),
            new Request(),
        );
        $handler->transfer();

        $this->assertNotNull($transfer->captured);
        $this->assertSame(Code::BAD_REQUEST, $transfer->captured->code);
        $view = (string) $transfer->captured->view;
        $this->assertStringContainsString('Validation failed.', $view);
        $this->assertStringContainsString('<li>Invalid email address.</li>', $view);
    }
}
