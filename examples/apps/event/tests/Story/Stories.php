<?php

declare(strict_types=1);

namespace MyVendor\Event\Story;

use DateTimeImmutable;
use MyVendor\Event\Fake\FixedModule;
use MyVendor\Event\Service\SignedApplicationToken;

use function http_build_query;

/**
 * Ids are those of var/fake, at the time FixedModule::NOW.
 *
 * @psalm-type Story = array{uri: string, code: int, path: string, body: array<string, mixed>, description: string, flow: string}
 */
final class Stories
{
    private const string MISO = 'e0000000-0000-4000-8000-000000000001';
    private const string STARS_FULL = 'e0000000-0000-4000-8000-000000000002';
    private const string KITE_ONE_LEFT = 'e0000000-0000-4000-8000-000000000003';
    private const string SOBA_CLOSED = 'e0000000-0000-4000-8000-000000000004';
    private const string RAKUGO_CANCELLED = 'e0000000-0000-4000-8000-000000000006';
    private const string MOCHI_STARTED = 'e0000000-0000-4000-8000-000000000007';
    private const string FLOWER_DRAFT = 'e0000000-0000-4000-8000-000000000008';

    /** @return array<string, Story> */
    public static function followable(): array
    {
        $applied = 'a0000000-0000-4000-8000-000000000001';
        $kiteApplied = 'a0000000-0000-4000-8000-000000000016';
        $rakugoApplied = 'a0000000-0000-4000-8000-000000000032';
        $mochiApplied = 'a0000000-0000-4000-8000-000000000037';
        $apply = self::event(self::KITE_ONE_LEFT) . '#link=self:doApplyEvent?'
            . http_build_query(['attendeeName' => '新井みどり', 'email' => 'Midori@Example.com']);

        return [
            '参加者がこれから開かれるイベントを近い順に見る' => [
                'uri' => 'app://self/events',
                'code' => 200,
                'path' => '/events',
                'body' => [
                    'events.0.title' => '冬の星を見る会',
                    'events.0.availability' => 'full',
                    'events.1.title' => '親子で作る凧あげ大会',
                    'events.1.availability' => 'open',
                    'events.2.title' => 'はじめての味噌づくり',
                    'events.3.title' => 'そば打ち体験',
                    'events.3.availability' => 'closed',
                    'events.4.title' => 'スマートフォン相談会',
                ],
                'description' => '公開されていて、まだ始まっていないイベントが、近い順に並ぶ。下書きと中止は出ない。',
                'flow' => 'flow-attendee-find-event',
            ],
            '参加者がイベントを開いて内容を確かめる' => [
                'uri' => 'app://self/events#link=self:goEvent?eventId=' . self::MISO,
                'code' => 200,
                'path' => '/event',
                'body' => [
                    'title' => 'はじめての味噌づくり',
                    'startsAt' => '2027-01-16T01:00:00Z',
                    'endsAt' => '2027-01-16T03:30:00Z',
                    'place' => '中央公民館 調理室',
                    'capacity' => 20,
                    'remainingSeats' => 8,
                    'availability' => 'open',
                ],
                'description' => '一覧から 1 件を開くと、日時・場所・説明・定員・残りの席が見える。',
                'flow' => 'flow-attendee-check-event',
            ],
            '参加者がイベントから一覧に戻る' => [
                'uri' => self::event(self::MISO) . '#link=self:goEventList',
                'code' => 200,
                'path' => '/events',
                'body' => ['events.2.eventId' => self::MISO],
                'description' => 'ほかのイベントを見るために、一覧に戻る。',
                'flow' => 'flow-attendee-check-event',
            ],
            '参加者が中止したイベントを開くと中止と分かる' => [
                'uri' => self::event(self::RAKUGO_CANCELLED),
                'code' => 200,
                'path' => '/event',
                'body' => ['title' => '落語を楽しむ夕べ', 'availability' => 'cancelled'],
                'description' => '一覧から消えた中止のイベントも、リンクを持っていれば開けて、中止と分かる。',
                'flow' => 'flow-attendee-check-event',
            ],
            '参加者が下書きを開くと見つからない' => [
                'uri' => self::event(self::FLOWER_DRAFT),
                'code' => 404,
                'path' => '/event',
                'body' => ['message' => 'そのイベントは見つかりません'],
                'description' => '下書きは、無いイベントと同じ答えになる。',
                'flow' => 'flow-attendee-check-event',
            ],
            '参加者が最後の 1 席に申し込む' => [
                'uri' => $apply,
                'code' => 200,
                'path' => '/application',
                'body' => [
                    'title' => '親子で作る凧あげ大会',
                    'attendeeName' => '新井みどり',
                    'email' => 'midori@example.com',
                    'availability' => 'full',
                    'appliedAt' => '2026-12-26T01:00:00Z',
                ],
                'description' => '名前とメールアドレスを書いて申し込むと、申込の控えが出る。残りの 1 席が埋まり、満席になる。',
                'flow' => 'flow-attendee-apply',
            ],
            '参加者は同じメールアドレスでもう一度申し込めない' => [
                'uri' => self::event(self::MISO) . '#link=self:doApplyEvent?' . http_build_query(['attendeeName' => '花子', 'email' => 'HANAKO@example.com']),
                'code' => 409,
                'path' => '/applications',
                'body' => ['message' => 'このメールアドレスでは、もう申し込まれています。申込の控えから確かめてください'],
                'description' => '1 つのイベントに、同じメールアドレスで申し込めるのは 1 回だけ。大文字と小文字は区別しない。',
                'flow' => 'flow-attendee-apply',
            ],
            '参加者が控えのリンクから申込を確かめる' => [
                'uri' => self::application($applied, self::MISO, '2027-01-16T01:00:00Z'),
                'code' => 200,
                'path' => '/application',
                'body' => [
                    'title' => 'はじめての味噌づくり',
                    'place' => '中央公民館 調理室',
                    'availability' => 'open',
                    'attendeeName' => '山田花子',
                    'email' => 'hanako@example.com',
                ],
                'description' => '残しておいた控えのリンクを開くと、何に申し込んだかが分かる。',
                'flow' => 'flow-attendee-check-application',
            ],
            '参加者が控えから中止を知る' => [
                'uri' => self::application($rakugoApplied, self::RAKUGO_CANCELLED, '2027-01-30T09:00:00Z') . '#link=self:goEvent',
                'code' => 200,
                'path' => '/event',
                'body' => ['title' => '落語を楽しむ夕べ', 'availability' => 'cancelled'],
                'description' => '申し込んだイベントが中止されると、控えとイベントに中止と出る。',
                'flow' => 'flow-attendee-check-application',
            ],
            '参加者は書き換えたリンクで控えを開けない' => [
                'uri' => self::application($applied, self::MISO, '2027-01-16T01:00:00Z') . 'x',
                'code' => 404,
                'path' => '/application',
                'body' => ['message' => 'このリンクは使えません'],
                'description' => 'アプリが出したものでないリンクは使えない。',
                'flow' => 'flow-attendee-check-application',
            ],
            '参加者はイベントが始まると控えを開けない' => [
                'uri' => self::application($mochiApplied, self::MOCHI_STARTED, '2026-12-26T00:00:00Z'),
                'code' => 410,
                'path' => '/application',
                'body' => ['message' => 'イベントが始まったため、このリンクは使えません'],
                'description' => '控えのリンクは、イベントが始まると使えなくなる。',
                'flow' => 'flow-attendee-check-application',
            ],
            '参加者が申込を取り消すと席が空く' => [
                'uri' => self::application($kiteApplied, self::KITE_ONE_LEFT, '2027-01-11T00:30:00Z') . '#link=self:doCancelApplication',
                'code' => 200,
                'path' => '/event',
                'body' => ['eventId' => self::KITE_ONE_LEFT, 'remainingSeats' => 2],
                'description' => '控えから取り消すと、イベントに戻り、残りの席が 1 つ増えている。',
                'flow' => 'flow-attendee-cancel-application',
            ],
            '参加者が中止したイベントの申込も取り消せる' => [
                'uri' => self::application($rakugoApplied, self::RAKUGO_CANCELLED, '2027-01-30T09:00:00Z') . '#link=self:doCancelApplication',
                'code' => 200,
                'path' => '/event',
                'body' => ['remainingSeats' => 96, 'availability' => 'cancelled'],
                'description' => '名前とメールアドレスを消してもらうために、中止したイベントの申込も取り消せる。',
                'flow' => 'flow-attendee-cancel-application',
            ],
        ];
    }

    /**
     * What the pages offer no button or link for.
     *
     * @return array<string, Story>
     */
    public static function apiOnly(): array
    {
        $apply = '#link=self:doApplyEvent?' . http_build_query(['attendeeName' => '新井みどり', 'email' => 'midori@example.com']);
        $notAccepting = 'このイベントは申込を受け付けていません';

        return [
            '参加者は満席のイベントに申し込めない' => [
                'uri' => self::event(self::STARS_FULL) . $apply,
                'code' => 409,
                'path' => '/applications',
                'body' => ['message' => $notAccepting . '（満席）'],
                'description' => '残りの席が無いイベントへの申込は、満席という理由で断られる。',
                'flow' => 'flow-attendee-apply',
            ],
            '参加者は締め切ったイベントに申し込めない' => [
                'uri' => self::event(self::SOBA_CLOSED) . $apply,
                'code' => 409,
                'path' => '/applications',
                'body' => ['message' => $notAccepting . '（締切）'],
                'description' => '席が残っていても、締め切ったイベントへの申込は断られる。',
                'flow' => 'flow-attendee-apply',
            ],
            '参加者は始まったイベントに申し込めない' => [
                'uri' => self::event(self::MOCHI_STARTED) . $apply,
                'code' => 409,
                'path' => '/applications',
                'body' => ['message' => $notAccepting . '（始まった）'],
                'description' => '締め切らなくても、始まったイベントへの申込は断られる。',
                'flow' => 'flow-attendee-apply',
            ],
            '参加者は中止したイベントに申し込めない' => [
                'uri' => self::event(self::RAKUGO_CANCELLED) . $apply,
                'code' => 409,
                'path' => '/applications',
                'body' => ['message' => $notAccepting . '（中止）'],
                'description' => '中止したイベントへの申込は断られる。',
                'flow' => 'flow-attendee-apply',
            ],
        ];
    }

    private static function event(string $eventId): string
    {
        return 'app://self/event?eventId=' . $eventId;
    }

    /** The link the attendee has kept */
    private static function application(string $applicationId, string $eventId, string $startsAt): string
    {
        $token = new SignedApplicationToken(FixedModule::TOKEN_KEY, new DateTimeImmutable(FixedModule::NOW));

        return 'app://self/application?applicationToken=' . $token->issue($applicationId, $eventId, new DateTimeImmutable($startsAt));
    }
}
