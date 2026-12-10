<?php

declare(strict_types=1);

namespace BEAR\Kata\Alps;

use BEAR\ApiDoc\Annotation\Alps;
use PHPUnit\Framework\TestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use ReflectionAttribute;
use ReflectionClass;
use SplFileInfo;

use function array_flip;
use function array_map;
use function array_unique;
use function array_values;
use function class_exists;
use function count;
use function dirname;
use function enum_exists;
use function file_get_contents;
use function implode;
use function in_array;
use function interface_exists;
use function is_array;
use function is_string;
use function json_decode;
use function ksort;
use function realpath;
use function sort;
use function str_replace;
use function str_starts_with;
use function strlen;
use function substr;
use function trait_exists;

use const JSON_THROW_ON_ERROR;

/**
 * `var/alps/profile.json` is the SSOT (see `kata/alps-profile-ssot.md`), and
 * `#[Alps('id')]` is a resource claiming to implement one of its
 * descriptors. `asd --validate` (`npm run alps:validate`) checks the profile
 * in isolation — it does not check that code references actually resolve
 * into it. This test closes that gap from the code side.
 *
 * The `Cache\*` namespace (`src/Resource/App/Cache/`) is a showcase for
 * cache attributes. Some of its ids, such as the class-level `Author` and
 * `Tag`, resolve in `profile.json` and are checked like any other reference.
 * The rest name showcase-only states and transitions that the profile, which
 * "Covers articles, categories, tags, authors and media", deliberately leaves
 * out. {@see self::CACHE_SHOWCASE_GAP} enumerates exactly those ids, and an
 * entry explains a reference only when every file declaring that id sits under
 * {@see self::CACHE_SHOWCASE_DIR}; the same id used by a mainline resource is
 * still reported.
 */
final class AlpsReferenceIntegrityTest extends TestCase
{
    private const string CACHE_SHOWCASE_DIR = 'src/Resource/App/Cache/';

    /**
     * The `#[Alps]` ids declared under `src/Resource/App/Cache/` that are kept
     * out of the profile on purpose. Ids there that resolve in the profile
     * (`Author`, `Tag`) are not listed. The entries belong to the five
     * cache-pattern showcases:
     * `CacheArticlePreview`/`goCacheArticlePreview` (donut-cache),
     * `ArticleTags`/`goCacheArticleTags`/`doUpdateCacheArticleTags`
     * (body-derived dependency via `fromAssoc`),
     * `goCacheAuthor`/`doUpdateCacheAuthor` and `goCacheTag`/`doUpdateCacheTag`
     * (cacheable-leaf), `AuthorProfile`/`goAuthorProfile`
     * (cache-embed-dependency). None of them name an ALPS transition the
     * main CMS application state graph relies on.
     */
    private const array CACHE_SHOWCASE_GAP = [
        'ArticleTags',
        'AuthorProfile',
        'CacheArticlePreview',
        'doUpdateCacheArticleTags',
        'doUpdateCacheAuthor',
        'doUpdateCacheTag',
        'goAuthorProfile',
        'goCacheArticlePreview',
        'goCacheArticleTags',
        'goCacheAuthor',
        'goCacheTag',
    ];

    public function testEveryAlpsReferenceExistsInTheProfile(): void
    {
        $profileIds = array_flip($this->profileIds());
        $unexplained = [];
        foreach ($this->referencedIdsByFile() as $id => $files) {
            if (isset($profileIds[$id])) {
                continue;
            }

            if (in_array($id, self::CACHE_SHOWCASE_GAP, true) && $this->allInCacheShowcase($files)) {
                continue;
            }

            $unexplained[$id] = $files;
        }

        $this->assertSame(
            [],
            $unexplained,
            'Every #[Alps] id must exist in var/alps/profile.json. An allowlisted id is explained only when '
            . 'it is declared solely under ' . self::CACHE_SHOWCASE_DIR . '.',
        );
    }

    /**
     * The inverse of the assertion above: an id that leaves the cache
     * showcase — by being added to the profile, by the resource being deleted,
     * or by appearing under a mainline resource — must leave this list too, or
     * the allowlist would silently mask a future unrelated drift.
     */
    public function testCacheShowcaseGapHasNoStaleEntry(): void
    {
        $profileIds = array_flip($this->profileIds());
        $referenced = $this->referencedIdsByFile();

        foreach (self::CACHE_SHOWCASE_GAP as $id) {
            $this->assertArrayHasKey($id, $referenced, $id . ' is no longer referenced; drop it from CACHE_SHOWCASE_GAP.');
            $this->assertArrayNotHasKey($id, $profileIds, $id . ' now resolves in the profile; drop it from CACHE_SHOWCASE_GAP.');
            $this->assertTrue(
                $this->allInCacheShowcase($referenced[$id]),
                $id . ' is also declared outside ' . self::CACHE_SHOWCASE_DIR . ': ' . implode(', ', $referenced[$id]),
            );
        }
    }

    /** A profile or src/ tree that stopped parsing would make the assertions above vacuous. */
    public function testProfileAndReferencesArePopulated(): void
    {
        $this->assertGreaterThan(40, count($this->profileIds()));
        $this->assertGreaterThan(40, count($this->referencedIdsByFile()));
    }

    /** @return list<string> */
    private function profileIds(): array
    {
        $profile = json_decode(
            (string) file_get_contents(__DIR__ . '/../../var/alps/profile.json'),
            true,
            512,
            JSON_THROW_ON_ERROR,
        );

        $ids = [];
        if (is_array($profile)) {
            /** @var mixed $descriptors */
            $descriptors = $profile['alps']['descriptor'] ?? [];
            if (is_array($descriptors)) {
                foreach ($descriptors as $descriptor) {
                    if (! is_array($descriptor)) {
                        continue;
                    }

                    /** @var mixed $id */
                    $id = $descriptor['id'] ?? null;
                    if (! is_string($id)) {
                        continue;
                    }

                    $ids[] = $id;
                }
            }
        }

        return $this->normalize($ids);
    }

    /** @return array<string, list<string>> id => declaring files, relative to the repository root */
    private function referencedIdsByFile(): array
    {
        $root = (string) realpath(dirname(__DIR__, 2));
        $byId = [];
        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($root . '/src'),
        );
        foreach ($iterator as $file) {
            if (! $file instanceof SplFileInfo || ! $file->isFile()) {
                continue;
            }

            if ($file->getExtension() !== 'php') {
                continue;
            }

            $path = str_replace('\\', '/', substr((string) realpath($file->getPathname()), strlen($root) + 1));
            foreach ($this->alpsIds($this->reflect($path)) as $id) {
                $byId[$id][] = $path;
            }
        }

        ksort($byId);
        foreach ($byId as $id => $files) {
            $byId[$id] = $this->normalize($files);
        }

        return $byId;
    }

    /**
     * A file under src/ that does not autoload would hide its references, so
     * it fails here.
     *
     * @return ReflectionClass<object>
     */
    private function reflect(string $path): ReflectionClass
    {
        $class = 'BEAR\\Kata\\' . str_replace('/', '\\', substr($path, strlen('src/'), -strlen('.php')));
        $this->assertTrue(
            class_exists($class) || interface_exists($class) || trait_exists($class) || enum_exists($class),
            $path . ' does not autoload as ' . $class,
        );

        return new ReflectionClass($class);
    }

    /**
     * Reflection resolves constants and constant expressions in the attribute
     * argument. Inherited methods are skipped; their declaring file reports them.
     *
     * @param ReflectionClass<object> $class
     *
     * @return list<string>
     */
    private function alpsIds(ReflectionClass $class): array
    {
        $attributes = $class->getAttributes(Alps::class);
        foreach ($class->getMethods() as $method) {
            if ($method->getDeclaringClass()->getName() !== $class->getName() || $method->getFileName() !== $class->getFileName()) {
                continue;
            }

            $attributes = [...$attributes, ...$method->getAttributes(Alps::class)];
        }

        return array_map(static fn (ReflectionAttribute $attribute): string => $attribute->newInstance()->id, $attributes);
    }

    /** @param list<string> $files */
    private function allInCacheShowcase(array $files): bool
    {
        foreach ($files as $file) {
            if (! str_starts_with($file, self::CACHE_SHOWCASE_DIR)) {
                return false;
            }
        }

        return $files !== [];
    }

    /**
     * @param list<string> $values
     *
     * @return list<string>
     */
    private function normalize(array $values): array
    {
        $unique = array_values(array_unique($values));
        sort($unique);

        return $unique;
    }
}
