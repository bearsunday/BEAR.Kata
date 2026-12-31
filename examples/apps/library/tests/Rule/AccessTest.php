<?php

declare(strict_types=1);

namespace MyVendor\Library\Rule;

use BEAR\RepositoryModule\Annotation\NoHttpCache;
use BEAR\Resource\ResourceObject;
use MyVendor\Library\Attribute\RequiredPermission;
use MyVendor\Library\Exception\UnauthenticatedException;
use MyVendor\Library\Service\Permission\Permission;
use PHPUnit\Framework\Attributes\DataProvider;
use ReflectionClass;

use function assert;
use function basename;
use function class_exists;
use function dirname;
use function glob;
use function is_subclass_of;
use function json_encode;
use function sprintf;
use function str_starts_with;

use const JSON_THROW_ON_ERROR;
use const JSON_UNESCAPED_UNICODE;

/** 住民と係で使える画面が違い、誰が借りているか・待っているかは係にだけ見える */
final class AccessTest extends RuleTestCase
{
    /** @return array<string, array{string, string, array<string, int|string>}> */
    public static function staffOnly(): array
    {
        return [
            'counter' => ['get', '/counter', []],
            'counter book' => ['get', '/counter-book', ['bookId' => 3]],
            'loan' => ['get', '/loan', ['loanId' => 'a0000000-0000-4000-8000-000000000001']],
            'overdue loans' => ['get', '/overdue-loans', []],
            'lend' => ['put', '/book-lend', ['bookId' => 1, 'memberId' => 1001]],
            'return' => ['put', '/loan-return', ['loanId' => 'a0000000-0000-4000-8000-000000000008']],
        ];
    }

    /** @param array<string, int|string> $query */
    #[DataProvider('staffOnly')]
    public function testResidentsAreRefused(string $method, string $path, array $query): void
    {
        $ro = $this->as(self::HANAKO)->{$method}('app://self' . $path, $query);
        assert($ro instanceof ResourceObject);

        $this->assertRefused('この画面は係だけが使えます', $ro, 403);
        $this->assertSame(0, (int) $this->pdo()->fetchValue('SELECT COUNT(*) FROM loans WHERE lent_on = ? OR returned_on = ?', [self::TODAY, self::TODAY]));
    }

    /** @param array<string, int|string> $query */
    #[DataProvider('staffOnly')]
    public function testVisitorsNeedToSignIn(string $method, string $path, array $query): void
    {
        $this->expectException(UnauthenticatedException::class);

        $this->as(null)->{$method}('app://self' . $path, $query);
    }

    public function testResidentsNeverSeeWhoHasTheBookOrWaits(): void
    {
        foreach ([2, 3, 4, 5, 10] as $bookId) {
            $json = json_encode($this->body(self::MAYU, '/book', ['bookId' => $bookId]), JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
            $this->assertDoesNotMatchRegularExpression('/memberId|memberName|佐藤|山田|伊藤|高橋|100[1-6]/', $json);
        }
    }

    public function testEveryAppMethodSaysWhoMayCallItAndNoAnswerIsCached(): void
    {
        $checked = 0;
        foreach (glob(dirname(__DIR__, 2) . '/src/Resource/App/*.php') ?: [] as $file) {
            $name = 'MyVendor\\Library\\Resource\\App\\' . basename($file, '.php');
            assert(class_exists($name) && is_subclass_of($name, ResourceObject::class));
            $class = new ReflectionClass($name);
            $this->assertNotSame([], $class->getAttributes(NoHttpCache::class), $name . ' lacks #[NoHttpCache]');
            foreach ($class->getMethods() as $method) {
                if (! str_starts_with($method->getName(), 'on') || $method->getDeclaringClass()->getName() !== $name) {
                    continue;
                }

                $rules = $method->getAttributes(RequiredPermission::class);
                $this->assertCount(1, $rules, sprintf('%s::%s', $name, $method->getName()));
                $isPublic = $rules[0]->newInstance()->permission === Permission::Anyone;
                $this->assertSame($class->getShortName() === 'Tokens' && $method->getName() === 'onPost', $isPublic, sprintf('%s::%s', $name, $method->getName()));
                $checked++;
            }
        }

        $this->assertSame(13, $checked);
    }
}
