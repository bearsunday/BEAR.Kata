<?php

declare(strict_types=1);

namespace MyVendor\Event\Rule;

use BEAR\Resource\ResourceInterface;
use MyVendor\Event\Injector;
use MyVendor\Event\Story\PersistedModule;
use MyVendor\Event\Story\TestDb;
use Override;
use PDO;
use PHPUnit\Framework\TestCase;

use function array_column;
use function array_count_values;
use function array_diff;
use function array_map;
use function array_unique;
use function count;
use function explode;
use function fclose;
use function fgets;
use function fwrite;
use function intval;
use function proc_close;
use function proc_open;
use function range;
use function stream_get_contents;

use const PHP_BINARY;

/** Applications from separate processes that all start at the same signal. */
final class ConcurrentApplyTest extends TestCase
{
    private const string KITE_ONE_LEFT = 'e0000000-0000-4000-8000-000000000003';
    private const string MISO = 'e0000000-0000-4000-8000-000000000001';
    private const int PROCESSES = 8;

    private string $dsn;

    #[Override]
    protected function setUp(): void
    {
        $this->dsn = (new TestDb())->copy('concurrent');
    }

    public function testOneSeatGoesToOneAttendee(): void
    {
        $codes = array_column($this->applyAtOnce(self::KITE_ONE_LEFT, array_map(static fn (int $i): string => "guest{$i}@example.com", range(1, self::PROCESSES))), 'code');

        $this->assertEquals(['201' => 1, '409' => self::PROCESSES - 1], array_count_values($codes));
        $this->assertSame([8, 8], $this->seats(self::KITE_ONE_LEFT));
    }

    public function testOneEmailTakesOneSeat(): void
    {
        $codes = array_column($this->applyAtOnce(self::MISO, array_map(static fn (): string => 'midori@example.com', range(1, self::PROCESSES))), 'code');

        $this->assertEquals(['201' => 1, '409' => self::PROCESSES - 1], array_count_values($codes));
        $this->assertSame([13, 13], $this->seats(self::MISO));
    }

    /** Every one of them gets the link, not only the one that took the seat. */
    public function testSameFormSentAtOnceIsOneApplication(): void
    {
        $answers = $this->applyAtOnce(self::KITE_ONE_LEFT, array_map(static fn (): string => 'midori@example.com', range(1, self::PROCESSES)), '10000000-0000-4000-8000-000000000001');

        $this->assertSame(['201' => self::PROCESSES], array_count_values(array_column($answers, 'code')));
        $links = array_unique(array_column($answers, 'link'));
        $this->assertCount(1, $links);
        $resource = Injector::getOverrideInstance('hal-api-app', new PersistedModule($this->dsn))->getInstance(ResourceInterface::class);
        $this->assertSame(200, $resource->get('app://self' . $links[0])->code);
        $this->assertSame([8, 8], $this->seats(self::KITE_ONE_LEFT));
    }

    public function testNoMoreThanTheLimitPassFromOneAddress(): void
    {
        $codes = array_column($this->applyAtOnce(self::MISO, array_map(static fn (int $i): string => "guest{$i}@example.com", range(1, 14))), 'code');

        $this->assertSame([], array_diff($codes, ['201', '409', '429']));
        $passed = count(array_diff($codes, ['429']));
        $this->assertLessThanOrEqual(10, $passed);
        $attempts = (new TestDb())->connect($this->dsn)->query('SELECT COUNT(*) FROM attempts');
        $this->assertNotFalse($attempts);
        $this->assertSame($passed, (int) $attempts->fetchColumn());
    }

    /**
     * @param list<string> $emails
     *
     * @return list<array{code: string, link: string}>
     */
    private function applyAtOnce(string $eventId, array $emails, string|null $idempotencyKey = null): array
    {
        $processes = [];
        foreach ($emails as $email) {
            $process = proc_open([PHP_BINARY, __DIR__ . '/apply.php', $this->dsn, $eventId, $email, ...($idempotencyKey === null ? [] : [$idempotencyKey])], [['pipe', 'r'], ['pipe', 'w']], $pipes);
            $this->assertNotFalse($process);
            $processes[] = [$process, $pipes];
        }

        foreach ($processes as [, $pipes]) {
            $this->assertSame("ready\n", fgets($pipes[1]));
        }

        foreach ($processes as [, $pipes]) {
            fwrite($pipes[0], "go\n");
        }

        return array_map(static function (array $started): array {
            [$process, $pipes] = $started;
            [$code, $link] = explode(' ', (string) stream_get_contents($pipes[1]));
            fclose($pipes[0]);
            fclose($pipes[1]);
            proc_close($process);

            return ['code' => $code, 'link' => $link];
        }, $processes);
    }

    /** @return list<int> The seats taken and the applications */
    private function seats(string $eventId): array
    {
        $statement = (new TestDb())->connect($this->dsn)->prepare('SELECT taken, (SELECT COUNT(*) FROM applications WHERE event_id = events.id) FROM events WHERE id = ?');
        $statement->execute([$eventId]);

        return array_map(intval(...), (array) $statement->fetch(PDO::FETCH_NUM));
    }
}
