<?php

declare(strict_types=1);

namespace MyVendor\SalesImport\Http;

use BEAR\Dev\Http\HttpResource;
use BEAR\Resource\ResourceInterface;
use Koriym\FileUpload\FileUpload;
use MyVendor\SalesImport\Fake\FakeCsrfToken;
use MyVendor\SalesImport\Story\TestDb;
use MyVendor\SalesImport\Story\TooManyRowsCsv;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

use function dirname;
use function is_dir;
use function mkdir;

/**
 * Every refused request shows a sentence of stories.md and a link to the list of imports, and nothing of the server.
 */
final class ErrorPageTest extends TestCase
{
    private const string BAD_INPUT = '入力が正しくありません。取り込みの一覧からやり直してください。';
    private const string NOT_FOUND = 'ページが見つかりません。';
    private const string FORBIDDEN = 'この操作は受け付けられませんでした。';
    private const string WAITING = 'a7fd720b-0b22-4ef0-a814-2eb19faae8e3';
    private const string SERVER_DETAIL = '#\.php|/vendor/|vnd\.error#';

    private static ResourceInterface $resource;

    public static function setUpBeforeClass(): void
    {
        (new TestDb())->copy('html.sqlite3');
        (new TooManyRowsCsv())->write();
        $logDir = __DIR__ . '/log';
        if (! is_dir($logDir)) {
            mkdir($logDir, 0777, true);
        }

        self::$resource = HttpResource::create(__DIR__ . '/html-index.php', $logDir . '/error-page.log', ['Sec-Fetch-Site' => 'same-origin']);
    }

    public static function tearDownAfterClass(): void
    {
        (new TooManyRowsCsv())->remove();
    }

    /** @return array<string, array{string, string, array<string, string>, int, string}> */
    public static function refusals(): array
    {
        $token = ['_csrf_token' => FakeCsrfToken::TOKEN];

        return [
            'no file' => ['post', '/imports', $token, 400, 'ファイルが選ばれていません。'],
            'import not found' => ['get', '/import', ['importId' => '00000000-0000-4000-8000-000000000999'], 404, 'その取り込みは見つかりません。'],
            'import id in letters' => ['get', '/import', ['importId' => 'abc'], 400, self::BAD_INPUT],
            'no import id' => ['get', '/import', [], 400, self::BAD_INPUT],
            'cancel a waiting import' => ['post', '/import-cancel', ['importId' => self::WAITING] + $token, 409, '取り込みが終わっていないので、取り消せません。'],
            'no month' => ['get', '/month', [], 400, self::BAD_INPUT],
            'month 13' => ['get', '/month', ['month' => '2026-13'], 400, self::BAD_INPUT],
            'month without sales' => ['get', '/month', ['month' => '2024-01'], 404, 'その月の売上は見つかりません。'],
            'unknown page' => ['get', '/no-such-page', [], 404, self::NOT_FOUND],
            'post without the token' => ['post', '/import-cancel', ['importId' => self::WAITING], 403, self::FORBIDDEN],
        ];
    }

    /** @param array<string, string> $query */
    #[DataProvider('refusals')]
    public function testRefusalShowsSentenceAndListLink(string $method, string $path, array $query, int $code, string $sentence): void
    {
        $ro = $method === 'post' ? self::$resource->post($path, $query) : self::$resource->get($path, $query);

        $this->assertRefusal($ro->code, (string) $ro->view, $code, $sentence);
    }

    /** @return array<string, array{string, string}> The file, relative to the app, and the sentence */
    public static function refusedFiles(): array
    {
        return [
            'not a CSV' => ['tests/fixtures/sales.txt', 'CSV のファイルではありません。'],
            'empty' => ['tests/fixtures/empty.csv', 'ファイルが空です。'],
            'another header' => ['tests/fixtures/bad-header.csv', '1 行目の見出しが違います。売上日,レシート番号,明細番号,商品名,数量,金額 の順にしてください。'],
            'over 10,000 rows' => [TooManyRowsCsv::PATH, '1 万行か 2MB を超えています。分けて上げてください。'],
        ];
    }

    #[DataProvider('refusedFiles')]
    public function testRefusedFileShowsWhy(string $file, string $sentence): void
    {
        $ro = self::$resource->get('page://self/imports#link=self:doUploadSales', ['salesFile' => FileUpload::fromFile(dirname(__DIR__, 2) . '/' . $file)]);

        $this->assertRefusal($ro->code, (string) $ro->view, 400, $sentence);
    }

    private function assertRefusal(int $actualCode, string $view, int $code, string $sentence): void
    {
        $this->assertSame($code, $actualCode);
        $this->assertStringContainsString($sentence, $view);
        $this->assertStringContainsString('href="/imports"', $view);
        $this->assertDoesNotMatchRegularExpression(self::SERVER_DETAIL, $view);
    }
}
