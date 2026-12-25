<?php

declare(strict_types=1);

namespace BEAR\Kata\Resource\Page\Admin;

use BEAR\Kata\Entity\Category as CategoryEntity;
use BEAR\Kata\Fake\FakeUserModule;
use BEAR\Kata\Injector;
use BEAR\Kata\Provide\Error\ExceptionStatusMapper;
use BEAR\Kata\Query\CategoryQueryInterface;
use BEAR\Kata\Service\Auth\AdminGuard;
use BEAR\Kata\Service\Auth\AdminUser;
use BEAR\Resource\ResourceInterface;
use Override;
use PHPUnit\Framework\TestCase;

/** Someone else deletes the category after the Page has read it and before the App writes. */
final class DeletedMeanwhileTest extends TestCase
{
    /** @var array{ResourceInterface, AdminGuard, CategoryQueryInterface, ExceptionStatusMapper} */
    private array $dependencies;

    protected function setUp(): void
    {
        $admin = new AdminUser(id: 'admin-1', email: 'admin@example.com', name: 'Admin', authorId: 1);
        $injector = Injector::getOverrideInstance('html-test-hal-api-app', new FakeUserModule($admin));
        $stale = new class implements CategoryQueryInterface {
            #[Override]
            public function item(int $id): CategoryEntity
            {
                return new CategoryEntity($id, 'gone', 'Gone', null, null);
            }

            #[Override]
            public function bySlug(string $slug): null
            {
                return null;
            }

            /** @return list<CategoryEntity> */
            #[Override]
            public function list(): array
            {
                return [];
            }
        };
        $this->dependencies = [
            $injector->getInstance(ResourceInterface::class),
            $injector->getInstance(AdminGuard::class),
            $stale,
            new ExceptionStatusMapper(),
        ];
    }

    public function testUpdateReturns404(): void
    {
        $this->assertSame(404, (new Category(...$this->dependencies))->onPost(id: 99999, name: 'Renamed')->code);
    }

    public function testDeleteReturns404(): void
    {
        $this->assertSame(404, (new CategoryDelete(...$this->dependencies))->onPost(id: 99999)->code);
    }
}
