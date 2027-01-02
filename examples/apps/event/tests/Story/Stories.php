<?php

declare(strict_types=1);

namespace MyVendor\Event\Story;

use DateTimeImmutable;
use MyVendor\Event\Fake\FixedModule;
use MyVendor\Event\Service\SignedApplicationToken;

use function http_build_query;
use function str_starts_with;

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
            '主催者がすべてのイベントを新しい順に見る' => [
                'uri' => 'app://self/organizer-events',
                'code' => 200,
                'path' => '/organizer-events',
                'body' => ['page' => 1, 'lastPage' => 2, 'events.0.title' => '1 年より先の集い', 'events.0.status' => 'draft', 'events.0.applicationCount' => 0],
                'description' => '下書き・受付中・締切・中止のどれも、始まったものも、始まる日時の新しい順に 20 件ずつ並ぶ。',
                'flow' => 'flow-organizer-track-events',
            ],
            '主催者が次のページで残りのイベントを見る' => [
                'uri' => 'app://self/organizer-events#link=self:goOrganizerEventList?page=2',
                'code' => 200,
                'path' => '/organizer-events',
                'body' => ['page' => 2, 'lastPage' => 2, 'events.4.title' => '落ち葉でたき火'],
                'description' => '21 件目からは次のページに出る。',
                'flow' => 'flow-organizer-track-events',
            ],
            '主催者が一覧から下書きを開いて内容を確かめる' => [
                'uri' => 'app://self/organizer-events#link=self:goOrganizerEvent?eventId=' . self::FLOWER_DRAFT,
                'code' => 200,
                'path' => '/organizer-event',
                'body' => ['title' => '春の花の寄せ植え', 'status' => 'draft', 'started' => false, 'applicationCount' => 0],
                'description' => '公開する前に、一覧から下書きを開いて内容を確かめる。',
                'flow' => 'flow-organizer-publish-event',
            ],
            '主催者がイベントを下書きする' => [
                'uri' => 'app://self/organizer-events#link=self:doCreateEvent?' . http_build_query([
                    'title' => '折り紙の会',
                    'startsAt' => '2027-02-20T10:00:00+09:00',
                    'endsAt' => '2027-02-20T12:00:00+09:00',
                    'place' => '図書館 会議室',
                    'capacity' => 10,
                    'description' => '季節の花を折ります。',
                ]),
                'code' => 200,
                'path' => '/organizer-event',
                'body' => ['title' => '折り紙の会', 'startsAt' => '2027-02-20T01:00:00Z', 'status' => 'draft', 'applicationCount' => 0, 'remainingSeats' => 10],
                'description' => '6 つの項目を書いて留めると、参加者には見えない下書きになる。',
                'flow' => 'flow-organizer-draft-event',
            ],
            '主催者が受付中のイベントの場所を直す' => [
                'uri' => self::organizerEvent(self::MISO) . '#link=self:doUpdateEvent?' . http_build_query(['place' => '中央公民館 2 階']),
                'code' => 200,
                'path' => '/organizer-event',
                'body' => ['place' => '中央公民館 2 階', 'title' => 'はじめての味噌づくり', 'capacity' => 20, 'status' => 'published'],
                'description' => '直さなかった項目は元のまま残る。',
                'flow' => 'flow-organizer-fix-event',
            ],
            '主催者が要らない下書きを捨てる' => [
                'uri' => self::organizerEvent(self::FLOWER_DRAFT) . '#link=self:doDeleteEvent',
                'code' => 200,
                'path' => '/organizer-events',
                'body' => ['events.3.title' => 'スマートフォン相談会'],
                'description' => '下書きを捨てると一覧に戻り、その下書きはもう出ない。',
                'flow' => 'flow-organizer-discard-draft',
            ],
            '主催者が下書きを公開する' => [
                'uri' => self::organizerEvent(self::FLOWER_DRAFT) . '#link=self:doPublishEvent',
                'code' => 200,
                'path' => '/organizer-event',
                'body' => ['title' => '春の花の寄せ植え', 'status' => 'published'],
                'description' => '公開すると、申込の受付が始まる。',
                'flow' => 'flow-organizer-publish-event',
            ],
            '主催者が申込を締め切る' => [
                'uri' => self::organizerEvent(self::MISO) . '#link=self:doCloseEvent',
                'code' => 200,
                'path' => '/organizer-event',
                'body' => ['status' => 'closed', 'applicationCount' => 12],
                'description' => '締め切ると、申込の数が決まる。',
                'flow' => 'flow-organizer-close-applications',
            ],
            '主催者がイベントを中止する' => [
                'uri' => self::organizerEvent(self::SOBA_CLOSED) . '#link=self:doCancelEvent',
                'code' => 200,
                'path' => '/organizer-event',
                'body' => ['status' => 'cancelled', 'applicationCount' => 9],
                'description' => '締め切ったイベントも中止できる。申込はそのまま残る。',
                'flow' => 'flow-organizer-cancel-event',
            ],
            '主催者が申し込んだ人を申し込んだ順に確かめる' => [
                'uri' => self::organizerEvent(self::SOBA_CLOSED) . '#link=self:goApplicantList',
                'code' => 200,
                'path' => '/applicants',
                'body' => ['title' => 'そば打ち体験', 'applicants.0.attendeeName' => '山田花子', 'applicants.0.email' => 'hanako@example.com', 'applicants.1.attendeeName' => '佐藤太郎'],
                'description' => '名前・メールアドレス・申し込んだ日時が、全員 1 ページに出る。',
                'flow' => 'flow-organizer-check-applicants',
            ],
            '主催者が申し込んだ人の一覧をファイルで受け取る' => [
                'uri' => self::organizerEvent(self::SOBA_CLOSED) . '#link=self:goApplicantList,self:goApplicantCsv',
                'code' => 200,
                'path' => '/applicants-csv',
                'body' => [],
                'description' => '画面の一覧と同じ人が同じ順に入った CSV が届く。',
                'flow' => 'flow-organizer-export-applicants',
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
            '主催者は公開したイベントを捨てられない' => [
                'uri' => self::organizerEvent(self::MISO) . '#link=self:doDeleteEvent',
                'code' => 409,
                'path' => '/event-discard',
                'body' => ['message' => 'このイベントは、今の状態ではできません（受付中なので捨てられません）'],
                'description' => '公開したイベントは、捨てずに中止する。',
                'flow' => 'flow-organizer-discard-draft',
            ],
            '主催者は中止したイベントを直せない' => [
                'uri' => self::organizerEvent(self::RAKUGO_CANCELLED) . '#link=self:doUpdateEvent?' . http_build_query(['place' => '別の会場']),
                'code' => 409,
                'path' => '/event-edit',
                'body' => ['message' => 'このイベントは、今の状態ではできません（中止したので直せません）'],
                'description' => '中止は元に戻せず、内容も直せない。',
                'flow' => 'flow-organizer-fix-event',
            ],
            '主催者は定員を申込の数より少なくできない' => [
                'uri' => self::organizerEvent(self::MISO) . '#link=self:doUpdateEvent?capacity=11',
                'code' => 409,
                'path' => '/event-edit',
                'body' => ['message' => '定員を、今の申込の数より少なくできません（今の申込は 12 件）'],
                'description' => '席を取った人を外すことになる定員は断られ、今の申込の数が分かる。',
                'flow' => 'flow-organizer-fix-event',
            ],
            '主催者は 1 年より先の下書きを公開できない' => [
                'uri' => self::organizerEvent('e0000000-0000-4000-8000-000000000011') . '#link=self:doPublishEvent',
                'code' => 409,
                'path' => '/event-publish',
                'body' => ['message' => 'このイベントは、今の状態ではできません（始まる日時が 1 年より先なので公開できません）'],
                'description' => '公開できるのは、始まる日時が 1 年先までの下書き。',
                'flow' => 'flow-organizer-publish-event',
            ],
        ];
    }

    /** Whose story it is, from its name */
    public static function isOrganizers(int|string $name): bool
    {
        return str_starts_with((string) $name, '主催者');
    }

    private static function organizerEvent(string $eventId): string
    {
        return 'app://self/organizer-event?eventId=' . $eventId;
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
