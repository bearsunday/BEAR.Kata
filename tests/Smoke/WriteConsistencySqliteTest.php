<?php

declare(strict_types=1);

namespace BEAR\Kata\Smoke;

use Aura\Sql\ExtendedPdoInterface;
use BEAR\Csrf\CsrfTokenInterface;
use BEAR\Csrf\Http\RequestTokenInterface;
use BEAR\Kata\Fake\FakeCsrfToken;
use BEAR\Kata\Fake\FakeRequestToken;
use BEAR\Kata\Fake\FakeUserModule;
use BEAR\Kata\Injector;
use BEAR\Kata\Provide\Error\ExceptionStatusMapper;
use BEAR\Kata\Service\Auth\AdminUser;
use BEAR\Kata\Service\Auth\Visitor;
use BEAR\Resource\ResourceInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use Ray\Di\AbstractModule;
use Throwable;

use function array_map;
use function getenv;
use function putenv;

final class WriteConsistencySqliteTest extends AbstractSqliteTestCase
{
    private const int UNKNOWN_ID = 99999;

    public function testFailedTagLinkKeepsArticleAndTagsOnPut(): void
    {
        $before = $this->pdo->fetchOne('SELECT * FROM articles WHERE id = 1');
        $tagsBefore = $this->tagIds(1);
        $this->assertNotSame([], $tagsBefore);

        $e = $this->failedWrite('put', 'app://self/article', [
            'id' => 1,
            'title' => 'Half written',
            'body' => 'Half written',
            'status' => 'draft',
            'tagIds' => [1, self::UNKNOWN_ID],
        ]);

        $this->assertSame(409, (new ExceptionStatusMapper())->status($e));
        $this->assertFalse($this->pdo->inTransaction());
        $this->assertSame($before, $this->pdo->fetchOne('SELECT * FROM articles WHERE id = 1'));
        $this->assertSame($tagsBefore, $this->tagIds(1));
    }

    public function testFailedTagLinkLeavesNoArticleOnPost(): void
    {
        $e = $this->failedWrite('post', 'app://self/article', self::article(['tagIds' => [1, self::UNKNOWN_ID]]));

        $this->assertSame(409, (new ExceptionStatusMapper())->status($e));
        $this->assertSame(0, (int) $this->pdo->fetchValue("SELECT COUNT(*) FROM articles WHERE slug = 'write-consistency'"));
    }

    public function testArticleAndTagsAreCommitted(): void
    {
        $resource = $this->resource('hal-api-app');
        $post = $resource->post('app://self/article', self::article(['tagIds' => [1, 2]]));
        $this->assertSame(201, $post->code);
        $this->assertFalse($this->pdo->inTransaction());
        $id = $post->body['id'];
        $this->assertSame([1, 2], $this->tagIds($id));

        $put = $resource->put('app://self/article', [
            'id' => $id,
            'title' => 'Updated',
            'body' => 'Updated',
            'status' => 'draft',
            'tagIds' => [3],
        ]);
        $this->assertSame(200, $put->code);
        $this->assertFalse($this->pdo->inTransaction());
        $this->assertSame([3], $this->tagIds($id));
    }

    /** @return array<string, array{0: 'post'|'put'|'delete', 1: string, 2: array<string, mixed>}> */
    public static function conflictProvider(): array
    {
        return [
            'article slug' => ['post', 'app://self/article', self::article(['slug' => 'taken'])],
            'article author' => ['post', 'app://self/article', self::article(['authorId' => self::UNKNOWN_ID])],
            'article category' => ['post', 'app://self/article', self::article(['categoryId' => self::UNKNOWN_ID])],
            'author email on post' => ['post', 'app://self/author', ['name' => 'Taken', 'email' => 'taken@example.com']],
            'author email on put' => ['put', 'app://self/author', ['id' => 2, 'name' => 'Taken', 'email' => 'taken@example.com']],
            'category slug' => ['post', 'app://self/category', ['slug' => 'taken', 'name' => 'Taken']],
            'category parent' => ['post', 'app://self/category', ['slug' => 'orphan', 'name' => 'Orphan', 'parentId' => self::UNKNOWN_ID]],
            'category in use' => ['delete', 'app://self/category', ['id' => 1]],
            'tag slug' => ['post', 'app://self/tag', ['slug' => 'taken', 'name' => 'Taken']],
            'media filename' => ['post', 'app://self/media', ['filename' => 'taken.png', 'mimeType' => 'image/png', 'url' => '/media/taken.png']],
        ];
    }

    /**
     * @param 'post'|'put'|'delete' $method
     * @param array<string, mixed>  $query
     */
    #[DataProvider('conflictProvider')]
    public function testConstraintViolationIsConflict(string $method, string $uri, array $query): void
    {
        $this->pdo->exec("UPDATE articles SET slug = 'taken', category_id = 1 WHERE id = 1");
        $this->pdo->exec("UPDATE authors SET email = 'taken@example.com' WHERE id = 1");
        $this->pdo->exec("UPDATE categories SET slug = 'taken' WHERE id = 1");
        $this->pdo->exec("UPDATE tags SET slug = 'taken' WHERE id = 1");
        $this->pdo->exec("UPDATE media SET filename = 'taken.png' WHERE id = 1");

        $e = $this->failedWrite($method, $uri, $query);

        $mapper = new ExceptionStatusMapper();
        $this->assertSame(409, $mapper->status($e), $e->getMessage());
        $message = $mapper->message($e, 409);
        $this->assertStringNotContainsString('SQLSTATE', $message);
        $this->assertStringNotContainsString('taken', $message);
    }

    public function testAdminFormKeepsInputOnDuplicateSlug(): void
    {
        $this->pdo->exec("UPDATE articles SET slug = 'taken' WHERE id = 1");
        $ro = $this->adminPages()->post('page://self/admin/article', [
            'slug' => 'taken',
            'title' => 'TypedTitle',
            'body' => 'TypedBody',
            'categoryId' => 1,
            'status' => 'draft',
        ]);

        $this->assertSame(409, $ro->code);
        $html = $ro->toString();
        $this->assertStringContainsString('class="ErrorList"', $html);
        $this->assertStringContainsString('TypedTitle', $html);
        $this->assertStringNotContainsString('SQLSTATE', $html);
    }

    /** @return array<string, array{string, array<string, mixed>, string}> */
    public static function adminConflictProvider(): array
    {
        return [
            'category slug' => ['category', ['slug' => 'taken', 'name' => 'TypedName'], 'TypedName'],
            'category in use' => ['category-delete', ['id' => 1], 'class="DeleteForm"'],
            'tag slug' => ['tag', ['slug' => 'taken', 'name' => 'TypedName'], 'TypedName'],
            'author email' => ['author', ['name' => 'TypedName', 'email' => 'taken@example.com'], 'TypedName'],
            'media filename' => ['media', ['filename' => 'taken.png', 'mimeType' => 'image/png', 'url' => 'typed.png'], 'typed.png'],
        ];
    }

    /** @param array<string, mixed> $query */
    #[DataProvider('adminConflictProvider')]
    public function testAdminPageShowsTheFormAgainOnConflict(string $path, array $query, string $kept): void
    {
        $this->pdo->exec("UPDATE authors SET email = 'taken@example.com' WHERE id = 2");
        $this->pdo->exec('UPDATE articles SET category_id = 1 WHERE id = 1');
        $this->pdo->exec("UPDATE categories SET slug = 'taken' WHERE id = 1");
        $this->pdo->exec("UPDATE tags SET slug = 'taken' WHERE id = 1");
        $this->pdo->exec("UPDATE media SET filename = 'taken.png' WHERE id = 1");

        $ro = $this->adminPages()->post('page://self/admin/' . $path, $query);

        $this->assertSame(409, $ro->code);
        $html = $ro->toString();
        $this->assertStringContainsString('class="ErrorList"', $html);
        $this->assertStringContainsString($kept, $html);
        $this->assertStringNotContainsString('SQLSTATE', $html);
    }

    /** The other tests bring their own connection; this one is the application's. */
    public function testApplicationConnectionChecksForeignKeys(): void
    {
        $dsn = getenv('DB_DSN');
        putenv('DB_DSN=sqlite::memory:');
        try {
            $pdo = Injector::getOverrideInstance('hal-api-app', new FakeUserModule(new Visitor()))->getInstance(ExtendedPdoInterface::class);
            $this->assertSame(1, (int) $pdo->fetchValue('PRAGMA foreign_keys'));
        } finally {
            putenv($dsn === false ? 'DB_DSN' : 'DB_DSN=' . $dsn);
        }
    }

    private function adminPages(): ResourceInterface
    {
        $admin = new AdminUser(id: 'admin-1', email: 'admin@example.com', name: 'Admin', authorId: 1);
        $csrf = new class extends AbstractModule {
            protected function configure(): void
            {
                $this->bind(CsrfTokenInterface::class)->to(FakeCsrfToken::class);
                $this->bind(RequestTokenInterface::class)->to(FakeRequestToken::class);
            }
        };

        return $this->resource('html-hal-app', new FakeUserModule($admin, $csrf));
    }

    /**
     * @param array<string, mixed> $overrides
     *
     * @return array<string, mixed>
     */
    private static function article(array $overrides): array
    {
        return $overrides + [
            'slug' => 'write-consistency',
            'title' => 'Write consistency',
            'body' => 'body',
            'authorId' => 1,
            'categoryId' => 1,
        ];
    }

    /**
     * @param 'post'|'put'|'delete' $method
     * @param array<string, mixed>  $query
     */
    private function failedWrite(string $method, string $uri, array $query): Throwable
    {
        $resource = $this->resource('hal-api-app');
        try {
            $ro = $resource->{$method}($uri, $query);
        } catch (Throwable $e) {
            return $e;
        }

        self::fail('The write succeeded with ' . $ro->code);
    }

    /** @return list<int> */
    private function tagIds(int $articleId): array
    {
        return array_map(
            'intval',
            $this->pdo->fetchCol('SELECT tag_id FROM article_tags WHERE article_id = :id ORDER BY tag_id', ['id' => $articleId]),
        );
    }
}
