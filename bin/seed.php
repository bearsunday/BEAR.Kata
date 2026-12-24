<?php

declare(strict_types=1);

/**
 * Seed the database from var/fake/*.jsonl (same data that backs FakeSqlQuery).
 *
 * Usage: php bin/seed.php [--truncate]
 *
 * Tables filled: authors, categories, tags, articles, article_tags, auth_identities, media,
 * members, member_identities.
 * Referential integrity matches Phase 3 output, so seeded data is a superset
 * of what FakeSqlQuery returns in test/dev.
 */

use Doctrine\DBAL\Connection;

require dirname(__DIR__) . '/vendor/autoload.php';

$conn = require dirname(__DIR__) . '/migrations-db.php';
assert($conn instanceof Connection);

$fakeDir = dirname(__DIR__) . '/var/fake';
$loadJson = static fn (string $name) => array_map(
    static fn (string $line) => json_decode($line, true, 512, JSON_THROW_ON_ERROR),
    file($fakeDir . '/' . $name, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES),
);

$truncate = in_array('--truncate', $argv, true);
if ($truncate) {
    $conn->executeStatement('SET FOREIGN_KEY_CHECKS = 0');
    foreach (['member_identities', 'members', 'auth_identities', 'article_tags', 'articles', 'tags', 'categories', 'authors', 'media'] as $t) {
        $conn->executeStatement(sprintf('TRUNCATE TABLE `%s`', $t));
    }

    $conn->executeStatement('SET FOREIGN_KEY_CHECKS = 1');
    fwrite(STDOUT, "Truncated existing tables.\n");
}

$authors = $loadJson('author.jsonl');
foreach ($authors as $row) {
    $conn->insert('authors', [
        'id' => $row['id'],
        'name' => $row['name'],
        'email' => $row['email'],
        'bio' => (string) ($row['bio'] ?? ''),
    ]);
}

fwrite(STDOUT, sprintf("Seeded %d authors.\n", count($authors)));

// Categories: insert parentless first to satisfy FK self-reference
$categories = $loadJson('category.jsonl');
usort($categories, static fn ($a, $b) => ($a['parentId'] ?? 0) <=> ($b['parentId'] ?? 0));
foreach ($categories as $row) {
    $conn->insert('categories', [
        'id' => $row['id'],
        'slug' => $row['slug'],
        'name' => $row['name'],
        'description' => $row['description'] ?: null,
        'parent_id' => $row['parentId'] ?? null,
    ]);
}

fwrite(STDOUT, sprintf("Seeded %d categories.\n", count($categories)));

$tags = $loadJson('tag.jsonl');
foreach ($tags as $row) {
    $conn->insert('tags', [
        'id' => $row['id'],
        'slug' => $row['slug'],
        'name' => $row['name'],
    ]);
}

fwrite(STDOUT, sprintf("Seeded %d tags.\n", count($tags)));

$articles = $loadJson('article.jsonl');
foreach ($articles as $row) {
    $publishedAt = null;
    if (! empty($row['publishedAt'])) {
        $publishedAt = (new DateTimeImmutable($row['publishedAt']))->format('Y-m-d H:i:s');
    }

    $conn->insert('articles', [
        'id' => $row['id'],
        'slug' => $row['slug'],
        'title' => $row['title'],
        'body' => $row['body'],
        'excerpt' => $row['excerpt'] ?? null,
        'status' => $row['status'],
        'published_at' => $publishedAt,
        'author_id' => $row['authorId'],
        'category_id' => $row['categoryId'],
    ]);
}

fwrite(STDOUT, sprintf("Seeded %d articles.\n", count($articles)));

$articleTags = $loadJson('articleTag.jsonl');
foreach ($articleTags as $row) {
    $conn->insert('article_tags', [
        'article_id' => $row['articleId'],
        'tag_id' => $row['tagId'],
    ]);
}

fwrite(STDOUT, sprintf("Seeded %d article_tags links.\n", count($articleTags)));

$authIdentities = $loadJson('authIdentity.jsonl');
foreach ($authIdentities as $row) {
    $conn->insert('auth_identities', [
        'id' => $row['id'],
        'provider' => $row['provider'],
        'subject' => $row['subject'],
        'author_id' => $row['authorId'],
        'email' => $row['email'],
        'name' => $row['name'],
    ]);
}

fwrite(STDOUT, sprintf("Seeded %d auth_identities.\n", count($authIdentities)));

$members = $loadJson('member.jsonl');
foreach ($members as $row) {
    $conn->insert('members', ['id' => $row['id'], 'name' => $row['name']]);
}

fwrite(STDOUT, sprintf("Seeded %d members.\n", count($members)));

$memberIdentities = $loadJson('memberIdentity.jsonl');
foreach ($memberIdentities as $row) {
    $conn->insert('member_identities', [
        'provider' => $row['provider'],
        'subject' => $row['subject'],
        'member_id' => $row['memberId'],
    ]);
}

fwrite(STDOUT, sprintf("Seeded %d member_identities.\n", count($memberIdentities)));

$media = $loadJson('media.jsonl');
foreach ($media as $row) {
    $conn->insert('media', [
        'id' => $row['id'],
        'filename' => $row['filename'],
        'mime_type' => $row['mimeType'],
        'url' => $row['url'],
        'alt' => $row['alt'] ?? null,
        'width' => (int) $row['width'],
        'height' => (int) $row['height'],
    ]);
}

fwrite(STDOUT, sprintf("Seeded %d media.\n", count($media)));
fwrite(STDOUT, "Done.\n");
