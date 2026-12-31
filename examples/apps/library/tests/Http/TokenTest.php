<?php

declare(strict_types=1);

namespace MyVendor\Library\Http;

use Aura\Sql\ExtendedPdo;
use BEAR\Dev\Http\HttpResource;
use BEAR\Resource\ResourceObject;
use MyVendor\Library\Story\TestDb;
use Override;
use PHPUnit\Framework\TestCase;

use function hash;
use function json_decode;
use function str_repeat;

use const JSON_THROW_ON_ERROR;

/** The API as a client uses it: a token from POST /tokens, and no cookie. */
final class TokenTest extends TestCase
{
    private const string INDEX = __DIR__ . '/index.php';

    #[Override]
    protected function setUp(): void
    {
        (new TestDb())->copy('http');
    }

    public function testATokenSignsInUntilItIsRevoked(): void
    {
        $token = $this->issue(1001);
        $client = $this->client($token);
        $shelf = $client->get('/my-shelf');
        $this->assertSame(200, $shelf->code);
        $this->assertStringContainsString('"dueOn": "2027-01-28"', (string) $shelf->view);
        $this->assertSame(303, $client->put('/book-reserve', ['bookId' => 2])->code);
        $this->assertSame(403, $client->get('/counter')->code);

        $this->assertSame(204, $client->delete('/tokens')->code);
        $this->assertSame(401, $client->get('/my-shelf')->code);
    }

    public function testStaffLendWithAToken(): void
    {
        $ro = $this->client($this->issue(9001))->put('/book-lend', ['bookId' => 1, 'memberId' => 1005]);

        $this->assertSame(303, $ro->code);
        $this->assertStringStartsWith('/loan?loanId=', $ro->headers['Location'] ?? '');
    }

    public function testTheDatabaseKeepsOnlyAHashAndTheRoleComesFromTheDatabase(): void
    {
        $token = $this->issue(9001);
        $pdo = new ExtendedPdo((new TestDb())->dsn('http'));
        $this->assertSame([hash('sha256', $token)], $pdo->fetchCol('SELECT token_hash FROM tokens'));

        $this->assertSame(200, $this->client($token)->get('/counter')->code);
        $pdo->perform('UPDATE members SET is_staff = 0 WHERE id = 9001');
        $this->assertSame(403, $this->client($token)->get('/counter')->code);
    }

    public function testNoTokenAWrongOneAndAnExpiredOneAreRefused(): void
    {
        $this->assertSame(401, $this->client()->get('/books')->code);
        $this->assertSame(401, $this->client(str_repeat('0', 64))->get('/books')->code);

        $token = $this->issue(1001);
        (new ExtendedPdo((new TestDb())->dsn('http')))->exec("UPDATE tokens SET expires_at = '2027-01-20 01:00:00.000000'");
        $this->assertSame(401, $this->client($token)->get('/books')->code);
    }

    public function testRefusedInput(): void
    {
        $wrong = $this->client()->post('/tokens', ['memberId' => 1001, 'password' => 'wrong-one']);
        $this->assertSame(401, $wrong->code);
        $this->assertStringNotContainsString('wrong-one', (string) $wrong->view);
        $tooLong = $this->client()->post('/tokens', ['memberId' => 1001, 'password' => str_repeat('x', 201)]);
        $this->assertSame(400, $tooLong->code);
        $this->assertStringNotContainsString('xxxx', (string) $tooLong->view);
        $this->assertSame(400, $this->client()->post('/tokens', ['memberId' => 1001])->code);
        $this->assertSame(400, $this->client()->post('/tokens', ['memberId' => 'abc', 'password' => 'library'])->code);
        $this->assertSame(400, $this->client($this->issue(9001))->put('/book-lend', ['bookId' => 0, 'memberId' => 1005])->code);
        $this->assertSame(400, $this->client($this->issue(9001))->get('/books', ['keyword' => str_repeat('あ', 101)])->code);
    }

    private function issue(int $memberId): string
    {
        $ro = $this->client()->post('/tokens', ['memberId' => $memberId, 'password' => 'library']);
        $this->assertSame(201, $ro->code);
        $this->assertStringNotContainsString('library', (string) $ro->view);
        $this->assertHeader($ro, 'no-store');
        /** @var array{token: string} $body */
        $body = json_decode((string) $ro->view, true, 512, JSON_THROW_ON_ERROR);

        return $body['token'];
    }

    private function assertHeader(ResourceObject $ro, string $cacheControl): void
    {
        $this->assertStringContainsString($cacheControl, (string) ($ro->headers['Cache-Control'] ?? ''));
    }

    private function client(string|null $token = null): HttpResource
    {
        return HttpResource::create(self::INDEX, __DIR__ . '/log/token.log', $token === null ? [] : ['Authorization' => 'Bearer ' . $token]);
    }
}
