<?php

declare(strict_types=1);

namespace MyVendor\Library\Rule;

use Aura\Sql\ExtendedPdo;
use BEAR\Resource\ResourceInterface;
use BEAR\Resource\ResourceObject;
use MyVendor\Library\Injector;
use MyVendor\Library\Module\FakeModule;
use MyVendor\Library\Story\ActorModule;
use MyVendor\Library\Story\PersistedModule;
use MyVendor\Library\Story\TestDb;
use Override;
use PHPUnit\Framework\TestCase;

use function parse_str;
use function parse_url;
use function sprintf;

use const PHP_URL_QUERY;

/** Calls the app resources, as anyone and on any day, on a fresh copy of the test database. */
abstract class RuleTestCase extends TestCase
{
    protected const int HANAKO = 1001;
    protected const int TARO = 1002;
    protected const int THREE_LOANS = 1003;
    protected const int OVERDUE = 1004;
    protected const int MAYU = 1005;
    protected const int MISAKI = 1006;
    protected const int STAFF = 9001;
    protected const int ON_SHELF = 1;
    protected const int ON_LOAN = 2;
    protected const int ON_LOAN_WITH_QUEUE = 3;
    protected const int HELD = 4;
    protected const string TODAY = '2027-01-20';

    protected string $dsn;
    protected string $now;

    #[Override]
    protected function setUp(): void
    {
        $this->dsn = (new TestDb())->copy('rule');
        $this->now = FakeModule::NOW;
    }

    /** From now on, it is 10:00 on this day in Japan. */
    protected function goTo(string $date): void
    {
        $this->now = $date . 'T01:00:00Z';
    }

    protected function as(int|null $memberId): ResourceInterface
    {
        $module = new PersistedModule($this->dsn, $this->now);
        $module->override(new ActorModule($memberId));

        return Injector::getOverrideInstance('hal-api-app', $module)->getInstance(ResourceInterface::class);
    }

    protected function lend(int $bookId, int $memberId): ResourceObject
    {
        return $this->as(self::STAFF)->put('app://self/book-lend', ['bookId' => $bookId, 'memberId' => $memberId]);
    }

    /** Lends a book that can be lent, and gives the id of the loan. */
    protected function lent(int $bookId, int $memberId): string
    {
        $ro = $this->lend($bookId, $memberId);
        $this->assertSame(303, $ro->code);

        return $this->loanId($ro);
    }

    protected function loanId(ResourceObject $ro): string
    {
        parse_str((string) parse_url($ro->headers['Location'], PHP_URL_QUERY), $query);
        $this->assertIsString($query['loanId'] ?? null);

        return $query['loanId'];
    }

    protected function giveBack(string $loanId): ResourceObject
    {
        return $this->as(self::STAFF)->put('app://self/loan-return', ['loanId' => $loanId]);
    }

    protected function reserve(int $bookId, int $memberId): ResourceObject
    {
        return $this->as($memberId)->put('app://self/book-reserve', ['bookId' => $bookId]);
    }

    protected function cancel(string $reservationId, int $memberId): ResourceObject
    {
        return $this->as($memberId)->delete('app://self/reservation-cancel', ['reservationId' => $reservationId]);
    }

    /**
     * @param array<string, mixed> $query
     *
     * @return array<string, mixed>
     */
    protected function body(int $memberId, string $path, array $query = []): array
    {
        $ro = $this->as($memberId)->get('app://self' . $path, $query);
        $this->assertSame(200, $ro->code);
        /** @var array<string, mixed> $body */
        $body = $ro->body;

        return $body;
    }

    /** @return array{memberId: int, memberName: string, holdUntil: string}|null */
    protected function hold(int $bookId): array|null
    {
        /** @var array{memberId: int, memberName: string, holdUntil: string}|null $hold */
        $hold = $this->body(self::STAFF, '/counter-book', ['bookId' => $bookId])['hold'];

        return $hold;
    }

    protected function assertRefused(string $message, ResourceObject $ro, int $code = 409): void
    {
        $this->assertSame($code, $ro->code);
        $this->assertSame(['message' => $message], $ro->body);
    }

    protected function pdo(): ExtendedPdo
    {
        return new ExtendedPdo($this->dsn);
    }

    protected function seededLoan(int $number): string
    {
        return sprintf('a0000000-0000-4000-8000-%012d', $number);
    }

    protected function seededReservation(int $number): string
    {
        return sprintf('b0000000-0000-4000-8000-%012d', $number);
    }
}
