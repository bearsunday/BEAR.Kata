<?php

declare(strict_types=1);

namespace BEAR\Kata\Fake;

use Aura\Sql\ExtendedPdo;
use Aura\Sql\ExtendedPdoInterface;
use Ray\Di\ProviderInterface;

use function array_map;
use function dirname;
use function file;
use function json_decode;

use const FILE_IGNORE_NEW_LINES;
use const FILE_SKIP_EMPTY_LINES;
use const JSON_THROW_ON_ERROR;

/** @implements ProviderInterface<ExtendedPdoInterface> */
final class FakeExtendedPdoProvider implements ProviderInterface
{
    public function get(): ExtendedPdoInterface
    {
        $pdo = new ExtendedPdo('sqlite::memory:');
        $pdo->exec(<<<'SQL'
CREATE TABLE articles (
    id INTEGER PRIMARY KEY,
    slug TEXT NOT NULL,
    title TEXT NOT NULL,
    body TEXT NOT NULL,
    excerpt TEXT,
    status TEXT NOT NULL,
    published_at TEXT,
    author_id INTEGER NOT NULL,
    category_id INTEGER NOT NULL
)
SQL);

        /** @var list<array<string, mixed>> $rows */
        $rows = array_map(
            static fn (string $line) => json_decode($line, true, 512, JSON_THROW_ON_ERROR),
            file(dirname(__DIR__, 2) . '/var/fake/article.jsonl', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES),
        );

        foreach ($rows as $row) {
            $pdo->perform(
                <<<'SQL'
INSERT INTO articles (
    id,
    slug,
    title,
    body,
    excerpt,
    status,
    published_at,
    author_id,
    category_id
) VALUES (
    :id,
    :slug,
    :title,
    :body,
    :excerpt,
    :status,
    :publishedAt,
    :authorId,
    :categoryId
)
SQL,
                [
                    'id' => $row['id'],
                    'slug' => $row['slug'],
                    'title' => $row['title'],
                    'body' => $row['body'],
                    'excerpt' => $row['excerpt'] ?? null,
                    'status' => $row['status'],
                    'publishedAt' => $row['publishedAt'] ?? null,
                    'authorId' => $row['authorId'],
                    'categoryId' => $row['categoryId'],
                ],
            );
        }

        return $pdo;
    }
}
