<?php

declare(strict_types=1);

namespace MyVendor\Todo\Http;

use BEAR\Dev\Http\HttpResource;
use BEAR\Resource\ResourceInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

use function is_dir;
use function mkdir;

/**
 * Refused requests that no story row reaches: each page shows the sentence from templates/Error.php and a link to the lists.
 */
final class ErrorPageTest extends TestCase
{
    private const string BAD_INPUT = 'That could not be done. Check what you entered: list names and titles are required, and names, titles and notes can be up to 50 characters.';
    private const string NOT_FOUND = 'That page does not exist.';
    private const string SERVER_DETAIL = '#\.php|/vendor/|vnd\.error#';

    private static ResourceInterface $resource;

    public static function setUpBeforeClass(): void
    {
        $logDir = __DIR__ . '/log';
        if (! is_dir($logDir)) {
            mkdir($logDir, 0777, true);
        }

        self::$resource = HttpResource::create(__DIR__ . '/html-index.php', $logDir . '/error-page.log');
    }

    /** @return array<string, array{string, string, array<string, string>, int, string}> */
    public static function refusals(): array
    {
        return [
            'empty list name' => ['post', '/lists', ['listName' => ''], 400, self::BAD_INPUT],
            'list name of spaces' => ['post', '/lists', ['listName' => '   '], 400, self::BAD_INPUT],
            'no list name' => ['post', '/lists', [], 400, self::BAD_INPUT],
            'list id in letters' => ['get', '/todos', ['listId' => 'abc'], 400, self::BAD_INPUT],
            'unknown page' => ['get', '/no-such-page', [], 404, self::NOT_FOUND],
        ];
    }

    /** @param array<string, string> $query */
    #[DataProvider('refusals')]
    public function testRefusalShowsSentenceAndListLink(string $method, string $path, array $query, int $code, string $sentence): void
    {
        $ro = $method === 'post' ? self::$resource->post($path, $query) : self::$resource->get($path, $query);

        $this->assertSame($code, $ro->code);
        $this->assertStringContainsString($sentence, (string) $ro->view);
        $this->assertStringContainsString('href="/lists"', (string) $ro->view);
        $this->assertDoesNotMatchRegularExpression(self::SERVER_DETAIL, (string) $ro->view);
    }
}
