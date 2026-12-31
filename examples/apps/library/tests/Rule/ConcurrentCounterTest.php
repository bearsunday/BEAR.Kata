<?php

declare(strict_types=1);

namespace MyVendor\Library\Rule;

use function array_count_values;
use function array_map;
use function fclose;
use function fgets;
use function fwrite;
use function proc_close;
use function proc_open;
use function range;
use function stream_get_contents;

use const PHP_BINARY;

/** Members of staff at the same moment: separate processes that all start at one signal. */
final class ConcurrentCounterTest extends RuleTestCase
{
    private const int PROCESSES = 8;

    public function testOneBookGoesToOnePerson(): void
    {
        $results = $this->atOnce(array_map(static fn (int $i): array => ['lend', self::ON_SHELF, $i % 2 === 0 ? self::MAYU : self::HANAKO], range(1, self::PROCESSES)));

        // The person who got the book gets 303 four times, for the same loan.
        $this->assertEquals([303 => 4, 409 => 4], array_count_values($results));
        $this->assertSame(1, (int) $this->pdo()->fetchValue('SELECT COUNT(*) FROM loans WHERE book_id = 1 AND returned_on IS NULL'));
    }

    public function testOnePersonGetsThreeBooks(): void
    {
        $results = $this->atOnce(array_map(static fn (int $i): array => ['lend', 12 + $i, self::MAYU], range(1, self::PROCESSES)));

        $this->assertEquals([303 => 3, 409 => 5], array_count_values($results));
        $this->assertSame(3, (int) $this->pdo()->fetchValue('SELECT COUNT(*) FROM loans WHERE member_id = 1005 AND returned_on IS NULL'));
    }

    public function testReturnsAndReservationsAtOnceLeaveOneQueue(): void
    {
        $operations = array_map(fn (): array => ['return', $this->seededLoan(2), 0], range(1, 3));
        foreach ([self::MAYU, self::OVERDUE, self::THREE_LOANS] as $memberId) {
            $operations[] = ['reserve', self::ON_LOAN_WITH_QUEUE, $memberId];
        }

        $this->assertEquals([303 => 6], array_count_values($this->atOnce($operations)));
        /** @var list<array{hold_from: string, hold_until: string}> $queue */
        $queue = $this->pdo()->fetchAll('SELECT hold_from, hold_until FROM reservations WHERE book_id = 3 ORDER BY queue_no');
        $this->assertSame([
            ['hold_from' => '2027-01-20', 'hold_until' => '2027-01-27'],
            ['hold_from' => '2027-01-28', 'hold_until' => '2027-02-04'],
            ['hold_from' => '2027-02-05', 'hold_until' => '2027-02-12'],
            ['hold_from' => '2027-02-13', 'hold_until' => '2027-02-20'],
            ['hold_from' => '2027-02-21', 'hold_until' => '2027-02-28'],
        ], $queue);
    }

    /**
     * @param list<array{string, int|string, int}> $operations
     *
     * @return list<string> The status codes
     */
    private function atOnce(array $operations): array
    {
        $processes = [];
        foreach ($operations as [$operation, $target, $memberId]) {
            $process = proc_open([PHP_BINARY, __DIR__ . '/operate.php', $this->dsn, $operation, (string) $target, (string) $memberId], [['pipe', 'r'], ['pipe', 'w']], $pipes);
            $this->assertNotFalse($process);
            $processes[] = [$process, $pipes];
        }

        foreach ($processes as [, $pipes]) {
            $this->assertSame("ready\n", fgets($pipes[1]));
        }

        foreach ($processes as [, $pipes]) {
            fwrite($pipes[0], "go\n");
        }

        return array_map(static function (array $started): string {
            [$process, $pipes] = $started;
            $code = (string) stream_get_contents($pipes[1]);
            fclose($pipes[0]);
            fclose($pipes[1]);
            proc_close($process);

            return $code;
        }, $processes);
    }
}
