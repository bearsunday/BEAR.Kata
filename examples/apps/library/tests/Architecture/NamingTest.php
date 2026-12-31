<?php

declare(strict_types=1);

namespace MyVendor\Library\Architecture;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;

use function array_diff;
use function array_merge;
use function array_values;
use function basename;
use function dirname;
use function file_get_contents;
use function glob;
use function is_dir;
use function is_file;
use function lcfirst;
use function preg_match;
use function preg_match_all;
use function preg_replace;
use function str_replace;
use function strtolower;
use function substr;

use const GLOB_ONLYDIR;
use const PREG_SET_ORDER;

/**
 * The names `docs/conventions.md` §3 fixes, checked in this app and in every app
 * under `examples/apps/`, if there are any. A new app copies this file and
 * changes only the namespace (step 7 of `docs/ja/story-driven.md`).
 *
 * `src/Query/Samples/` is out of scope: it maps second interfaces onto the
 * canonical SQL on purpose.
 */
final class NamingTest extends TestCase
{
    private const string READ_METHOD = '/^(item|last|by[A-Z]\w*|list([A-Z]\w*)?)$/';

    /** Response schemas of BEAR.Kata older than the camelCase rule. Do not add to this list. */
    private const array SNAKE_CASE_RESPONSE_SCHEMAS = [
        'auth_authorization',
        'auth_response',
        'author_profile',
        'cache_article_preview',
        'cache_article_tags',
        'crawl_article_list',
        'crawl_author',
        'crawl_tag_list',
        'write_response',
    ];

    /** @return array<string, array{string}> */
    public static function apps(): array
    {
        $root = dirname(__DIR__, 2);
        $apps = ['this app' => [$root]];
        foreach (glob($root . '/examples/apps/*/src', GLOB_ONLYDIR) ?: [] as $src) {
            $apps[basename(dirname($src))] = [dirname($src)];
        }

        return $apps;
    }

    public function testTheChecksReadTheCode(): void
    {
        foreach (self::apps() as [$app]) {
            $this->assertNotSame([], $this->queryMethods($app), $app);
        }
    }

    #[DataProvider('apps')]
    public function testSqlIdIsTheInterfaceAndTheMethod(string $app): void
    {
        $wrong = [];
        foreach ($this->queryMethods($app) as [$entity, , $sqlId, $method]) {
            $expected = $this->snake($entity) . '_' . $this->snake($method);
            if ($sqlId === $expected) {
                continue;
            }

            $wrong[] = "{$entity}::{$method}() is mapped to {$sqlId}, expected {$expected}";
        }

        $this->assertSame([], $wrong);
    }

    /** The SQL files come after the interfaces: until step 9, run with `--exclude-group sql-files`. */
    #[Group('sql-files')]
    #[DataProvider('apps')]
    public function testEverySqlIdHasAFile(string $app): void
    {
        $missing = [];
        foreach ($this->queryMethods($app) as [, , $sqlId]) {
            if (is_file("{$app}/var/db/sql/{$sqlId}.sql")) {
                continue;
            }

            $missing[] = $sqlId;
        }

        $this->assertSame([], $missing);
    }

    #[DataProvider('apps')]
    public function testReadsAreNounsAndWritesAreVerbs(string $app): void
    {
        $wrong = [];
        foreach ($this->queryMethods($app) as [$entity, $role, , $method]) {
            if ((preg_match(self::READ_METHOD, $method) === 1) === ($role === 'Query')) {
                continue;
            }

            $wrong[] = "{$entity}{$role}Interface::{$method}()";
        }

        $this->assertSame([], $wrong);
    }

    #[DataProvider('apps')]
    public function testDependencyIsNamedAfterItsInterface(string $app): void
    {
        $wrong = [];
        foreach ($this->phpFiles($app . '/src') as $file) {
            preg_match_all('/\b(\w+)(Query|Command)Interface \$(\w+)/', (string) file_get_contents($file), $matches, PREG_SET_ORDER);
            foreach ($matches as [, $entity, $role, $name]) {
                // SqlQueryInterface belongs to Ray.MediaQuery; a variation reads the entity it varies.
                if ($entity === 'Sql' || $entity === 'ArticleAsArray') {
                    continue;
                }

                if ($name === lcfirst($entity) . ($role === 'Command' ? 'Cmd' : '')) {
                    continue;
                }

                $wrong[] = basename($file) . ": {$entity}{$role}Interface \${$name}";
            }
        }

        $this->assertSame([], $wrong);
    }

    #[DataProvider('apps')]
    public function testCollectionResourceIsPlural(string $app): void
    {
        $wrong = [];
        foreach ($this->phpFiles($app . '/src/Resource') as $file) {
            if (preg_match('/List\.php$/', $file) !== 1) {
                continue;
            }

            $wrong[] = str_replace($app . '/', '', $file);
        }

        $this->assertSame([], $wrong);
    }

    #[DataProvider('apps')]
    public function testSchemaFileNames(string $app): void
    {
        $wrong = [];
        foreach (glob($app . '/var/json_schema/*.json') ?: [] as $file) {
            $name = basename($file, '.json');
            if (preg_match('/^[a-z][a-zA-Z0-9]*$/', $name) === 1) {
                continue;
            }

            $wrong[] = $name;
        }

        $this->assertSame([], array_values(array_diff($wrong, self::SNAKE_CASE_RESPONSE_SCHEMAS)));

        foreach (glob($app . '/var/json_validate/*.json') ?: [] as $file) {
            $this->assertMatchesRegularExpression('/^[a-z][a-z0-9]*(_[a-z0-9]+)*$/', basename($file, '.json'));
        }
    }

    /** @return list<array{string, string, string, string}> entity, Query or Command, SQL id, method */
    private function queryMethods(string $app): array
    {
        $methods = [];
        foreach ($this->phpFiles($app . '/src/Query') as $file) {
            if (basename(dirname($file)) === 'Samples' || preg_match('/^(\w+)(Query|Command)Interface\.php$/', basename($file), $name) !== 1) {
                continue;
            }

            preg_match_all("/#\\[DbQuery\\('(\\w+)'.*?function (\\w+)\\(/s", (string) file_get_contents($file), $matches, PREG_SET_ORDER);
            foreach ($matches as [, $sqlId, $method]) {
                $methods[] = [$name[1], $name[2], $sqlId, $method];
            }
        }

        return $methods;
    }

    /** @return list<string> */
    private function phpFiles(string $dir): array
    {
        $files = glob($dir . '/*.php') ?: [];
        foreach (glob($dir . '/*') ?: [] as $entry) {
            if (! is_dir($entry)) {
                continue;
            }

            $files = array_merge($files, $this->phpFiles($entry));
        }

        return $files;
    }

    private function snake(string $name): string
    {
        return substr(strtolower((string) preg_replace('/[A-Z]/', '_$0', '_' . lcfirst($name))), 1);
    }
}
