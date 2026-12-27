<?php

declare(strict_types=1);

namespace MyVendor\Event\Rule;

use BEAR\Resource\Code;
use BEAR\Resource\Exception\JsonSchemaException;
use PHPUnit\Framework\Attributes\DataProvider;

use function array_replace;
use function str_repeat;

/** Lengths, ranges and times of an event. */
final class EventInputTest extends RuleTestCase
{
    private const array EVENT = [
        'title' => '題名',
        'startsAt' => '2027-02-01T10:00:00+09:00',
        'endsAt' => '2027-02-01T11:00:00+09:00',
        'place' => '場所',
        'capacity' => 10,
        'description' => '説明',
    ];

    /** @return array<string, array{array<string, mixed>}> */
    public static function acceptedEvents(): array
    {
        return [
            '題名は 60 文字まで' => [['title' => str_repeat('題', 60)]],
            '場所は 100 文字まで' => [['place' => str_repeat('所', 100)]],
            '説明は 4,000 文字まで' => [['description' => str_repeat('説', 4000)]],
            '定員は 1 人から' => [['capacity' => 1]],
            '定員は 500 人まで' => [['capacity' => 500]],
            '終わりは同じ日の 23:45 まで' => [['endsAt' => '2027-02-01T23:45:00+09:00']],
            '日本の 0 時からは UTC で前の日' => [['startsAt' => '2027-02-01T00:00:00+09:00']],
            'ほかのイベントと同じ題名' => [['title' => 'はじめての味噌づくり']],
        ];
    }

    /** @return array<string, array{array<string, mixed>}> */
    public static function eventsTheSchemaRefuses(): array
    {
        return [
            '題名が空' => [['title' => '']],
            '題名が空白だけ' => [['title' => ' 　']],
            '題名が 61 文字' => [['title' => str_repeat('題', 61)]],
            '場所が 101 文字' => [['place' => str_repeat('所', 101)]],
            '説明が 4,001 文字' => [['description' => str_repeat('説', 4001)]],
            '定員が 0' => [['capacity' => 0]],
            '定員が 501' => [['capacity' => 501]],
            '日時の形が違う' => [['startsAt' => '2月1日']],
            '時差の無い日時' => [['startsAt' => '2027-02-01T10:00:00']],
            '無い日付' => [['startsAt' => '2027-02-30T10:00:00+09:00']],
        ];
    }

    /** @return array<string, array{array<string, mixed>, string}> */
    public static function eventsTheScheduleRefuses(): array
    {
        $step = '日時は 15 分刻みで入れてください';
        $order = '終わる日時は始まる日時より後にしてください';
        $day = '終わる日時は始まる日時と同じ日にしてください';

        return [
            '始まりが 15 分刻みでない' => [['startsAt' => '2027-02-01T10:05:00+09:00'], $step],
            '終わりに秒がある' => [['endsAt' => '2027-02-01T11:00:01+09:00'], $step],
            '終わりに秒より細かい値がある' => [['endsAt' => '2027-02-01T11:00:00.5+09:00'], $step],
            '始まりと終わりが同じ' => [['endsAt' => '2027-02-01T10:00:00+09:00'], $order],
            '終わりが始まりより前' => [['endsAt' => '2027-02-01T09:00:00+09:00'], $order],
            '終わりが日本の次の日' => [['endsAt' => '2027-02-02T00:00:00+09:00'], $day],
        ];
    }

    /** @param array<string, mixed> $input */
    #[DataProvider('acceptedEvents')]
    public function testEventIsDrafted(array $input): void
    {
        $ro = $this->resource->post('app://self/organizer-events', array_replace(self::EVENT, $input));

        $this->assertSame(Code::CREATED, $ro->code);
    }

    /** @param array<string, mixed> $input */
    #[DataProvider('eventsTheSchemaRefuses')]
    public function testEventIsRefusedByTheSchema(array $input): void
    {
        $this->expectException(JsonSchemaException::class);

        $this->resource->post('app://self/organizer-events', array_replace(self::EVENT, $input));
    }

    /** @param array<string, mixed> $input */
    #[DataProvider('eventsTheScheduleRefuses')]
    public function testEventIsRefusedByTheSchedule(array $input, string $message): void
    {
        $ro = $this->resource->post('app://self/organizer-events', array_replace(self::EVENT, $input));

        $this->assertSame(Code::BAD_REQUEST, $ro->code);
        $this->assertSame(['message' => $message], $ro->body);
    }

    public function testUpdateChecksTheFieldsSentAndTheKeptEnd(): void
    {
        // The draft ends at 12:00; the end is not sent.
        $ro = $this->resource->put('app://self/event-edit', ['eventId' => self::DRAFT, 'startsAt' => '2027-03-06T12:00:00+09:00']);
        $this->assertSame(['message' => '終わる日時は始まる日時より後にしてください'], $ro->body);

        $this->expectException(JsonSchemaException::class);
        $this->resource->put('app://self/event-edit', ['eventId' => self::DRAFT, 'title' => '']);
    }
}
