<?php

declare(strict_types=1);

namespace BEAR\Kata\Smoke;

use DateTimeImmutable;
use DateTimeInterface;
use DateTimeZone;
use Override;
use Ray\Di\AbstractModule;

use function abs;
use function assert;
use function date_default_timezone_get;
use function date_default_timezone_set;
use function is_string;
use function time;

/** The database keeps UTC whatever the default timezone of PHP is. */
final class ArticleDateTimeSqliteTest extends AbstractSqliteTestCase
{
    private string $timezone;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->timezone = date_default_timezone_get();
        date_default_timezone_set('Asia/Tokyo');
    }

    #[Override]
    protected function tearDown(): void
    {
        date_default_timezone_set($this->timezone);

        parent::tearDown();
    }

    public function testPublishUsesInjectedCurrentTime(): void
    {
        $id = $this->draft();
        $now = new class extends AbstractModule {
            protected function configure(): void
            {
                $this->bind(DateTimeInterface::class)->toInstance(new DateTimeImmutable('2026-01-02T03:04:05Z'));
            }
        };

        $published = $this->resource('hal-api-app', $now)->post('app://self/article-publish', ['id' => $id]);

        $this->assertSame('2026-01-02T03:04:05Z', $published->body['publishedAt']);
        $this->assertSame('2026-01-02 03:04:05', $this->publishedAt($id));
    }

    public function testCurrentTimeIsStoredInUtc(): void
    {
        $id = $this->draft();

        $published = $this->resource('hal-api-app')->post('app://self/article-publish', ['id' => $id]);

        $stored = $this->publishedAt($id);
        assert(is_string($stored));
        $storedAt = new DateTimeImmutable($stored, new DateTimeZone('UTC'));
        $this->assertLessThan(60, abs(time() - $storedAt->getTimestamp()));
        $this->assertSame($storedAt->format('Y-m-d\TH:i:s\Z'), $published->body['publishedAt']);
    }

    public function testOffsetIsStoredInUtc(): void
    {
        $id = $this->draft('2026-06-01T13:43:50+09:00');

        $this->assertSame('2026-06-01 04:43:50', $this->publishedAt($id));
    }

    public function testDraftKeepsNoPublishedAt(): void
    {
        $id = $this->draft();
        $this->assertNull($this->publishedAt($id));

        $this->resource('hal-api-app')->put('app://self/article', [
            'id' => $id,
            'title' => 'Still a draft',
            'body' => 'Body',
            'status' => 'draft',
        ]);

        $this->assertNull($this->publishedAt($id));
    }

    private function draft(string|null $publishedAt = null): int
    {
        $created = $this->resource('hal-api-app')->post('app://self/article', [
            'slug' => 'date-time',
            'title' => 'Date time',
            'body' => 'Body',
            'status' => 'draft',
            'publishedAt' => $publishedAt,
            'authorId' => 1,
            'categoryId' => 1,
        ]);

        return (int) $created->body['id'];
    }

    private function publishedAt(int $id): mixed
    {
        return $this->pdo->fetchValue('SELECT published_at FROM articles WHERE id = :id', ['id' => $id]);
    }
}
