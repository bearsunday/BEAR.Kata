<?php

declare(strict_types=1);

namespace BEAR\Kata\Resource\Page\Admin;

use BEAR\Kata\AbstractAdminPageTestCase;
use BEAR\Kata\Service\Auth\AdminGuard;
use BEAR\Kata\Service\Auth\AdminUserInterface;
use BEAR\Kata\Service\SocialLogin\MemberGuard;
use BEAR\RepositoryModule\Annotation\Cacheable;
use BEAR\RepositoryModule\Annotation\CacheableResponse;
use BEAR\RepositoryModule\Annotation\DonutCache;
use BEAR\RepositoryModule\Annotation\HttpCache;
use BEAR\RepositoryModule\Annotation\NoHttpCache;
use BEAR\Resource\ResourceObject;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use ReflectionAttribute;
use ReflectionClass;
use ReflectionNamedType;
use SplFileInfo;

use function array_map;
use function assert;
use function class_exists;
use function dirname;
use function in_array;
use function sprintf;
use function str_replace;
use function strlen;
use function substr;

final class GuardedResourceCacheTest extends AbstractAdminPageTestCase
{
    private const string RESOURCE_NAMESPACE = 'BEAR\Kata\Resource';

    /** A resource that injects one of these answers for one logged-in user */
    private const array GUARD_TYPES = [AdminGuard::class, AdminUserInterface::class, MemberGuard::class];

    /** Declarations that let a cache hand one user's response to the next request */
    private const array SHARED_CACHE_ATTRIBUTES = [
        Cacheable::class,
        CacheableResponse::class,
        DonutCache::class,
        HttpCache::class,
    ];

    public function testGuardedResourceDeclaresNoHttpCache(): void
    {
        $guarded = $this->guardedResources();

        $this->assertNotEmpty($guarded);
        foreach ($guarded as $class) {
            $this->assertNotEmpty(
                $class->getAttributes(NoHttpCache::class),
                sprintf('%s is guarded, so it must declare #[NoHttpCache]', $class->getName()),
            );
        }
    }

    public function testGuardedResourceDeclaresNoSharedCache(): void
    {
        foreach ($this->guardedResources() as $class) {
            foreach ($this->declaredAttributes($class) as $attribute) {
                $this->assertNotContains(
                    $attribute,
                    self::SHARED_CACHE_ATTRIBUTES,
                    sprintf('%s is guarded, so it must not declare #[%s]', $class->getName(), $attribute),
                );
            }
        }
    }

    public function testGuardedResponseIsNotStorable(): void
    {
        $ro = $this->resource->get('page://self/admin/index');

        $this->assertSame('private, no-store, no-cache, must-revalidate', $ro->headers['Cache-Control']);
    }

    /** @return list<ReflectionClass<ResourceObject>> */
    private function guardedResources(): array
    {
        $resourceDir = dirname(__DIR__, 4) . '/src/Resource';
        $guarded = [];
        foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($resourceDir)) as $file) {
            assert($file instanceof SplFileInfo);
            if ($file->getExtension() !== 'php') {
                continue;
            }

            $relativeName = substr($file->getPathname(), strlen($resourceDir), -strlen('.php'));
            $className = self::RESOURCE_NAMESPACE . str_replace('/', '\\', $relativeName);
            assert(class_exists($className));
            $class = new ReflectionClass($className);
            if (! $this->isGuarded($class) || ! $class->isSubclassOf(ResourceObject::class)) {
                continue;
            }

            $guarded[] = $class;
        }

        return $guarded;
    }

    /** @param ReflectionClass<object> $class */
    private function isGuarded(ReflectionClass $class): bool
    {
        foreach ($class->getConstructor()?->getParameters() ?? [] as $parameter) {
            $type = $parameter->getType();
            if ($type instanceof ReflectionNamedType && in_array($type->getName(), self::GUARD_TYPES, true)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param ReflectionClass<ResourceObject> $class
     *
     * @return list<class-string>
     */
    private function declaredAttributes(ReflectionClass $class): array
    {
        $attributes = $class->getAttributes();
        foreach ($class->getMethods() as $method) {
            $attributes = [...$attributes, ...$method->getAttributes()];
        }

        return array_map(static fn (ReflectionAttribute $attribute): string => $attribute->getName(), $attributes);
    }
}
