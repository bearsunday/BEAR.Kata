<?php

declare(strict_types=1);

namespace MyVendor\Library\Http;

use BEAR\Dev\Http\HttpResource;
use MyVendor\Library\Fake\FakeCsrfToken;
use MyVendor\Library\Story\Stories;
use MyVendor\Library\Story\TestDb;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

use function str_repeat;

/** Every refused request shows a sentence and a way back, and nothing of the server. */
final class ErrorPageTest extends TestCase
{
    private const string SERVER_DETAIL = '#\.php|/vendor/|vnd\.error|Exception|"message"#';
    private const string FORBIDDEN = 'この操作は受け付けられませんでした。';

    /** @return array<string, array{int, string, string, array<string, int|string>, int, string}> */
    public static function refusals(): array
    {
        $token = ['_csrf_token' => FakeCsrfToken::TOKEN];
        $resident = Stories::RESIDENT;
        $staff = Stories::STAFF;

        return [
            'no such page' => [$resident, 'get', '/no-such-page', [], 404, 'ページが見つかりません'],
            'no such book' => [$resident, 'get', '/book', ['bookId' => 999], 404, 'その本は見つかりません'],
            'book number in letters' => [$resident, 'get', '/book', ['bookId' => 'abc'], 400, '入力を確認してください'],
            'no book number' => [$resident, 'get', '/book', [], 400, '入力を確認してください'],
            'long word' => [$resident, 'get', '/books', ['keyword' => str_repeat('あ', 101)], 400, '探す言葉は 100 文字までで入れてください'],
            'reserve a book on the shelf' => [$resident, 'post', '/book-reserve', ['bookId' => 1] + $token, 409, 'この本は今借りられるので、予約は要りません'],
            'reserve without the token' => [$resident, 'post', '/book-reserve', ['bookId' => 2], 403, self::FORBIDDEN],
            'resident at the counter' => [$resident, 'get', '/counter', [], 403, 'この画面は係だけが使えます'],
            'resident lends' => [$resident, 'post', '/book-lend', ['bookId' => 1, 'memberId' => 1001] + $token, 403, 'この画面は係だけが使えます'],
            'no such book at the counter' => [$staff, 'get', '/counter-book', ['bookId' => 999], 404, 'その本は見つかりません'],
            'no such loan' => [$staff, 'get', '/loan', ['loanId' => 'x'], 404, 'その貸出は見つかりません'],
            'lend to number 0' => [$staff, 'post', '/book-lend', ['bookId' => 1, 'memberId' => 0] + $token, 400, '利用者番号は 1 以上の数字で入れてください'],
            'lend to an empty number' => [$staff, 'post', '/book-lend', ['bookId' => 1, 'memberId' => ''] + $token, 400, '入力を確認してください'],
            'fourth book' => [$staff, 'post', '/book-lend', ['bookId' => 1, 'memberId' => 1003] + $token, 409, 'この人は 3 冊借りているので、貸せません'],
        ];
    }

    /** @param array<string, int|string> $query */
    #[DataProvider('refusals')]
    public function testRefusalShowsASentenceAndAWayBack(int $actor, string $method, string $path, array $query, int $code, string $sentence): void
    {
        (new TestDb())->copy('html');
        $browser = HttpResource::create(__DIR__ . '/html-index.php', __DIR__ . '/log/error-page.log', ['Sec-Fetch-Site' => 'same-origin', 'X-Test-Actor' => (string) $actor]);
        $ro = $method === 'post' ? $browser->post($path, $query) : $browser->get($path, $query);

        $this->assertSame($code, $ro->code);
        $this->assertStringContainsString($sentence, (string) $ro->view);
        $this->assertStringContainsString('class="goBookList"', (string) $ro->view);
        $this->assertDoesNotMatchRegularExpression(self::SERVER_DETAIL, (string) $ro->view);
    }

    public function testAPostFromAnotherSiteIsRefusedEvenWithTheToken(): void
    {
        (new TestDb())->copy('html');
        $browser = HttpResource::create(__DIR__ . '/html-index.php', __DIR__ . '/log/error-page.log', ['Sec-Fetch-Site' => 'cross-site', 'Origin' => 'https://evil.example.com', 'X-Test-Actor' => (string) Stories::STAFF]);
        $ro = $browser->post('/book-lend', ['bookId' => 1, 'memberId' => 1005, '_csrf_token' => FakeCsrfToken::TOKEN]);

        $this->assertSame(403, $ro->code);
        $this->assertStringContainsString(self::FORBIDDEN, (string) $ro->view);
    }

    public function testNamesAndWordsAreEscaped(): void
    {
        (new TestDb())->copy('html');
        $browser = HttpResource::create(__DIR__ . '/html-index.php', __DIR__ . '/log/error-page.log', ['X-Test-Actor' => (string) Stories::RESIDENT]);
        $view = (string) $browser->get('/books', ['keyword' => '"><script>alert(1)</script>'])->view;

        $this->assertStringNotContainsString('<script>', $view);
        $this->assertStringContainsString('&lt;script&gt;', $view);
    }
}
