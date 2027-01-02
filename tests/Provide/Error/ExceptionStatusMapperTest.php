<?php

declare(strict_types=1);

namespace BEAR\Kata\Provide\Error;

use BEAR\Csrf\Exception\InvalidCsrfTokenForbiddenException;
use BEAR\Kata\Exception\ArticleNotFoundException;
use BEAR\Kata\Exception\AuthorNotFoundException;
use BEAR\Kata\Exception\CategoryNotFoundException;
use BEAR\Kata\Exception\ForbiddenException;
use BEAR\Kata\Exception\InvalidTokenException;
use BEAR\Kata\Exception\TagNotFoundException;
use BEAR\Kata\Exception\UnauthenticatedException;
use BEAR\Kata\Exception\ValidationException;
use BEAR\Resource\Code;
use BEAR\Resource\Exception\JsonSchemaRequestException;
use BEAR\Resource\Exception\JsonSchemaResponseException;
use BEAR\Resource\Exception\MethodNotAllowedException;
use BEAR\Resource\Exception\ParameterException;
use BEAR\Resource\Exception\ResourceNotFoundException;
use PDOException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Ray\AuraSqlModule\Exception\RollbackException;
use RuntimeException;
use Throwable;

final class ExceptionStatusMapperTest extends TestCase
{
    private ExceptionStatusMapper $mapper;

    protected function setUp(): void
    {
        $this->mapper = new ExceptionStatusMapper();
    }

    /** @return array<string, array{0: Throwable, 1: int|null}> */
    public static function statusProvider(): array
    {
        return [
            'ValidationException → 400'          => [new ValidationException([]), Code::BAD_REQUEST],
            'JsonSchemaRequestException → 400'   => [new JsonSchemaRequestException('bad'), Code::BAD_REQUEST],
            'UnauthenticatedException → 401'     => [new UnauthenticatedException(), Code::UNAUTHORIZED],
            'InvalidTokenException → 401'        => [new InvalidTokenException(), Code::UNAUTHORIZED],
            'ForbiddenException → 403'           => [new ForbiddenException(), Code::FORBIDDEN],
            'ArticleNotFoundException → 404'     => [new ArticleNotFoundException(), Code::NOT_FOUND],
            'AuthorNotFoundException → 404'      => [new AuthorNotFoundException(), Code::NOT_FOUND],
            'CategoryNotFoundException → 404'    => [new CategoryNotFoundException(), Code::NOT_FOUND],
            'TagNotFoundException → 404'         => [new TagNotFoundException(), Code::NOT_FOUND],
            'RuntimeException → null (delegate)' => [new RuntimeException(), null],
        ];
    }

    #[DataProvider('statusProvider')]
    public function testStatus(Throwable $e, int|null $expected): void
    {
        $this->assertSame($expected, $this->mapper->status($e));
    }

    /** @return array<string, array{0: string, 1: int|null}> */
    public static function driverMessageProvider(): array
    {
        $prefix = 'SQLSTATE[23000]: Integrity constraint violation: ';

        return [
            'SQLite unique'       => [$prefix . '19 UNIQUE constraint failed: tags.slug in tag_add.sql with values {"slug":"secret"}', 409],
            'SQLite foreign key'  => [$prefix . '19 FOREIGN KEY constraint failed in tag_add.sql with values {"slug":"secret"}', 409],
            'MySQL duplicate'     => [$prefix . "1062 Duplicate entry 'secret' for key 'tags.uq_tags_slug'", 409],
            'MySQL parent in use' => [$prefix . '1451 Cannot delete or update a parent row: a foreign key constraint fails (secret)', 409],
            'MySQL no parent'     => [$prefix . '1452 Cannot add or update a child row: a foreign key constraint fails (secret)', 409],
            'SQLite not null'     => [$prefix . '19 NOT NULL constraint failed: tags.slug', null],
            'MySQL not null'      => [$prefix . "1048 Column 'slug' cannot be null", null],
            'value looks alike'   => ['SQLSTATE[HY000]: General error: 1 no such table in tag_add.sql with values {"slug":"' . $prefix . '19 UNIQUE "}', null],
        ];
    }

    #[DataProvider('driverMessageProvider')]
    public function testConstraintViolationStatus(string $driverMessage, int|null $expected): void
    {
        $e = new PDOException($driverMessage);
        $rollback = new RollbackException($driverMessage, 0, $e);

        $this->assertSame($expected, $this->mapper->status($e));
        $this->assertSame($expected, $this->mapper->status($rollback));
        if ($expected === null) {
            return;
        }

        $this->assertDoesNotMatchRegularExpression('/SQLSTATE|secret|tag/', $this->mapper->message($e, $expected));
        $this->assertDoesNotMatchRegularExpression('/SQLSTATE|secret|tag/', $this->mapper->message($rollback, $expected));
    }

    public function testJsonSchemaResponseExceptionIsUnmapped(): void
    {
        $e = new JsonSchemaResponseException('schema mismatch');
        $this->assertNull($this->mapper->status($e));
    }

    public function testMessageForValidationException(): void
    {
        $e = new ValidationException([]);
        $message = $this->mapper->message($e, Code::BAD_REQUEST);
        $this->assertSame('Validation failed.', $message);
    }

    public function testFrameworkErrorMessageIsNotExposed(): void
    {
        $notAllowed = new MethodNotAllowedException('BEAR\Kata\Resource\App\Article::{(patch}()', 405);
        $notFound = new ResourceNotFoundException('app://self/nope', 404);

        $this->assertSame('Method Not Allowed', $this->mapper->message($notAllowed, 405));
        $this->assertSame('Not Found', $this->mapper->message($notFound, 404));
    }

    public function testAppErrorKeepsItsMessage(): void
    {
        $this->assertSame('Not your article.', $this->mapper->message(new ForbiddenException('Not your article.'), 403));
    }

    public function testCsrfErrorKeepsItsMessage(): void
    {
        $e = new InvalidCsrfTokenForbiddenException();

        $this->assertNotSame('Forbidden', $this->mapper->message($e, 403));
        $this->assertSame($e->getMessage(), $this->mapper->message($e, 403));
    }

    public function testParameterErrorNamesTheParameter(): void
    {
        $this->assertSame('Missing or invalid parameter: id', $this->mapper->message(new ParameterException('id'), 400));
    }

    public function testErrorsForValidationException(): void
    {
        $e = new ValidationException(['email' => ['Invalid email address.']]);
        $this->assertSame(['email' => ['Invalid email address.']], $this->mapper->errors($e));
    }

    public function testErrorsAreEmptyForNonValidationException(): void
    {
        $this->assertSame([], $this->mapper->errors(new RuntimeException()));
    }

    public function testStatusText(): void
    {
        $this->assertSame('Not Found', $this->mapper->statusText(Code::NOT_FOUND));
    }
}
