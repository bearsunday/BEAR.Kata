<?php

declare(strict_types=1);

namespace MyVendor\Event\Http;

use BEAR\Dev\Http\HttpResource;
use BEAR\Resource\ResourceObject;
use MyVendor\Event\Fake\FakeCsrfToken;
use MyVendor\Event\Story\TestDb;
use Override;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

use function html_entity_decode;
use function is_dir;
use function mkdir;
use function parse_str;
use function parse_url;
use function preg_match;
use function str_repeat;
use function strcasecmp;

use const PHP_URL_QUERY;

final class PageTest extends TestCase
{
    private const string MISO = 'e0000000-0000-4000-8000-000000000001';
    private const string STARS_FULL = 'e0000000-0000-4000-8000-000000000002';
    private const string SOBA_CLOSED = 'e0000000-0000-4000-8000-000000000004';
    private const string CANCELLED = 'e0000000-0000-4000-8000-000000000006';
    private const string STARTED = 'e0000000-0000-4000-8000-000000000007';
    private const string DRAFT = 'e0000000-0000-4000-8000-000000000008';
    private const string KEY = '10000000-0000-4000-8000-000000000001';
    private const string SAME_ORIGIN = 'same-origin';
    private const array ORGANIZER = ['X-Test-Organizer' => '1'];
    private const array NEW_EVENT = ['title' => '朝市', 'startsAt' => '2027-02-01T09:00', 'endsAt' => '2027-02-01T11:00', 'place' => '駅前', 'capacity' => '20', 'description' => '朝の市です。'];
    private const array NOT_IN_A_PAGE = ['.php', '/vendor/', 'vnd.error', 'Exception'];

    #[Override]
    public static function setUpBeforeClass(): void
    {
        if (is_dir(__DIR__ . '/log')) {
            return;
        }

        mkdir(__DIR__ . '/log', 0777, true);
    }

    #[Override]
    protected function setUp(): void
    {
        (new TestDb())->copy('html');
    }

    public function testRootGoesToTheEventList(): void
    {
        $this->assertRedirect('/events', $this->attendee()->get('/'));
    }

    public function testReadingEventsStartsNoSession(): void
    {
        $this->assertSame('', $this->header($this->attendee()->get('/events'), 'Set-Cookie'));
    }

    /** @param array<string, string> $query */
    #[DataProvider('organizersPages')]
    public function testVisitorIsSentToSignIn(string $path, array $query): void
    {
        $this->assertRedirect('/login', $this->attendee()->get($path, $query));
    }

    /** @return iterable<string, array{string, array<string, string>}> */
    public static function organizersPages(): iterable
    {
        yield 'list' => ['/organizer-events', []];
        yield 'event' => ['/organizer-event', ['eventId' => self::MISO]];
        yield 'applicants' => ['/applicants', ['eventId' => self::MISO]];
        yield 'applicants as a file' => ['/applicants-csv', ['eventId' => self::MISO]];
    }

    public function testSignInAndOutOverTheSession(): void
    {
        $browser = $this->browser(['X-Test-Dev' => '1']);
        $callback = $this->pickMegumi($browser);

        $this->assertRedirect('/organizer-events', $browser->get($callback));
        $this->assertStringContainsString('森川恵', (string) $browser->get('/organizer-events')->view);

        $again = $browser->get($callback);
        $this->assertSame(401, $again->code, 'A state works once.');

        $this->assertRedirect('/events', $browser->post('/logout', ['_csrf_token' => FakeCsrfToken::TOKEN]));
        $this->assertRedirect('/login', $browser->get('/organizer-events'));
    }

    public function testOrganizerTakenOffTheTableIsSignedOut(): void
    {
        $browser = $this->browser(['X-Test-Dev' => '1']);
        $this->assertRedirect('/organizer-events', $browser->get($this->pickMegumi($browser)));
        $this->assertSame(200, $browser->get('/organizer-events')->code);

        $testDb = new TestDb();
        $testDb->connect($testDb->dsn('html'))->exec("DELETE FROM organizers WHERE email = 'megumi@example.com'");

        $this->assertRedirect('/login', $browser->get('/organizer-events'));

        // SQLite gives the id of the last row to the next one.
        $testDb->connect($testDb->dsn('html'))->exec("INSERT INTO organizers (id, name, email) VALUES (1, '山田新', 'arata@example.com')");

        $this->assertRedirect('/login', $browser->get('/organizer-events'));
    }

    public function testSignInForTrialsLeavesTheOrganizerFreeForGoogle(): void
    {
        $browser = $this->browser(['X-Test-Dev' => '1']);
        $this->assertRedirect('/organizer-events', $browser->get($this->pickMegumi($browser)));

        $testDb = new TestDb();
        $this->assertNull($testDb->connect($testDb->dsn('html'))->fetchValue("SELECT provider FROM organizers WHERE email = 'megumi@example.com'"));
    }

    public function testCallbackNeedsTheStateOfThisBrowser(): void
    {
        $picker = $this->header($this->browser(['X-Test-Dev' => '1'])->get('/login'), 'Location');
        parse_str((string) parse_url($picker, PHP_URL_QUERY), $query);

        $page = $this->browser(['X-Test-Dev' => '1'])->get('/login-callback', ['code' => 'megumi@example.com', 'state' => $query['state']]);

        $this->assertSame(401, $page->code);
        $this->assertStringContainsString('ログインを確かめられませんでした', (string) $page->view);
    }

    public function testOnlyOrganizersCanSignIn(): void
    {
        $browser = $this->browser(['X-Test-Dev' => '1']);
        parse_str((string) parse_url($this->header($browser->get('/login'), 'Location'), PHP_URL_QUERY), $query);

        $this->assertSame(401, $browser->get('/login-callback', ['code' => 'hanako@example.com', 'state' => $query['state']])->code);
        $this->assertRedirect('/login', $browser->get('/organizer-events'));
    }

    public function testSignInWithoutAPasswordIsOnlyInTheDevContext(): void
    {
        $this->assertSame(404, $this->attendee()->get('/dev-sign-in', ['state' => 'x'])->code);
    }

    public function testSignInThatIsNotConfiguredSaysSoWithoutTheDetails(): void
    {
        $page = $this->attendee()->get('/login');

        $this->assertSame(503, $page->code);
        $this->assertFailure('うまくいきませんでした。しばらくしてから、もう一度お試しください', '/events', $page);
    }

    public function testFormSentTwiceIsOneApplication(): void
    {
        $input = ['eventId' => self::MISO, 'attendeeName' => '新井みどり', 'email' => 'midori@example.com', 'idempotencyKey' => self::KEY];
        $first = $this->post($this->attendee(), '/applications', $input);
        $second = $this->post($this->attendee(), '/applications', $input);

        $this->assertStringStartsWith('/application?applicationToken=', $this->header($first, 'Location'));
        $this->assertRedirect($this->header($first, 'Location'), $second);

        $another = $this->post($this->attendee(), '/applications', ['idempotencyKey' => '10000000-0000-4000-8000-000000000002'] + $input);
        $this->assertSame(409, $another->code);
        $this->assertFailure('このメールアドレスでは、もう申し込まれています', '/events', $another);
    }

    /** @param array<string, string> $input */
    #[DataProvider('refusedApplications')]
    public function testRefusedApplicationSaysWhatToMend(array $input, string $sentence): void
    {
        $page = $this->post($this->attendee(), '/applications', $input + ['eventId' => self::MISO, 'attendeeName' => '新井みどり', 'email' => 'midori@example.com', 'idempotencyKey' => self::KEY]);

        $this->assertSame(400, $page->code);
        $this->assertFailure($sentence, '/events', $page);
    }

    /** @return iterable<string, array{array<string, string>, string}> */
    public static function refusedApplications(): iterable
    {
        yield 'no name' => [['attendeeName' => ''], '名前を入れてください'];
        yield 'blank name' => [['attendeeName' => '　'], '名前を入れてください'];
        yield 'long name' => [['attendeeName' => str_repeat('名', 51)], '名前は 50 文字までで入れてください'];
        yield 'no email' => [['email' => ''], 'メールアドレスを正しく入れてください'];
        yield 'not an email' => [['email' => 'midori'], 'メールアドレスを正しく入れてください'];
        yield 'long email' => [['email' => str_repeat('a', 250) . '@example.com'], 'メールアドレスを正しく入れてください'];
        yield 'not a key' => [['idempotencyKey' => 'x'], '入力を確認してください'];
    }

    /** @param array<string, string> $input */
    #[DataProvider('refusedEvents')]
    public function testRefusedEventSaysWhatToMend(array $input, string $sentence): void
    {
        $page = $this->post($this->organizer(), '/organizer-events', $input + self::NEW_EVENT);

        $this->assertSame(400, $page->code);
        $this->assertFailure($sentence, '/organizer-events', $page);
    }

    /** @return iterable<string, array{array<string, string>, string}> */
    public static function refusedEvents(): iterable
    {
        yield 'no title' => [['title' => ''], '題名を入れてください'];
        yield 'long title' => [['title' => str_repeat('題', 61)], '題名は 60 文字までで入れてください'];
        yield 'no start' => [['startsAt' => ''], '始まる日時を入れてください'];
        yield 'no such day' => [['startsAt' => '2027-02-30T09:00', 'endsAt' => '2027-02-30T11:00'], '始まる日時を入れてください'];
        yield 'null byte in a time' => [['startsAt' => "2027-02-01T09:00\0"], '始まる日時を入れてください'];
        yield 'no place' => [['place' => ' '], '場所を入れてください'];
        yield 'long description' => [['description' => str_repeat('説', 4001)], '説明は 4000 文字までで入れてください'];
        yield 'capacity 0' => [['capacity' => '0'], '定員は 1 から 500 までの数で入れてください'];
        yield 'capacity 501' => [['capacity' => '501'], '定員は 1 から 500 までの数で入れてください'];
        yield 'capacity is not a number' => [['capacity' => '十人'], '定員は 1 から 500 までの数で入れてください'];
    }

    public function testEventIsMadeInTheTimeOfJapan(): void
    {
        $created = $this->post($this->organizer(), '/organizer-events', self::NEW_EVENT);

        $view = (string) $this->organizer()->get($this->header($created, 'Location'))->view;
        $this->assertStringContainsString('datetime="2027-02-01T00:00:00Z">2027年2月1日（月）09:00<', $view);
        $this->assertStringContainsString('name="startsAt" value="2027-02-01T09:00"', $view);
    }

    public function testEditSendsOnlyWhatTheOrganizerChanged(): void
    {
        $opened = $this->fields((string) $this->organizer()->get('/organizer-event', ['eventId' => self::MISO])->view);
        // Meanwhile another organizer moves the event.
        $moved = $this->post($this->organizer(), '/event-edit', ['eventId' => self::MISO, 'place' => '市民ホール']);
        $this->assertSame(303, $moved->code);

        $this->assertSame(303, $this->post($this->organizer(), '/event-edit', ['title' => '冬の味噌づくり'] + $opened)->code);

        $view = (string) $this->organizer()->get('/organizer-event', ['eventId' => self::MISO])->view;
        $this->assertStringContainsString('<h1 class="title">冬の味噌づくり</h1>', $view);
        $this->assertStringContainsString('<dd class="place">市民ホール</dd>', $view);
    }

    /**
     * @param list<string> $shown
     * @param list<string> $hidden
     */
    #[DataProvider('formsByStatus')]
    public function testOnlyWhatCanBeDoneIsOffered(string $eventId, array $shown, array $hidden): void
    {
        $view = (string) $this->organizer()->get('/organizer-event', ['eventId' => $eventId])->view;
        foreach ($shown as $form) {
            $this->assertStringContainsString('class="' . $form . '"', $view);
        }

        foreach ($hidden as $form) {
            $this->assertStringNotContainsString('class="' . $form . '"', $view);
        }
    }

    /** @return iterable<string, array{string, list<string>, list<string>}> */
    public static function formsByStatus(): iterable
    {
        yield 'draft' => [self::DRAFT, ['doPublishEvent', 'doUpdateEvent', 'doDeleteEvent'], ['doCloseEvent', 'doCancelEvent']];
        yield 'published' => [self::MISO, ['doUpdateEvent', 'doCloseEvent', 'doCancelEvent'], ['doPublishEvent', 'doDeleteEvent']];
        yield 'closed' => [self::SOBA_CLOSED, ['doUpdateEvent', 'doCancelEvent'], ['doPublishEvent', 'doCloseEvent', 'doDeleteEvent']];
        yield 'cancelled' => [self::CANCELLED, [], ['doPublishEvent', 'doUpdateEvent', 'doCloseEvent', 'doCancelEvent', 'doDeleteEvent']];
        yield 'started' => [self::STARTED, [], ['doPublishEvent', 'doUpdateEvent', 'doCloseEvent', 'doCancelEvent', 'doDeleteEvent']];
    }

    #[DataProvider('eventsNotOpen')]
    public function testEventThatIsNotOpenHasNoFormButTheReason(string $eventId, string $reason): void
    {
        $view = (string) $this->attendee()->get('/event', ['eventId' => $eventId])->view;

        $this->assertStringNotContainsString('<form', $view);
        $this->assertStringContainsString($reason, $view);
    }

    /** @return iterable<string, array{string, string}> */
    public static function eventsNotOpen(): iterable
    {
        yield 'full' => [self::STARS_FULL, '満席のため、申込を受け付けていません。'];
        yield 'closed' => [self::SOBA_CLOSED, '申込を締め切りました。'];
        yield 'cancelled' => [self::CANCELLED, 'このイベントは中止になりました。'];
    }

    public function testDescriptionCannotCarryAScript(): void
    {
        $this->post($this->organizer(), '/event-edit', ['eventId' => self::MISO, 'description' => "<script>alert(1)</script>\n\n[押す](javascript:alert(1)) **太字**"]);

        foreach (['/event' => $this->attendee(), '/organizer-event' => $this->organizer()] as $path => $browser) {
            $view = (string) $browser->get($path, ['eventId' => self::MISO])->view;
            $this->assertStringContainsString('<strong>太字</strong>', $view);
            $this->assertStringNotContainsString('<script', $view);
            $this->assertStringNotContainsString('href="javascript:', $view);
        }
    }

    public function testApplicantsFileIsADownloadThatNoCacheKeeps(): void
    {
        $page = $this->organizer()->get('/applicants-csv', ['eventId' => self::SOBA_CLOSED]);

        $this->assertSame(200, $page->code);
        $this->assertStringStartsWith('text/csv', $this->header($page, 'Content-Type'));
        $this->assertStringContainsString('attachment;', $this->header($page, 'Content-Disposition'));
        $this->assertStringContainsString('no-store', $this->header($page, 'Cache-Control'));
        $this->assertStringContainsString('hanako@example.com', (string) $page->view);
    }

    /** @param array<string, string> $query */
    #[DataProvider('pagesWithNames')]
    public function testPageWithNamesOrAFormIsNotCached(string $path, array $query): void
    {
        $this->assertStringContainsString('no-store', $this->header($this->organizer()->get($path, $query), 'Cache-Control'));
    }

    /** @return iterable<string, array{string, array<string, string>}> */
    public static function pagesWithNames(): iterable
    {
        yield 'event with its form' => ['/event', ['eventId' => self::MISO]];
        yield 'applicants' => ['/applicants', ['eventId' => self::MISO]];
        yield 'organizer event' => ['/organizer-event', ['eventId' => self::MISO]];
    }

    public function testPostWithoutTheTokenIsRefused(): void
    {
        $page = $this->organizer()->post('/event-publish', ['eventId' => self::DRAFT]);

        $this->assertSame(403, $page->code);
        $this->assertFailure('この操作は受け付けられませんでした', '/organizer-events', $page);
    }

    public function testPostFromAnotherSiteIsRefusedEvenWithTheToken(): void
    {
        $page = $this->post($this->browser(['Sec-Fetch-Site' => 'cross-site'] + self::ORGANIZER), '/event-publish', ['eventId' => self::DRAFT]);

        $this->assertSame(403, $page->code);
        $this->assertStringContainsString('下書き', (string) $this->organizer()->get('/organizer-event', ['eventId' => self::DRAFT])->view);
    }

    public function testFailuresAreOneSentenceAndTheWayBack(): void
    {
        $this->assertFailure('ページが見つかりません', '/events', $this->attendee()->get('/no-such-page'));
        $this->assertFailure('入力を確認してください', '/events', $this->attendee()->get('/event'));
        $this->assertFailure('入力を確認してください', '/organizer-events', $this->organizer()->get('/organizer-events', ['page' => 'abc']));
        $this->assertFailure('そのイベントは見つかりません', '/events', $this->attendee()->get('/event', ['eventId' => self::DRAFT]));
    }

    /** @return string Where the sign-in page for trials sends the browser back to */
    private function pickMegumi(HttpResource $browser): string
    {
        $picker = $this->header($browser->get('/login'), 'Location');
        $this->assertStringStartsWith('/dev-sign-in?state=', $picker);
        $this->assertSame(1, preg_match('/href="([^"]+)">森川恵</', (string) $browser->get($picker)->view, $matches));

        return html_entity_decode($matches[1]);
    }

    /** @return array<string, string> The names and the values of the edit form, as a browser would send them */
    private function fields(string $view): array
    {
        $this->assertSame(1, preg_match('/<form[^>]+class="doUpdateEvent">.*?<\/form>/s', $view, $form));
        $fields = ['eventId' => self::MISO];
        foreach (['shown', 'title', 'place', 'capacity'] as $name) {
            $this->assertSame(1, preg_match('/name="' . $name . '" value="([^"]*)"/', $form[0], $matches));
            $fields[$name] = html_entity_decode($matches[1]);
        }

        $this->assertSame(1, preg_match('/<textarea[^>]*>(.*?)<\/textarea>/s', $form[0], $matches));
        $fields['description'] = html_entity_decode($matches[1]);

        return $fields;
    }

    /** @param array<string, string> $input */
    private function post(HttpResource $browser, string $path, array $input): ResourceObject
    {
        return $browser->post($path, $input + ['_csrf_token' => FakeCsrfToken::TOKEN]);
    }

    private function attendee(): HttpResource
    {
        return $this->browser([]);
    }

    private function organizer(): HttpResource
    {
        return $this->browser(self::ORGANIZER);
    }

    /** @param array<string, string> $headers */
    private function browser(array $headers): HttpResource
    {
        return HttpResource::create(__DIR__ . '/html-index.php', __DIR__ . '/log/page.log', $headers + ['Sec-Fetch-Site' => self::SAME_ORIGIN]);
    }

    private function assertFailure(string $sentence, string $back, ResourceObject $page): void
    {
        $view = (string) $page->view;
        $this->assertStringContainsString($sentence, $view);
        $this->assertStringContainsString('<p><a href="' . $back . '"', $view);
        foreach (self::NOT_IN_A_PAGE as $leak) {
            $this->assertStringNotContainsString($leak, $view);
        }
    }

    private function assertRedirect(string $location, ResourceObject $page): void
    {
        $this->assertSame(303, $page->code);
        $this->assertSame($location, $this->header($page, 'Location'));
    }

    private function header(ResourceObject $page, string $name): string
    {
        foreach ($page->headers as $key => $value) {
            if (strcasecmp((string) $key, $name) === 0) {
                return (string) $value;
            }
        }

        return '';
    }
}
