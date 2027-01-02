<?php

declare(strict_types=1);

namespace MyVendor\Event\Rule;

use BEAR\Resource\Code;
use BEAR\Resource\Exception\JsonSchemaException;
use BEAR\Resource\ResourceInterface;
use MyVendor\Event\Query\EventQueryInterface;
use MyVendor\Event\Service\SeatKeeperInterface;
use MyVendor\Event\Story\PersistedModule;
use MyVendor\Event\Story\TestDb;
use Override;
use PHPUnit\Framework\Attributes\DataProvider;
use Ray\AuraSqlModule\Exception\RollbackException;
use Ray\Di\AbstractModule;

use function str_repeat;

/** Names, emails, seats and links. */
final class ApplicationRulesTest extends RuleTestCase
{
    private const int CONFLICT = 409;
    private const int GONE = 410;
    private const int TOO_MANY_REQUESTS = 429;

    /** @return array<string, array{string, string}> */
    public static function refusedApplicants(): array
    {
        return [
            '名前が空' => ['', 'midori@example.com'],
            '名前が空白だけ' => ['　', 'midori@example.com'],
            '名前が 51 文字' => [str_repeat('名', 51), 'midori@example.com'],
            'メールアドレスが空' => ['新井みどり', ''],
            'メールアドレスの形が違う' => ['新井みどり', 'midori'],
            'メールアドレスの前に空白' => ['新井みどり', ' midori@example.com'],
        ];
    }

    #[DataProvider('refusedApplicants')]
    public function testApplicantIsRefused(string $name, string $email): void
    {
        $this->expectException(JsonSchemaException::class);

        $this->apply(self::MISO, $email, $name);
    }

    public function testApplicantNameIsUpTo50Characters(): void
    {
        $this->assertSame(Code::CREATED, $this->apply(self::MISO, 'midori@example.com', str_repeat('名', 50))->code);
    }

    public function testSameKeyGivesTheSameLinkOnceTheLastSeatIsTaken(): void
    {
        $input = ['eventId' => self::KITE_ONE_LEFT, 'attendeeName' => '新井みどり', 'email' => 'midori@example.com', 'idempotencyKey' => '10000000-0000-4000-8000-000000000001'];
        $first = $this->resource->post('app://self/applications', $input);
        $link = $first->headers['Location'];
        $second = $this->resource->post('app://self/applications', ['email' => 'Midori@Example.com'] + $input);

        $this->assertSame([Code::CREATED, $link], [$second->code, $second->headers['Location']]);
        $this->assertSame(0, $this->event(self::KITE_ONE_LEFT)['remainingSeats']);
    }

    /** @param array<string, string> $other */
    #[DataProvider('otherApplications')]
    public function testEmailAloneDoesNotGiveTheLink(array $other): void
    {
        $input = ['eventId' => self::MISO, 'attendeeName' => '新井みどり', 'email' => 'midori@example.com'];
        $this->resource->post('app://self/applications', $input + ['idempotencyKey' => '10000000-0000-4000-8000-000000000001']);

        $this->assertSame(self::CONFLICT, $this->resource->post('app://self/applications', $input + $other)->code);
    }

    /** @return array<string, array{array<string, string>}> */
    public static function otherApplications(): array
    {
        return ['鍵なし' => [[]], '別の鍵' => [['idempotencyKey' => '10000000-0000-4000-8000-000000000002']]];
    }

    public function testCancellingTwiceFreesOneSeatAndLeavesNoTraceOfTheAttendee(): void
    {
        $applicationToken = $this->apply(self::KITE_ONE_LEFT, 'midori@example.com')->body['applicationToken'];
        $this->assertSame(0, $this->event(self::KITE_ONE_LEFT)['remainingSeats']);

        $first = $this->resource->delete('app://self/application-cancel', ['applicationToken' => $applicationToken]);
        $second = $this->resource->delete('app://self/application-cancel', ['applicationToken' => $applicationToken]);

        $this->assertSame([Code::SEE_OTHER, Code::SEE_OTHER], [$first->code, $second->code]);
        $this->assertSame($first->headers['Location'], $second->headers['Location']);
        $this->assertSame(1, $this->event(self::KITE_ONE_LEFT)['remainingSeats']);
        $opened = $this->resource->get('app://self/application', ['applicationToken' => $applicationToken]);
        $this->assertSame(self::GONE, $opened->code);
        $this->assertSame(['message' => 'この申込は取り消されています'], $opened->body);
        $found = (new TestDb())->connect($this->dsn)->query("SELECT COUNT(*) FROM applications WHERE email = 'midori@example.com'");
        $this->assertNotFalse($found);
        $this->assertSame(0, (int) $found->fetchColumn());
    }

    public function testLinkOfACancelledApplicationStaysCancelledWhenTheFormIsSentAgain(): void
    {
        $input = ['eventId' => self::MISO, 'attendeeName' => '新井みどり', 'email' => 'midori@example.com', 'idempotencyKey' => '10000000-0000-4000-8000-000000000001'];
        $cancelled = ['applicationToken' => $this->resource->post('app://self/applications', $input)->body['applicationToken']];
        $this->resource->delete('app://self/application-cancel', $cancelled);

        $again = $this->resource->post('app://self/applications', $input);

        $this->assertSame(Code::CREATED, $again->code);
        $this->assertNotSame($cancelled['applicationToken'], $again->body['applicationToken']);
        $this->assertSame(self::GONE, $this->resource->get('app://self/application', $cancelled)->code);
        $this->assertSame(Code::OK, $this->resource->get('app://self/application', ['applicationToken' => $again->body['applicationToken']])->code);
    }

    public function testCancelledSeatCanBeTakenAgain(): void
    {
        $applicationToken = $this->apply(self::KITE_ONE_LEFT, 'midori@example.com')->body['applicationToken'];
        $this->assertSame(self::CONFLICT, $this->apply(self::KITE_ONE_LEFT, 'late@example.com')->code);
        $this->resource->delete('app://self/application-cancel', ['applicationToken' => $applicationToken]);

        $this->assertSame(Code::CREATED, $this->apply(self::KITE_ONE_LEFT, 'late@example.com')->code);
    }

    /** Another attendee cancels between the refusal and the reading of its reason. */
    public function testRefusalSaysFullEvenWhenASeatHasComeFree(): void
    {
        $seats = $this->createStub(SeatKeeperInterface::class);
        $seats->method('apply')->willReturn(false);
        $module = new PersistedModule($this->dsn);
        $module->override(new class ($seats) extends AbstractModule {
            public function __construct(private readonly SeatKeeperInterface $seats)
            {
                parent::__construct();
            }

            #[Override]
            protected function configure(): void
            {
                $this->bind(SeatKeeperInterface::class)->toInstance($this->seats);
            }
        });
        $this->resource = $this->injector($module)->getInstance(ResourceInterface::class);

        $refused = $this->apply(self::MISO, 'midori@example.com');

        $this->assertSame(self::CONFLICT, $refused->code);
        $this->assertSame(['message' => 'このイベントは申込を受け付けていません（満席）'], $refused->body);
    }

    public function testLinkEndsWhenTheEventStarts(): void
    {
        $query = ['applicationToken' => $this->apply(self::MISO, 'midori@example.com')->body['applicationToken']];

        $this->assertSame(Code::OK, $this->resourceAt('2027-01-16T00:59:59Z')->get('app://self/application', $query)->code);
        $atStart = $this->resourceAt('2027-01-16T01:00:00Z');
        $this->assertSame(self::GONE, $atStart->get('app://self/application', $query)->code);
        $this->assertSame(self::GONE, $atStart->delete('app://self/application-cancel', $query)->code);
        $this->assertSame(7, $this->event(self::MISO)['remainingSeats']);
    }

    public function testForgedLinkCancelsNothing(): void
    {
        foreach (['', '.', 'x', 'x.y', 'a.b.c'] as $applicationToken) {
            $ro = $this->resource->delete('app://self/application-cancel', ['applicationToken' => $applicationToken]);
            $this->assertSame(Code::NOT_FOUND, $ro->code, $applicationToken);
        }
    }

    public function testDraftCannotBeAppliedToAsIfItDidNotExist(): void
    {
        $draft = $this->apply(self::DRAFT, 'midori@example.com');
        $unknown = $this->apply(self::UNKNOWN, 'midori@example.com');

        $this->assertSame([Code::NOT_FOUND, Code::NOT_FOUND], [$draft->code, $unknown->code]);
        $this->assertSame($unknown->body, $draft->body);
    }

    /** The email got in after the resource looked for it: the unique index refuses the row, and the seat goes back. */
    public function testSeatIsNotTakenWhenTheApplicationCannotBeAdded(): void
    {
        $injector = $this->injector(new PersistedModule($this->dsn));
        try {
            $injector->getInstance(SeatKeeperInterface::class)->apply('another-id', self::MISO, '花子', 'hanako@example.com', null);
            $this->fail('The unique index let the same email in twice.');
        } catch (RollbackException) {
            $this->assertSame(12, $injector->getInstance(EventQueryInterface::class)->item(self::MISO)?->taken);
        }
    }

    public function testEleventhApplicationWithinAnHourIsRefused(): void
    {
        try {
            $this->apply(self::MISO, 'not an email');
            $this->fail('The email was accepted.');
        } catch (JsonSchemaException) {
            // Not counted
        }

        for ($i = 1; $i <= 10; $i++) {
            // A refused application counts too, or the 409 of a known email could be tried out without end.
            $this->assertNotSame(self::TOO_MANY_REQUESTS, $this->apply(self::STARS_FULL, "guest{$i}@example.com")->code);
        }

        $eleventh = $this->apply(self::MISO, 'midori@example.com');
        $this->assertSame(self::TOO_MANY_REQUESTS, $eleventh->code);
        $this->assertSame(['message' => '申込が続いたため、しばらく受け付けません。時間をおいてから申し込んでください'], $eleventh->body);
        $input = ['eventId' => self::MISO, 'attendeeName' => '新井みどり', 'email' => 'midori@example.com'];
        $this->assertSame(self::TOO_MANY_REQUESTS, $this->resourceAt('2026-12-26T01:59:59Z')->post('app://self/applications', $input)->code);
        $this->assertSame(Code::CREATED, $this->resourceAt('2026-12-26T02:00:00Z')->post('app://self/applications', $input)->code);
        $attempts = (new TestDb())->connect($this->dsn)->query('SELECT COUNT(*) FROM attempts');
        $this->assertNotFalse($attempts);
        $this->assertSame(1, (int) $attempts->fetchColumn(), 'The attempts that no longer count are forgotten.');
    }

    public function testOneApplicationForgetsOnlyAFewOldAttempts(): void
    {
        $db = (new TestDb())->connect($this->dsn);
        $add = $db->prepare('INSERT INTO attempts (id, throttle_key, expires_at) VALUES (?, ?, ?)');
        for ($i = 1; $i <= 50; $i++) {
            $add->execute(["old-{$i}", 'someone else', '2026-01-01 00:00:00.000000']);
        }

        $this->assertSame(Code::CREATED, $this->apply(self::MISO, 'midori@example.com')->code);

        $old = $db->query("SELECT COUNT(*) FROM attempts WHERE throttle_key = 'someone else'");
        $this->assertNotFalse($old);
        $this->assertSame(30, (int) $old->fetchColumn());
    }
}
