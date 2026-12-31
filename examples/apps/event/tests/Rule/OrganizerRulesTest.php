<?php

declare(strict_types=1);

namespace MyVendor\Event\Rule;

use BEAR\Resource\Code;
use BEAR\Resource\Exception\JsonSchemaException;
use BEAR\Resource\ResourceInterface;
use BEAR\Resource\ResourceObject;
use MyVendor\Event\Entity\Event;
use MyVendor\Event\Query\EventCommandInterface;
use MyVendor\Event\Query\EventQueryInterface;
use MyVendor\Event\Story\PersistedModule;
use MyVendor\Event\Story\SignedInModule;
use MyVendor\Event\Story\TestDb;
use Override;
use PHPUnit\Framework\Attributes\DataProvider;
use Ray\Di\AbstractModule;
use Ray\Di\InjectorInterface;
use Ray\MediaQuery\Result\AffectedRows;

use function array_column;
use function count;
use function explode;
use function is_resource;
use function str_repeat;
use function str_starts_with;
use function stream_get_contents;
use function strlen;

/** What an organizer can do to an event, and when. */
final class OrganizerRulesTest extends RuleTestCase
{
    private const int CONFLICT = 409;
    private const string SOBA_CLOSED = 'e0000000-0000-4000-8000-000000000004';
    private const string RAKUGO_CANCELLED = 'e0000000-0000-4000-8000-000000000006';
    private const string MOCHI_STARTED = 'e0000000-0000-4000-8000-000000000007';
    private const string PAST_DRAFT = 'e0000000-0000-4000-8000-000000000009';
    private const string A_YEAR_AHEAD = 'e0000000-0000-4000-8000-000000000010';
    private const array NEW_EVENT = [
        'title' => '折り紙の会',
        'startsAt' => '2027-02-20T10:00:00+09:00',
        'endsAt' => '2027-02-20T12:00:00+09:00',
        'place' => '図書館 会議室',
        'capacity' => 10,
        'description' => '季節の花を折ります。',
    ];

    #[Override]
    protected function injector(PersistedModule $module): InjectorInterface
    {
        $module->override(new SignedInModule(true));

        return parent::injector($module);
    }

    /** @return array<string, array{array<string, mixed>}> */
    public static function refusedInputs(): array
    {
        return [
            '題名が空' => [['title' => '']],
            '題名が空白だけ' => [['title' => '　']],
            '題名が 61 文字' => [['title' => str_repeat('題', 61)]],
            '場所が 101 文字' => [['place' => str_repeat('場', 101)]],
            '説明が 4001 文字' => [['description' => str_repeat('説', 4001)]],
            '定員が 0' => [['capacity' => 0]],
            '定員が 501' => [['capacity' => 501]],
            '日時の形が違う' => [['startsAt' => '来週の土曜']],
            '無い日付' => [['startsAt' => '2027-02-30T10:00:00+09:00']],
            '時差が無い' => [['startsAt' => '2027-02-20T10:00:00']],
        ];
    }

    /** @param array<string, mixed> $input */
    #[DataProvider('refusedInputs')]
    public function testNewEventIsRefused(array $input): void
    {
        $this->expectException(JsonSchemaException::class);

        $this->create($input);
    }

    /** @param array<string, mixed> $input */
    #[DataProvider('refusedInputs')]
    public function testEditIsRefused(array $input): void
    {
        $this->expectException(JsonSchemaException::class);

        $this->edit(self::DRAFT, $input);
    }

    /** @return array<string, array{string, string, string}> */
    public static function refusedTimes(): array
    {
        return [
            '始まりが 15 分刻みでない' => ['2027-02-20T10:10:00+09:00', '2027-02-20T12:00:00+09:00', '日時は 15 分刻みで入れてください'],
            '終わりに秒がある' => ['2027-02-20T10:00:00+09:00', '2027-02-20T12:00:01+09:00', '日時は 15 分刻みで入れてください'],
            '秒より細かい' => ['2027-02-20T10:00:00+09:00', '2027-02-20T10:00:00.9+09:00', '日時は 15 分刻みで入れてください'],
            '終わりが始まりと同じ' => ['2027-02-20T10:00:00+09:00', '2027-02-20T10:00:00+09:00', '終わる日時は始まる日時より後にしてください'],
            '日本では次の日' => ['2027-02-20T14:00:00Z', '2027-02-20T15:00:00Z', '終わる日時は始まる日時と同じ日にしてください'],
        ];
    }

    #[DataProvider('refusedTimes')]
    public function testTimesAreRefused(string $startsAt, string $endsAt, string $message): void
    {
        $times = ['startsAt' => $startsAt, 'endsAt' => $endsAt];
        foreach ([$this->create($times), $this->edit(self::DRAFT, $times)] as $refused) {
            $this->assertSame(Code::BAD_REQUEST, $refused->code);
            $this->assertSame(['message' => $message], $refused->body);
        }
    }

    public function testDayIsTheDayInJapan(): void
    {
        $created = $this->create(['startsAt' => '2027-02-19T15:00:00Z', 'endsAt' => '2027-02-20T14:45:00Z']);

        $this->assertSame(Code::CREATED, $created->code);
    }

    public function testNewDraftIsHiddenUntilPublished(): void
    {
        $eventId = $this->create()->body['eventId'];
        $this->assertSame(Code::NOT_FOUND, $this->resource->get('app://self/event', ['eventId' => $eventId])->code);

        $this->put('event-publish', $eventId);

        $this->assertSame('open', $this->event($eventId)['availability']);
        $this->assertSame('2027-02-20T01:00:00Z', $this->event($eventId)['startsAt']);
    }

    /** One end of the times is compared with the stored other end. */
    public function testEditingOneEndOfTheTimesKeepsTheRules(): void
    {
        $this->assertSame(Code::BAD_REQUEST, $this->edit(self::DRAFT, ['endsAt' => '2027-03-06T01:00:00Z'])->code);
        $this->assertSame(Code::SEE_OTHER, $this->edit(self::DRAFT, ['endsAt' => '2027-03-06T14:45:00Z'])->code);
        $this->assertSame('2027-03-06T14:45:00Z', $this->organizerEvent(self::DRAFT)['endsAt']);
    }

    /** The database counts no row, and the event read afterwards gives no reason. */
    public function testEditThatChangedNothingSucceedsOnlyWhenTheValuesAreTheSame(): void
    {
        $eventCmd = $this->createStub(EventCommandInterface::class);
        $eventCmd->method('update')->willReturn(new AffectedRows(0));
        $this->resource = $this->resourceWith(EventCommandInterface::class, $eventCmd);

        $same = $this->edit(self::MISO, ['title' => 'はじめての味噌づくり', 'capacity' => 20]);
        $crossed = $this->edit(self::MISO, ['title' => '味噌づくり']);

        $this->assertSame(Code::SEE_OTHER, $same->code);
        $this->assertSame(self::CONFLICT, $crossed->code);
        $this->assertSame(['message' => 'ほかの操作と重なったため、直せませんでした。もう一度お試しください'], $crossed->body);
    }

    /** Another organizer moves the start between the reading and the writing. */
    public function testNewEndIsNotWrittenAgainstAStartThatHasMoved(): void
    {
        $stored = $this->injector(new PersistedModule($this->dsn))->getInstance(EventQueryInterface::class);
        $event = $this->createStub(EventQueryInterface::class);
        $moved = false;
        $event->method('item')->willReturnCallback(function (string $eventId) use ($stored, &$moved): Event|null {
            $read = $stored->item($eventId);
            if (! $moved) {
                $moved = true;
                (new TestDb())->connect($this->dsn)->exec("UPDATE events SET starts_at = '2027-03-06 01:30:00' WHERE id = '" . self::DRAFT . "'");
            }

            return $read;
        });
        $this->resource = $this->resourceWith(EventQueryInterface::class, $event);

        $crossed = $this->edit(self::DRAFT, ['endsAt' => '2027-03-06T14:45:00Z']);
        $again = $this->edit(self::DRAFT, ['endsAt' => '2027-03-06T14:45:00Z']);

        $this->assertSame(self::CONFLICT, $crossed->code);
        $this->assertSame(Code::SEE_OTHER, $again->code);
        $edited = $this->organizerEvent(self::DRAFT);
        $this->assertSame(['2027-03-06T01:30:00Z', '2027-03-06T14:45:00Z'], [$edited['startsAt'], $edited['endsAt']]);
    }

    /** Another organizer makes the change possible, between the refusal and the reading of its reason. */
    #[DataProvider('crossedTransitions')]
    public function testTransitionThatCrossedAnotherSaysSo(string $path, string $command, string $eventId, string $message): void
    {
        $eventCmd = $this->createStub(EventCommandInterface::class);
        $eventCmd->method($command)->willReturn(new AffectedRows(0));
        $this->resource = $this->resourceWith(EventCommandInterface::class, $eventCmd);

        $crossed = $this->put($path, $eventId);

        $this->assertSame(self::CONFLICT, $crossed->code);
        $this->assertSame(['message' => "ほかの操作と重なったため、{$message}。もう一度お試しください"], $crossed->body);
    }

    /** @return array<string, array{string, string, string, string}> */
    public static function crossedTransitions(): array
    {
        return [
            '公開' => ['event-publish', 'publish', self::DRAFT, '公開できませんでした'],
            '締切' => ['event-close', 'close', self::MISO, '締め切れませんでした'],
            '中止' => ['event-cancel', 'cancel', self::MISO, '中止できませんでした'],
        ];
    }

    public function testDatesOfAPublishedEventAreFixed(): void
    {
        $sameMoment = $this->edit(self::MISO, ['startsAt' => '2027-01-16T10:00:00+09:00', 'title' => '味噌づくり']);
        $moved = $this->edit(self::MISO, ['startsAt' => '2027-01-16T10:15:00+09:00', 'title' => '別の題名']);

        $this->assertSame(Code::SEE_OTHER, $sameMoment->code);
        $this->assertSame(self::CONFLICT, $moved->code);
        $this->assertSame(['message' => '公開したあとは、日時を変えられません。中止して新しく作ってください'], $moved->body);
        $this->assertSame('味噌づくり', $this->organizerEvent(self::MISO)['title']);
    }

    public function testCapacityCanBeAsManyAsTheApplications(): void
    {
        $this->assertSame(Code::SEE_OTHER, $this->edit(self::MISO, ['capacity' => 12])->code);
        $this->assertSame('full', $this->event(self::MISO)['availability']);
    }

    public function testStartedEventCannotBeEdited(): void
    {
        $refused = $this->edit(self::MOCHI_STARTED, ['title' => '餅つき']);

        $this->assertSame(self::CONFLICT, $refused->code);
        $this->assertSame(['message' => 'このイベントは、今の状態ではできません（始まる日時が過ぎたので直せません）'], $refused->body);
    }

    /** @return array<string, array{string, string, int, string|null}> */
    public static function transitions(): array
    {
        $refusal = static fn (string $why): string => "このイベントは、今の状態ではできません（{$why}）";

        return [
            'ちょうど 1 年先は公開できる' => ['event-publish', self::A_YEAR_AHEAD, Code::SEE_OTHER, null],
            '始まる日時が過ぎた下書きは公開できない' => ['event-publish', self::PAST_DRAFT, self::CONFLICT, $refusal('始まる日時が過ぎたので公開できません')],
            '公開は 2 回しても同じ' => ['event-publish', self::MISO, Code::SEE_OTHER, null],
            '締め切ったら公開に戻せない' => ['event-publish', self::SOBA_CLOSED, self::CONFLICT, $refusal('締め切ったので公開できません')],
            '下書きは締め切れない' => ['event-close', self::DRAFT, self::CONFLICT, $refusal('下書きなので締め切れません')],
            '締切は 2 回しても同じ' => ['event-close', self::SOBA_CLOSED, Code::SEE_OTHER, null],
            '始まったら締め切れない' => ['event-close', self::MOCHI_STARTED, self::CONFLICT, $refusal('始まる日時が過ぎたので締め切れません')],
            '中止したら締め切れない' => ['event-close', self::RAKUGO_CANCELLED, self::CONFLICT, $refusal('中止したので締め切れません')],
            '受付中なら中止できる' => ['event-cancel', self::MISO, Code::SEE_OTHER, null],
            '下書きは中止できない' => ['event-cancel', self::DRAFT, self::CONFLICT, $refusal('下書きなので中止できません')],
            '中止は 2 回しても同じ' => ['event-cancel', self::RAKUGO_CANCELLED, Code::SEE_OTHER, null],
            '始まったら中止できない' => ['event-cancel', self::MOCHI_STARTED, self::CONFLICT, $refusal('始まる日時が過ぎたので中止できません')],
        ];
    }

    #[DataProvider('transitions')]
    public function testTransition(string $path, string $eventId, int $code, string|null $message): void
    {
        $ro = $this->put($path, $eventId);

        $this->assertSame($code, $ro->code);
        if ($message === null) {
            $this->assertSame('/organizer-event?eventId=' . $eventId, $ro->headers['Location']);

            return;
        }

        $this->assertSame(['message' => $message], $ro->body);
    }

    public function testDraftOfAPastDateCanBeDiscarded(): void
    {
        $this->assertSame(Code::SEE_OTHER, $this->discard(self::PAST_DRAFT)->code);
        $this->assertSame(Code::NOT_FOUND, $this->discard(self::PAST_DRAFT)->code);
    }

    public function testUnknownEventIsNotFound(): void
    {
        $answers = [
            $this->edit(self::UNKNOWN, ['title' => '折り紙の会']),
            $this->discard(self::UNKNOWN),
            $this->put('event-publish', self::UNKNOWN),
            $this->put('event-close', self::UNKNOWN),
            $this->put('event-cancel', self::UNKNOWN),
            $this->resource->get('app://self/organizer-event', ['eventId' => self::UNKNOWN]),
            $this->resource->get('app://self/applicants', ['eventId' => self::UNKNOWN]),
            $this->resource->get('app://self/applicants-csv', ['eventId' => self::UNKNOWN]),
        ];
        foreach ($answers as $answer) {
            $this->assertSame(Code::NOT_FOUND, $answer->code);
        }
    }

    public function testPageOutOfRangeIsTheNearestPage(): void
    {
        foreach ([-1 => 1, 0 => 1, 3 => 2, 999 => 2] as $asked => $shown) {
            $this->assertSame($shown, $this->resource->get('app://self/organizer-events', ['page' => $asked])->body['page']);
        }

        $first = $this->resource->get('app://self/organizer-events')->body['events'];
        $second = $this->resource->get('app://self/organizer-events', ['page' => 2])->body['events'];
        $this->assertSame([20, 5], [count($first), count($second)]);
    }

    public function testListTellsTheEventsThatHaveStarted(): void
    {
        $started = array_column($this->resource->get('app://self/organizer-events')->body['events'], 'started', 'eventId');

        $this->assertFalse($started['e0000000-0000-4000-8000-000000000001']);
        $this->assertTrue($started['e0000000-0000-4000-8000-000000000007'], 'started an hour ago');
        $this->assertTrue($started['e0000000-0000-4000-8000-000000000009'], 'a draft whose time has passed');
    }

    public function testCsvIsTheListOnTheScreenAndRunsNoFormula(): void
    {
        foreach (['=1+1', '+81', '-1', '＝1+1', '山田"花子",様'] as $i => $name) {
            $applied = $this->resourceAt("2026-12-26 01:0{$i}:00")->post('app://self/applications', [
                'eventId' => 'e0000000-0000-4000-8000-000000000005',
                'attendeeName' => $name,
                'email' => "csv{$i}@example.com",
            ]);
            $this->assertSame(Code::CREATED, $applied->code);
        }

        $query = ['eventId' => 'e0000000-0000-4000-8000-000000000005'];
        $applicants = $this->resource->get('app://self/applicants', $query)->body['applicants'];
        $file = $this->resource->get('app://self/applicants-csv', $query);
        $this->assertTrue(is_resource($file->body));
        $csv = (string) stream_get_contents($file->body);

        $this->assertSame('text/csv; charset=UTF-8', $file->headers['Content-Type']);
        $this->assertSame('attachment; filename="applicants.csv"', $file->headers['Content-Disposition']);
        $this->assertSame((string) strlen($csv), $file->headers['Content-Length']);
        $this->assertTrue(str_starts_with($csv, "\u{FEFF}\"名前\",\"メールアドレス\",\"申し込んだ日時\"\r\n"));
        $lines = explode("\r\n", $csv);
        $this->assertSame('', $lines[6]);
        $this->assertSame('"\'=1+1","csv0@example.com","2026-12-26 10:00"', $lines[1]);
        $this->assertSame('"\'+81"', explode(',', $lines[2])[0]);
        $this->assertSame('"\'-1"', explode(',', $lines[3])[0]);
        $this->assertSame('"\'＝1+1"', explode(',', $lines[4])[0]);
        $this->assertStringStartsWith('"山田""花子"",様",', $lines[5]);
        foreach (array_column($applicants, 'email') as $i => $email) {
            $this->assertStringContainsString("\"{$email}\"", $lines[$i + 1]);
        }
    }

    public function testCancelledApplicationLeavesTheList(): void
    {
        $applicationToken = $this->apply(self::MISO, 'midori@example.com')->body['applicationToken'];
        $this->assertContains('midori@example.com', $this->applicantEmails(self::MISO));

        $this->resource->delete('app://self/application-cancel', ['applicationToken' => $applicationToken]);

        $this->assertNotContains('midori@example.com', $this->applicantEmails(self::MISO));
    }

    /** @param class-string $interface */
    private function resourceWith(string $interface, object $instance): ResourceInterface
    {
        $module = new PersistedModule($this->dsn);
        $module->override(new class ($interface, $instance) extends AbstractModule {
            /** @param class-string $interface */
            public function __construct(private readonly string $interface, private readonly object $instance)
            {
                parent::__construct();
            }

            #[Override]
            protected function configure(): void
            {
                $this->bind($this->interface)->toInstance($this->instance);
            }
        });

        return $this->injector($module)->getInstance(ResourceInterface::class);
    }

    /** @param array<string, mixed> $input */
    private function create(array $input = []): ResourceObject
    {
        return $this->resource->post('app://self/organizer-events', $input + self::NEW_EVENT);
    }

    /** @param array<string, mixed> $input */
    private function edit(string $eventId, array $input): ResourceObject
    {
        return $this->resource->put('app://self/event-edit', ['eventId' => $eventId] + $input);
    }

    private function put(string $path, string $eventId): ResourceObject
    {
        return $this->resource->put('app://self/' . $path, ['eventId' => $eventId]);
    }

    private function discard(string $eventId): ResourceObject
    {
        return $this->resource->delete('app://self/event-discard', ['eventId' => $eventId]);
    }

    /** @return array<string, mixed> */
    private function organizerEvent(string $eventId): array
    {
        /** @var array<string, mixed> $body */
        $body = $this->resource->get('app://self/organizer-event', ['eventId' => $eventId])->body;

        return $body;
    }

    /** @return list<string> */
    private function applicantEmails(string $eventId): array
    {
        return array_column($this->resource->get('app://self/applicants', ['eventId' => $eventId])->body['applicants'], 'email');
    }
}
