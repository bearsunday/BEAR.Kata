<?php

declare(strict_types=1);

namespace MyVendor\Event\Rule;

use BEAR\Resource\Code;
use PHPUnit\Framework\Attributes\DataProvider;

use function array_column;
use function stream_get_contents;

/** Which state allows which change, and what a refusal says. */
final class EventRulesTest extends RuleTestCase
{
    private const int CONFLICT = 409;

    /** @return array<string, array{string, string, string}> resource, event, the reason */
    public static function refusedTransitions(): array
    {
        return [
            '中止したイベントを公開' => ['event-publish', self::RAKUGO_CANCELLED, '中止したので公開できません'],
            '締め切ったイベントを公開' => ['event-publish', self::SOBA_CLOSED, '締め切ったので公開できません'],
            '始まる日時が過ぎた下書きを公開' => ['event-publish', self::PAST_DRAFT, '始まる日時を過ぎたので公開できません'],
            '1 年より先の下書きを公開' => ['event-publish', self::TOO_FAR_DRAFT, '始まる日時が 1 年より先なので公開できません'],
            '下書きを締切' => ['event-close', self::DRAFT, 'まだ下書きなので締め切れません'],
            '始まったイベントを締切' => ['event-close', self::MOCHI_STARTED, '始まる日時を過ぎたので締め切れません'],
            '下書きを中止' => ['event-cancel', self::DRAFT, 'まだ下書きなので中止できません'],
        ];
    }

    /** @return array<string, array{string, string, string}> resource, event, the status it already has */
    public static function repeatedTransitions(): array
    {
        return [
            '公開' => ['event-publish', self::MISO, 'published'],
            '始まったイベントの公開' => ['event-publish', self::MOCHI_STARTED, 'published'],
            '締切' => ['event-close', self::SOBA_CLOSED, 'closed'],
            '中止' => ['event-cancel', self::RAKUGO_CANCELLED, 'cancelled'],
        ];
    }

    /** @return array<string, array{string, string}> method, resource */
    public static function changes(): array
    {
        return [
            '直す' => ['put', 'event-edit'],
            '捨てる' => ['delete', 'event-discard'],
            '公開する' => ['put', 'event-publish'],
            '締め切る' => ['put', 'event-close'],
            '中止する' => ['put', 'event-cancel'],
            '申込者を見る' => ['get', 'applicants'],
            '申込者をファイルで受け取る' => ['get', 'applicants-csv'],
        ];
    }

    #[DataProvider('refusedTransitions')]
    public function testTransitionIsRefusedWithTheReason(string $resource, string $eventId, string $reason): void
    {
        $before = $this->organizerEvent($eventId);

        $ro = $this->resource->put('app://self/' . $resource, ['eventId' => $eventId]);

        $this->assertSame(self::CONFLICT, $ro->code);
        $this->assertSame(['message' => "このイベントは、今の状態ではできません（{$reason}）"], $ro->body);
        $this->assertSame($before, $this->organizerEvent($eventId));
    }

    #[DataProvider('repeatedTransitions')]
    public function testRepeatedTransitionAnswersTheSame(string $resource, string $eventId, string $status): void
    {
        $ro = $this->resource->put('app://self/' . $resource, ['eventId' => $eventId]);

        $this->assertSame(Code::SEE_OTHER, $ro->code);
        $this->assertSame('/organizer-event?eventId=' . $eventId, $ro->headers['Location']);
        $this->assertSame($status, $this->organizerEvent($eventId)['status']);
    }

    #[DataProvider('changes')]
    public function testUnknownEventIsNotFound(string $method, string $resource): void
    {
        $ro = $this->resource->{$method}('app://self/' . $resource, ['eventId' => self::UNKNOWN]);

        $this->assertSame(Code::NOT_FOUND, $ro->code);
        $this->assertSame(['message' => 'そのイベントは見つかりません'], $ro->body);
    }

    public function testEventExactlyAYearAheadIsPublished(): void
    {
        $this->resource->put('app://self/event-publish', ['eventId' => self::YEAR_AHEAD_DRAFT]);

        $this->assertSame('published', $this->organizerEvent(self::YEAR_AHEAD_DRAFT)['status']);
    }

    public function testEventIsOverForChangesAtTheMinuteItStarts(): void
    {
        $atStart = $this->resourceAt('2027-01-16T01:00:00Z');

        $this->assertSame(self::CONFLICT, $atStart->put('app://self/event-close', ['eventId' => self::MISO])->code);
        $this->assertSame(
            ['message' => 'このイベントは、今の状態ではできません（始まる日時を過ぎたので直せません）'],
            $atStart->put('app://self/event-edit', ['eventId' => self::MISO, 'title' => '題名'])->body,
        );
        $this->assertSame('started', $atStart->get('app://self/event', ['eventId' => self::MISO])->body['availability']);
        $this->assertNotContains(self::MISO, array_column($atStart->get('app://self/events')->body['events'], 'eventId'));
        $this->assertSame(
            Code::SEE_OTHER,
            $this->resourceAt('2027-01-16T00:59:59Z')->put('app://self/event-close', ['eventId' => self::MISO])->code,
        );
    }

    public function testDiscardedDraftIsGone(): void
    {
        $this->resource->delete('app://self/event-discard', ['eventId' => self::DRAFT]);

        $this->assertSame(Code::NOT_FOUND, $this->resource->get('app://self/organizer-event', ['eventId' => self::DRAFT])->code);
    }

    public function testPublishedEventIsEditedWithItsOwnDates(): void
    {
        // A form sends every field, the dates it may not change included.
        $ro = $this->resource->put('app://self/event-edit', [
            'eventId' => self::MISO,
            'startsAt' => '2027-01-16T10:00:00+09:00',
            'endsAt' => '2027-01-16T12:30:00+09:00',
            'capacity' => 12,
        ]);

        $this->assertSame(Code::SEE_OTHER, $ro->code);
        $this->assertSame([12, 0], [$this->organizerEvent(self::MISO)['capacity'], $this->organizerEvent(self::MISO)['remainingSeats']]);
    }

    public function testPageOutOfRangeIsTheNearestPage(): void
    {
        $page = fn (int $page): mixed => $this->resource->get('app://self/organizer-events', ['page' => $page])->body['page'];

        $this->assertSame([1, 2, 2], [$page(0), $page(2), $page(99)]);
    }

    public function testFileOfApplicantsOpensInASpreadsheet(): void
    {
        $ro = $this->resource->get('app://self/applicants-csv', ['eventId' => self::SOBA_CLOSED]);
        $csv = (string) stream_get_contents($ro->body);

        $this->assertSame('text/csv; charset=UTF-8', $ro->headers['Content-Type']);
        $this->assertStringStartsWith("\u{FEFF}\"名前\",\"メールアドレス\",\"申し込んだ日時\"\r\n\"山田花子\",\"hanako@example.com\",\"2026-12-23 10:00\"\r\n", $csv);
        $this->assertStringContainsString("\r\n\"'=1+1\",\"formula@example.com\",", $csv);
        $this->assertStringContainsString("\r\n\"'@SUM(A1)\",", $csv);
        $this->assertStringContainsString("\r\n\"Ann \"\"Annie\"\" Lee\",", $csv);
    }

    /** @return array<string, mixed> */
    private function organizerEvent(string $eventId): array
    {
        /** @var array<string, mixed> $body */
        $body = $this->resource->get('app://self/organizer-event', ['eventId' => $eventId])->body;

        return $body;
    }
}
