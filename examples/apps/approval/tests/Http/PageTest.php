<?php

declare(strict_types=1);

namespace MyVendor\Approval\Http;

use BEAR\Dev\Http\HttpResource;
use BEAR\Resource\ResourceObject;
use Override;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

use function copy;
use function dirname;
use function is_dir;
use function is_file;
use function mkdir;
use function str_repeat;
use function strcasecmp;

/** The HTML pages seen by a visitor and by each kind of signed-in user, and what they say when something is refused. */
final class PageTest extends TestCase
{
    private const int APPLICANT = 1;
    private const int APPROVER = 2;
    private const int OTHER_APPLICANT = 4;
    private const string DRAFT = '20f1a7f9-2b08-4d59-8a34-db81e553d85b';
    private const string DRAFT_ATTACHMENT = '38cd8c50-67a3-4631-8f67-5d834c0103fd';
    private const string SUBMITTED = 'dc663db3-035c-450e-b46a-d447aebc2c14';
    private const string RETURNED = '2d85aa35-3469-4f03-9f35-25dcb2bef991';
    private const string PENDING = '9ae11b25-a531-4861-9f51-1b1d654e5b5a';
    private const string PENDING_AT = '2025-12-09T04:24:49.263992Z';
    private const string STALE_AT = '2020-01-01T00:00:00.000000Z';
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
        $dbDir = dirname(__DIR__, 2) . '/var/db';
        if (! is_file($dbDir . '/test.sqlite3')) {
            $this->fail('No var/db/test.sqlite3. Run `composer sqlite:test`.');
        }

        copy($dbDir . '/test.sqlite3', $dbDir . '/html.sqlite3');
    }

    public function testRootGoesToTheRequestList(): void
    {
        $this->assertRedirect('/requests', $this->get(self::APPLICANT, '/'));
    }

    #[DataProvider('pagesForVisitors')]
    public function testVisitorIsSentToSignIn(string $path): void
    {
        $this->assertRedirect('/login', $this->get(null, $path, ['requestId' => self::DRAFT]));
    }

    /** @return iterable<string, array{string}> */
    public static function pagesForVisitors(): iterable
    {
        yield 'list' => ['/requests'];
        yield 'request, which embeds the app resource' => ['/request'];
        yield 'inbox' => ['/inbox'];
        yield 'history' => ['/request-history'];
    }

    public function testSignInSaysWhenNoServiceIsConfigured(): void
    {
        $page = $this->get(null, '/login');

        $this->assertSame(503, $page->code);
        $this->assertStringContainsString('サインインの設定がまだありません', (string) $page->view);
    }

    public function testTrialPickerIsHiddenUnlessEnabled(): void
    {
        $this->assertSame(404, $this->get(null, '/dev-sign-in', ['state' => 'x'])->code);
    }

    public function testApplicantIsToldTheInboxIsForApprovers(): void
    {
        $page = $this->get(self::APPLICANT, '/inbox');

        $this->assertSame(403, $page->code);
        $this->assertFailure('この画面は承認者だけが使えます', $page);
    }

    public function testAnotherApplicantsRequestIsNotFound(): void
    {
        $page = $this->get(self::OTHER_APPLICANT, '/request', ['requestId' => self::DRAFT]);

        $this->assertSame(404, $page->code);
        $this->assertFailure('その稟議は見つかりません', $page);
    }

    public function testUnknownPageIsNotFound(): void
    {
        $page = $this->get(self::APPLICANT, '/no-such-page');

        $this->assertSame(404, $page->code);
        $this->assertFailure('ページが見つかりません', $page);
    }

    public function testEditingASubmittedRequestIsRefusedWithTheReason(): void
    {
        $page = $this->post(self::APPLICANT, '/request-edit', ['requestId' => self::SUBMITTED, 'title' => '直す']);

        $this->assertSame(409, $page->code);
        $this->assertFailure('この稟議は、今の状態ではできません（提出済みなので直せません）', $page);
    }

    public function testDecidingAResubmittedRequestAsksToOpenItAgain(): void
    {
        $page = $this->post(self::APPROVER, '/request-approve', ['requestId' => self::PENDING, 'submittedAt' => self::STALE_AT]);

        $this->assertSame(409, $page->code);
        $this->assertFailure('この稟議は出し直されました。開き直して確かめてください', $page);
    }

    public function testConfirmingAResubmittedRequestAsksToOpenItAgain(): void
    {
        $page = $this->get(self::APPROVER, '/approve-confirm', ['requestId' => self::PENDING, 'submittedAt' => self::STALE_AT]);

        $this->assertSame(409, $page->code);
        $this->assertFailure('この稟議は出し直されました。開き直して確かめてください', $page);
    }

    /** @param array<string, string> $body */
    #[DataProvider('refusedInputs')]
    public function testRefusedInputSaysWhatIsMissing(int $actor, string $path, array $body, string $sentence): void
    {
        $page = $this->post($actor, $path, $body);

        $this->assertSame(400, $page->code);
        $this->assertFailure($sentence, $page);
    }

    /** @return iterable<string, array{int, string, array<string, string>, string}> */
    public static function refusedInputs(): iterable
    {
        $stale = ['requestId' => self::PENDING, 'submittedAt' => self::PENDING_AT];

        yield 'no title' => [self::APPLICANT, '/requests', ['title' => '', 'body' => '本文', 'amount' => '100'], '題名を入れてください'];
        yield 'blank title' => [self::APPLICANT, '/requests', ['title' => '  ', 'body' => '本文', 'amount' => '100'], '題名を入れてください'];
        yield 'long title' => [self::APPLICANT, '/requests', ['title' => str_repeat('あ', 51), 'body' => '本文', 'amount' => '100'], '題名は 50 文字までで入力してください'];
        yield 'no body' => [self::APPLICANT, '/requests', ['title' => '題名', 'body' => '', 'amount' => '100'], '本文を入れてください'];
        yield 'negative amount' => [self::APPLICANT, '/requests', ['title' => '題名', 'body' => '本文', 'amount' => '-1'], '金額は 0 円以上 1,000,000,000 円以下の整数で入力してください'];
        yield 'huge amount' => [self::APPLICANT, '/requests', ['title' => '題名', 'body' => '本文', 'amount' => '1000000001'], '金額は 0 円以上 1,000,000,000 円以下の整数で入力してください'];
        yield 'reject without a reason' => [self::APPROVER, '/request-reject', $stale + ['comment' => ''], '理由を入れてください'];
        yield 'reject with blanks only' => [self::APPROVER, '/request-reject', $stale + ['comment' => '  '], '理由を入れてください'];
        yield 'return without a reason' => [self::APPROVER, '/request-return', $stale + ['comment' => ''], '理由を入れてください'];
        yield 'reject with a long reason' => [self::APPROVER, '/request-reject', $stale + ['comment' => str_repeat('あ', 501)], '理由は 500 文字までで入力してください'];
        yield 'approve with a long comment' => [self::APPROVER, '/request-approve', $stale + ['comment' => str_repeat('あ', 501)], '理由は 500 文字までで入力してください'];
    }

    public function testMissingFieldsAreRefusedInOneSentence(): void
    {
        $page = $this->post(self::APPLICANT, '/requests', []);

        $this->assertSame(400, $page->code);
        $this->assertFailure('入力を確認してください', $page);
    }

    public function testNonNumericAmountIsRefusedInOneSentence(): void
    {
        $page = $this->post(self::APPLICANT, '/requests', ['title' => '題名', 'body' => '本文', 'amount' => 'abc']);

        $this->assertSame(400, $page->code);
        $this->assertFailure('入力を確認してください', $page);
    }

    public function testNonNumericPageIsRefused(): void
    {
        $page = $this->get(self::APPLICANT, '/requests', ['page' => 'abc']);

        $this->assertSame(400, $page->code);
        $this->assertFailure('入力を確認してください', $page);
    }

    public function testPostWithoutTokenIsRefused(): void
    {
        $page = $this->post(self::APPLICANT, '/request-submit', ['requestId' => self::DRAFT], withToken: false);

        $this->assertSame(403, $page->code);
        $this->assertStringNotContainsString('Exception', (string) $page->view);
    }

    public function testPostWithWrongTokenIsRefused(): void
    {
        $this->assertSame(403, $this->post(self::APPLICANT, '/request-submit', ['requestId' => self::DRAFT, '_csrf_token' => 'wrong'])->code);
    }

    /**
     * @param list<string> $shown
     * @param list<string> $hidden
     */
    #[DataProvider('formsByViewer')]
    public function testFormsShownToViewer(int $actor, string $requestId, array $shown, array $hidden): void
    {
        $view = (string) $this->get($actor, '/request', ['requestId' => $requestId])->view;

        foreach ($shown as $form) {
            $this->assertStringContainsString('class="' . $form . '"', $view);
        }

        foreach ($hidden as $form) {
            $this->assertStringNotContainsString('class="' . $form . '"', $view);
        }
    }

    /** @return iterable<string, array{int, string, list<string>, list<string>}> */
    public static function formsByViewer(): iterable
    {
        yield 'a draft is edited, attached to, submitted and deleted' => [self::APPLICANT, self::DRAFT, ['doUpdateRequest', 'doAttachFile', 'doSubmitRequest', 'doDeleteRequest'], ['doWithdrawRequest']];
        yield 'a returned request is edited, submitted again and withdrawn, not deleted' => [self::APPLICANT, self::RETURNED, ['doUpdateRequest', 'doAttachFile', 'doSubmitRequest', 'doWithdrawRequest'], ['doDeleteRequest']];
        yield 'a submitted request is only withdrawn' => [self::APPLICANT, self::SUBMITTED, ['doWithdrawRequest'], ['doUpdateRequest', 'doAttachFile', 'doSubmitRequest', 'doDeleteRequest']];
        yield 'an approver reading it gets no applicant forms' => [self::APPROVER, self::SUBMITTED, [], ['doUpdateRequest', 'doAttachFile', 'doSubmitRequest', 'doDeleteRequest', 'doWithdrawRequest']];
    }

    public function testReviewOffersTheThreeDecisions(): void
    {
        $view = (string) $this->get(self::APPROVER, '/review', ['requestId' => self::PENDING])->view;

        foreach (['goApproveConfirm', 'doRejectRequest', 'doReturnRequest'] as $form) {
            $this->assertStringContainsString('class="' . $form . '"', $view);
        }
    }

    public function testTimesAreShownInJapanWithUtcKept(): void
    {
        $view = (string) $this->get(self::APPROVER, '/review', ['requestId' => self::PENDING])->view;

        $this->assertStringContainsString('datetime="' . self::PENDING_AT . '">2025-12-09 13:24<', $view);
    }

    public function testInboxLinkIsOnlyForApprovers(): void
    {
        $this->assertStringNotContainsString('class="goApprovalInbox"', (string) $this->get(self::APPLICANT, '/requests')->view);
        $this->assertStringContainsString('class="goApprovalInbox"', (string) $this->get(self::APPROVER, '/requests')->view);
    }

    public function testAttachmentIsAlwaysADownload(): void
    {
        $page = $this->get(self::APPLICANT, '/attachment', ['attachmentId' => self::DRAFT_ATTACHMENT]);

        $this->assertSame(200, $page->code);
        $this->assertSame('application/octet-stream', $this->header($page, 'Content-Type'));
        $this->assertStringContainsString('attachment;', $this->header($page, 'Content-Disposition'));
        $this->assertSame('nosniff', $this->header($page, 'X-Content-Type-Options'));
    }

    public function testAnotherApplicantsAttachmentIsNotFound(): void
    {
        $page = $this->get(self::OTHER_APPLICANT, '/attachment', ['attachmentId' => self::DRAFT_ATTACHMENT]);

        $this->assertSame(404, $page->code);
    }

    /** @param array<string, mixed> $query */
    private function get(int|null $actor, string $path, array $query = []): ResourceObject
    {
        return $this->http($actor)->get($path, $query);
    }

    /** @param array<string, mixed> $body */
    private function post(int|null $actor, string $path, array $body, bool $withToken = true): ResourceObject
    {
        if ($withToken && ! isset($body['_csrf_token'])) {
            $body['_csrf_token'] = 'fake-csrf-token';
        }

        return $this->http($actor)->post($path, $body);
    }

    private function http(int|null $actor): HttpResource
    {
        $headers = ['Sec-Fetch-Site' => 'same-origin'];
        if ($actor !== null) {
            $headers['X-Test-Actor'] = (string) $actor;
        }

        return HttpResource::create(__DIR__ . '/html-index.php', __DIR__ . '/log/page-' . $this->name() . '.log', $headers);
    }

    /** One sentence, the way back to the list, and nothing of the server inside. */
    private function assertFailure(string $sentence, ResourceObject $page): void
    {
        $view = (string) $page->view;
        $this->assertStringContainsString($sentence, $view);
        $this->assertStringContainsString('href="/requests"', $view);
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
