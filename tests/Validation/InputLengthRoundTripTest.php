<?php

declare(strict_types=1);

namespace BEAR\Kata\Validation;

use BEAR\Kata\AbstractAppTestCase;
use PHPUnit\Framework\Attributes\DataProvider;

use function basename;
use function bin2hex;
use function dirname;
use function file_get_contents;
use function json_decode;
use function random_bytes;
use function sprintf;
use function str_pad;
use function str_repeat;

use const JSON_THROW_ON_ERROR;

/** What the input schema accepts on a write, the output schema accepts on the read that follows. */
final class InputLengthRoundTripTest extends AbstractAppTestCase
{
    /** @param array<string, mixed> $params */
    #[DataProvider('writes')]
    public function testAcceptedInputCanBeReadBack(string $uri, array $params): void
    {
        $created = $this->resource->post($uri, $params);
        $this->assertSame(201, $created->code);

        $read = $this->resource->get($uri, ['id' => $created->body['id']]);

        $this->assertSame(200, $read->code);
        foreach ($params as $name => $value) {
            $this->assertSame($value, $read->body[$name], $name);
        }
    }

    /** @return iterable<string, array{string, array<string, mixed>}> */
    public static function writes(): iterable
    {
        $unique = bin2hex(random_bytes(8));
        $article = ['authorId' => 1, 'categoryId' => 1];

        yield 'shortest article' => ['app://self/article', $article + ['slug' => 'z9z', 'title' => 'T', 'body' => 'B', 'excerpt' => '']];
        yield 'longest article' => [
            'app://self/article',
            $article +
            [
                'slug' => str_pad($unique, 100, 'a'),
                'title' => str_repeat('t', 255),
                'body' => str_repeat('b', 20000),
                'excerpt' => str_repeat('e', 1000),
            ],
        ];

        yield 'shortest category' => ['app://self/category', ['slug' => 'z', 'name' => 'N', 'description' => '']];
        yield 'longest category' => [
            'app://self/category',
            ['slug' => str_pad($unique, 100, 'a'), 'name' => str_repeat('n', 100), 'description' => str_repeat('d', 1000)],
        ];

        yield 'shortest tag' => ['app://self/tag', ['slug' => 'z', 'name' => 'N']];
        yield 'longest tag' => ['app://self/tag', ['slug' => str_pad($unique, 100, 'a'), 'name' => str_repeat('n', 100)]];
        yield 'shortest author' => ['app://self/author', ['name' => 'N', 'email' => 'a@b.co', 'bio' => '']];
        yield 'longest author' => [
            'app://self/author',
            [
                'name' => str_repeat('n', 100),
                'email' => $unique . '@' . str_repeat(str_repeat('d', 55) . '.', 3) . 'co',
                'bio' => str_repeat('b', 1000),
            ],
        ];

        yield 'shortest media' => ['app://self/media', ['filename' => 'f', 'mimeType' => 'a/b', 'url' => '/', 'alt' => '']];
        yield 'longest media' => [
            'app://self/media',
            [
                'filename' => str_pad($unique, 191, 'f'),
                'mimeType' => str_pad('image/', 64, 'm'),
                'url' => str_pad('/', 255, 'u'),
                'alt' => str_repeat('a', 255),
            ],
        ];
    }

    #[DataProvider('schemaPairs')]
    public function testOutputLengthsCoverInputLengths(string $input, string $output): void
    {
        $outputs = $this->properties($output);
        $compared = 0;
        foreach ($this->properties($input) as $name => $in) {
            if (! isset($outputs[$name]) || ! $this->isString($in)) {
                continue;
            }

            $label = sprintf('%s: %s', basename($input), $name);
            $this->assertLessThanOrEqual($in['minLength'] ?? 0, $outputs[$name]['minLength'] ?? 0, $label);
            if (isset($outputs[$name]['maxLength'])) {
                $this->assertArrayHasKey('maxLength', $in, $label);
                $this->assertGreaterThanOrEqual($in['maxLength'], $outputs[$name]['maxLength'], $label);
            }

            $compared++;
        }

        $this->assertGreaterThan(0, $compared);
    }

    /** @return iterable<string, array{string, string}> */
    public static function schemaPairs(): iterable
    {
        $var = dirname(__DIR__, 2) . '/var';
        $inputs = [
            'article' => ['article_create', 'article_update'],
            'category' => ['category_create', 'category_update'],
            'tag' => ['tag_create', 'tag_update'],
            'author' => ['author_create', 'author_update'],
            'media' => ['media_create', 'media_upload'],
        ];
        foreach ($inputs as $output => $names) {
            foreach ($names as $name) {
                yield $name => [sprintf('%s/json_validate/%s.json', $var, $name), sprintf('%s/json_schema/%s.json', $var, $output)];
            }
        }
    }

    /** @return array<string, array<string, mixed>> */
    private function properties(string $file): array
    {
        return json_decode((string) file_get_contents($file), true, 512, JSON_THROW_ON_ERROR)['properties'];
    }

    /** @param array<string, mixed> $schema */
    private function isString(array $schema): bool
    {
        return $schema['type'] === 'string' || $schema['type'] === ['string', 'null'];
    }
}
