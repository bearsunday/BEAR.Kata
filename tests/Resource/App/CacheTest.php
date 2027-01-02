<?php

declare(strict_types=1);

namespace BEAR\Kata\Resource\App;

use BEAR\Kata\Injector;
use BEAR\Kata\Module\CacheShowcaseModule;
use BEAR\Kata\Resource\App\Cache\ArticlePreview;
use BEAR\RepositoryModule\Annotation\CacheLog;
use BEAR\RepositoryModule\Annotation\DonutCache;
use BEAR\Resource\ResourceInterface;
use BEAR\Sunday\Extension\Transfer\HttpCacheInterface;
use Koriym\SemanticLogger\SemanticLogger;
use Koriym\SemanticLogger\SemanticLoggerInterface;
use PHPUnit\Framework\TestCase;
use Ray\Di\AbstractModule;
use Ray\Di\Scope;
use ReflectionClass;

use function array_column;
use function is_array;
use function is_string;
use function json_decode;
use function json_encode;
use function uniqid;

use const JSON_THROW_ON_ERROR;

/**
 * Donut cache pipeline showcase for list resources.
 *
 * Articles/Categories are annotated with #[CacheableResponse] (class level).
 * Article, ArticlePublish, Author and Category writes carry
 * #[Purge(uri: 'app://self/{collection}')] so the matching list cache is
 * invalidated after the write. This
 * test asserts those operations show up in the cache log (the `#[CacheLog]`
 * SemanticLogger), which is the educational signal that the wiring is in place.
 *
 * Query-string variants (e.g. app://self/articles?categoryId=3) keep their own
 * cache entries. The purge of the canonical URI drops them too, because their
 * extra parameters have default values — see scope.md D1.
 */
final class CacheTest extends TestCase
{
    private ResourceInterface $resource;
    private SemanticLoggerInterface $logger;

    protected function setUp(): void
    {
        $injector = Injector::getOverrideInstance('test-hal-api-app', new class extends AbstractModule {
            protected function configure(): void
            {
                $this->bind(SemanticLoggerInterface::class)->annotatedWith(CacheLog::class)->to(SemanticLogger::class)->in(Scope::SINGLETON);
            }
        });
        $this->resource = $injector->getInstance(ResourceInterface::class);
        $this->logger = $injector->getInstance(SemanticLoggerInterface::class, CacheLog::class);
        $this->logger->flush();
    }

    public function testArticlesGetTriggersDonutPipeline(): void
    {
        $ro = $this->resource->get('app://self/articles');
        $this->assertSame(200, $ro->code);
        $this->assertArrayHasKey('ETag', $ro->headers);

        $events = $this->cacheEvents();
        $this->assertContains('app://self/articles', $events['put_donut'] ?? []);
        $this->assertContains('app://self/articles', $events['save_donut'] ?? []);
    }

    public function testArticlePreviewUsesExplicitDonutCache(): void
    {
        $reflection = new ReflectionClass(ArticlePreview::class);
        $this->assertNotEmpty($reflection->getAttributes(DonutCache::class));

        $ro = $this->resource->get('app://self/cache/article-preview', ['id' => 1]);
        $this->assertSame(200, $ro->code);
        $body = json_decode((string) $ro, true, 512, JSON_THROW_ON_ERROR);
        $this->assertIsArray($body);
        $this->assertSame(1, $body['id']);
        $this->assertSame('DonutCache explicit HAL preview', $body['cachePattern']);
        $this->assertArrayNotHasKey('_embedded', $body);

        $this->assertContains('app://self/cache/article-preview?id=1', $this->cacheEvents()['put_donut'] ?? []);
    }

    public function testArticlePostPurgesArticlesList(): void
    {
        $this->resource->get('app://self/articles');
        $this->logger->flush();

        $post = $this->resource->post('app://self/article', [
            'slug' => 'cache-purge-' . uniqid(),
            'title' => 'Cache purge demo',
            'body' => 'body',
            'authorId' => 1,
            'categoryId' => 1,
            'status' => 'draft',
        ]);
        $this->assertSame(201, $post->code);

        $this->assertPurgedArticlesList();
    }

    public function testArticlePostDropsTheCachedCategoryVariant(): void
    {
        // The default test context stores nothing (NullAdapter).
        $injector = Injector::getOverrideInstance('test-hal-api-app', new CacheShowcaseModule());
        $this->resource = $injector->getInstance(ResourceInterface::class);
        $httpCache = $injector->getInstance(HttpCacheInterface::class);
        $query = ['categoryId' => 1];
        $etag = $this->resource->get('app://self/articles', $query)->headers['ETag'];
        $this->assertTrue($httpCache->isNotModified(['HTTP_IF_NONE_MATCH' => $etag]));

        $id = $this->createArticle();

        $this->assertFalse($httpCache->isNotModified(['HTTP_IF_NONE_MATCH' => $etag]));
        $list = json_decode((string) $this->resource->get('app://self/articles', $query), true, 512, JSON_THROW_ON_ERROR);
        $this->assertContains($id, array_column($list['items'], 'id'));
    }

    public function testArticlePutPurgesArticlesList(): void
    {
        $id = $this->createArticle();
        $this->logger->flush();

        $put = $this->resource->put('app://self/article', [
            'id' => $id,
            'title' => 'Updated',
            'body' => 'updated body',
            'status' => 'published',
        ]);
        $this->assertSame(200, $put->code);

        $this->assertPurgedArticlesList();
    }

    public function testArticleDeletePurgesArticlesList(): void
    {
        $id = $this->createArticle();
        $this->logger->flush();

        $delete = $this->resource->delete('app://self/article', ['id' => $id]);
        $this->assertSame(204, $delete->code);

        $this->assertPurgedArticlesList();
    }

    public function testArticlePublishPurgesArticlesList(): void
    {
        $id = $this->createArticle();
        $this->logger->flush();

        $publish = $this->resource->post('app://self/article-publish', ['id' => $id]);
        $this->assertSame(200, $publish->code);

        $this->assertPurgedArticlesList();
    }

    public function testAuthorWritesPurgeAuthorsList(): void
    {
        $email = 'cache-purge-' . uniqid() . '@example.com';

        $this->logger->flush();
        $post = $this->resource->post('app://self/author', ['name' => 'Cache purge', 'email' => $email]);
        $this->assertSame(201, $post->code);
        $this->assertContains('app://self/authors', $this->cacheEvents()['purge'] ?? []);

        $put = $this->resource->put('app://self/author', ['id' => $post->body['id'], 'name' => 'Renamed', 'email' => $email]);
        $this->assertSame(200, $put->code);
        $this->assertContains('app://self/authors', $this->cacheEvents()['purge'] ?? []);
    }

    public function testCategoriesGetTriggersDonutPipeline(): void
    {
        $ro = $this->resource->get('app://self/categories');
        $this->assertSame(200, $ro->code);

        $this->assertContains('app://self/categories', $this->cacheEvents()['put_donut'] ?? []);
    }

    public function testCategoryWritesPurgeCategoriesList(): void
    {
        $slug = 'cache-purge-cat-' . uniqid();

        $this->logger->flush();
        $post = $this->resource->post('app://self/category', [
            'slug' => $slug,
            'name' => 'Cache purge cat',
        ]);
        $this->assertSame(201, $post->code);
        $this->assertPurgedCategoriesList();

        $id = $post->body['id'];
        $this->logger->flush();
        $put = $this->resource->put('app://self/category', [
            'id' => $id,
            'name' => 'Renamed',
        ]);
        $this->assertSame(200, $put->code);
        $this->assertPurgedCategoriesList();

        $this->logger->flush();
        $delete = $this->resource->delete('app://self/category', ['id' => $id]);
        $this->assertSame(204, $delete->code);
        $this->assertPurgedCategoriesList();
    }

    private function createArticle(): int
    {
        $post = $this->resource->post('app://self/article', [
            'slug' => 'cache-purge-' . uniqid(),
            'title' => 'Seed for purge test',
            'body' => 'body',
            'authorId' => 1,
            'categoryId' => 1,
            'status' => 'draft',
        ]);
        $this->assertSame(201, $post->code);

        return $post->body['id'];
    }

    private function assertPurgedArticlesList(): void
    {
        $this->assertContains('app://self/articles', $this->cacheEvents()['purge'] ?? []);
    }

    private function assertPurgedCategoriesList(): void
    {
        $this->assertContains('app://self/categories', $this->cacheEvents()['purge'] ?? []);
    }

    /**
     * Cache events recorded since the last flush, as event type => URIs.
     *
     * @return array<string, list<string>>
     */
    private function cacheEvents(): array
    {
        /** @var array{log?: list<array<string, mixed>>} $log */
        $log = json_decode((string) json_encode($this->logger->flush()), true, 512, JSON_THROW_ON_ERROR);
        $uris = [];
        $this->collect($log['log'] ?? [], $uris);

        return $uris;
    }

    /**
     * @param list<array<string, mixed>>  $entries
     * @param array<string, list<string>> $uris
     */
    private function collect(array $entries, array &$uris): void
    {
        foreach ($entries as $entry) {
            $uri = $entry['context']['uri'] ?? null;
            if (is_string($entry['type'] ?? null) && is_string($uri)) {
                $uris[$entry['type']][] = $uri;
            }

            if (! is_array($entry['log'] ?? null)) {
                continue;
            }

            $this->collect($entry['log'], $uris);
        }
    }
}
