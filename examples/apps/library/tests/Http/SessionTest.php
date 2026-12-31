<?php

declare(strict_types=1);

namespace MyVendor\Library\Http;

use BEAR\Dev\Http\HttpResource;
use BEAR\Resource\ResourceObject;
use MyVendor\Library\Story\TestDb;
use Override;
use PHPUnit\Framework\TestCase;

use function dirname;
use function file_get_contents;
use function glob;
use function preg_match;
use function strtolower;

/** The pages as a browser uses them: the login form, the session cookie and the CSRF token of each form. */
final class SessionTest extends TestCase
{
    private HttpResource $browser;

    #[Override]
    protected function setUp(): void
    {
        (new TestDb())->copy('html');
        $this->browser = HttpResource::create(__DIR__ . '/html-index.php', __DIR__ . '/log/session.log', ['Sec-Fetch-Site' => 'same-origin']);
    }

    public function testAVisitorIsSentToTheLoginPage(): void
    {
        foreach (['/', '/books', '/my-shelf', '/counter', '/book?bookId=1'] as $path) {
            $ro = $this->browser->get($path);
            $this->assertSame([303, '/login'], [$ro->code, $ro->headers['Location'] ?? null], $path);
        }

        $this->assertStringNotContainsString('<nav', (string) $this->browser->get('/login')->view);
    }

    public function testResidentSignsInReservesAndSignsOut(): void
    {
        $login = $this->signIn('1001');
        $this->assertSame([303, '/'], [$login->code, $login->headers['Location'] ?? null]);
        $home = $this->browser->get('/');
        $this->assertSame([303, '/books'], [$home->code, $home->headers['Location'] ?? null]);

        $book = $this->browser->get('/book', ['bookId' => 2]);
        $this->assertStringContainsString('山田花子', (string) $book->view);
        $this->assertStringNotContainsString('/counter', (string) $book->view);
        $this->assertStringContainsString('no-store', (string) ($book->headers['Cache-Control'] ?? ''));
        $reserved = $this->browser->post('/book-reserve', ['bookId' => 2, '_csrf_token' => $this->token((string) $book->view)]);
        $this->assertSame([303, '/book?bookId=2'], [$reserved->code, $reserved->headers['Location'] ?? null]);
        $this->assertSame(403, $this->browser->get('/counter')->code);

        $shelf = (string) $this->browser->get('/my-shelf')->view;
        $this->assertSame(303, $this->browser->post('/logout', ['_csrf_token' => $this->token($shelf)])->code);
        $this->assertSame(303, $this->browser->get('/my-shelf')->code);
    }

    public function testStaffStartAtTheCounter(): void
    {
        $this->signIn('9001');

        $this->assertSame('/counter', $this->browser->get('/')->headers['Location'] ?? null);
        $this->assertSame(200, $this->browser->get('/counter')->code);
    }

    public function testTheCookieIsHiddenFromScriptsAndChangesAtSignIn(): void
    {
        $before = $this->cookie($this->browser->get('/login')->headers);
        $after = $this->cookie($this->signIn('1001')->headers);

        $this->assertMatchesRegularExpression('/httponly/', strtolower($before));
        $this->assertMatchesRegularExpression('/samesite=lax/', strtolower($before));
        $this->assertNotSame($before, $after);
    }

    public function testAWrongPasswordSaysSoAndTheSixthTryIsStopped(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $ro = $this->signIn('1001', 'wrong');
            $this->assertSame(401, $ro->code);
            $this->assertStringContainsString('role="alert"', (string) $ro->view);
        }

        $this->assertSame(429, $this->signIn('1001')->code);
        $this->assertSame(303, $this->browser->get('/my-shelf')->code);
    }

    public function testARefusedPasswordIsNotWrittenToTheErrorLog(): void
    {
        $this->assertSame(400, $this->signIn('abc', 'secret-in-the-log')->code);

        foreach (glob(dirname(__DIR__, 2) . '/var/log/*/*.log') ?: [] as $file) {
            $this->assertStringNotContainsString('secret-in-the-log', (string) file_get_contents($file), $file);
        }
    }

    private function signIn(string $memberId, string $password = 'library'): ResourceObject
    {
        return $this->browser->post('/login', ['memberId' => $memberId, 'password' => $password, '_csrf_token' => $this->token((string) $this->browser->get('/login')->view)]);
    }

    private function token(string $html): string
    {
        $this->assertSame(1, preg_match('/name="_csrf_token" value="([^"]+)"/', $html, $match));

        return $match[1] ?? '';
    }

    /** @param array<string, string> $headers */
    private function cookie(array $headers): string
    {
        $this->assertArrayHasKey('Set-Cookie', $headers);

        return $headers['Set-Cookie'];
    }
}
