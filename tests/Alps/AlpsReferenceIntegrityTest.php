<?php

declare(strict_types=1);

namespace BEAR\Kata\Alps;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use SplFileInfo;

use function array_flip;
use function array_slice;
use function array_unique;
use function array_values;
use function count;
use function dirname;
use function file_get_contents;
use function implode;
use function in_array;
use function is_array;
use function is_string;
use function json_decode;
use function ksort;
use function realpath;
use function sort;
use function str_replace;
use function str_starts_with;
use function strcasecmp;
use function strlen;
use function strrpos;
use function substr;
use function token_get_all;

use const JSON_THROW_ON_ERROR;
use const T_ATTRIBUTE;
use const T_COMMENT;
use const T_CONSTANT_ENCAPSED_STRING;
use const T_DOC_COMMENT;
use const T_NAME_FULLY_QUALIFIED;
use const T_NAME_QUALIFIED;
use const T_NAME_RELATIVE;
use const T_STRING;
use const T_WHITESPACE;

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

    /** Contains a space, so a marked expression never matches a profile id. */
    private const string UNSUPPORTED = 'unsupported: ';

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

    /** @return array<string, array{string, list<string>}> */
    public static function attributeSources(): array
    {
        return [
            'positional' => ["#[Alps('Article')]", ['Article']],
            'named' => ["#[Alps(id: 'Article')]", ['Article']],
            'literal concatenation' => ["#[Alps('Article' . 'Missing')]", ['ArticleMissing']],
            'constant named like an id' => ['#[Alps(Article)]', [self::UNSUPPORTED . 'Article']],
            'class constant' => ['#[Alps(self::ID)]', [self::UNSUPPORTED . 'self::ID']],
            'Alps inside a string' => ["#[Label(\"Alps('Unknown')\")]", []],
            'Alps inside a comment' => ["#[/* Alps('Unknown') */ Label('x')]", []],
            'grouped attributes' => ["#[Label('x'), Alps('Tag')]", ['Tag']],
        ];
    }

    /** @param list<string> $expected */
    #[DataProvider('attributeSources')]
    public function testOnlyLiteralAlpsIdsAreReadAsIds(string $attribute, array $expected): void
    {
        $this->assertSame($expected, $this->attributeIds("<?php\n" . $attribute . "\nclass C {}\n"));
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
            new RecursiveDirectoryIterator(__DIR__ . '/../../src'),
        );
        foreach ($iterator as $file) {
            if (! $file instanceof SplFileInfo || ! $file->isFile()) {
                continue;
            }

            if ($file->getExtension() !== 'php') {
                continue;
            }

            $path = str_replace('\\', '/', substr((string) realpath($file->getPathname()), strlen($root) + 1));
            $contents = (string) file_get_contents($file->getPathname());
            foreach ($this->attributeIds($contents) as $id) {
                $byId[$id][] = $path;
            }
        }

        ksort($byId);
        foreach ($byId as $id => $files) {
            $byId[$id] = $this->normalize($files);
        }

        return $byId;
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
     * Reads the argument of a real `Alps` attribute. Comments and string
     * literals that merely spell `Alps(...)` are not references.
     *
     * @return list<string>
     */
    private function attributeIds(string $contents): array
    {
        $tokens = token_get_all($contents);
        $count = count($tokens);
        $ids = [];
        for ($i = 0; $i < $count; $i++) {
            $token = $tokens[$i];
            if (! is_array($token) || $token[0] !== T_ATTRIBUTE) {
                continue;
            }

            $depth = 0;
            for ($i++; $i < $count; $i++) {
                $token = $tokens[$i];
                $text = is_array($token) ? $token[1] : $token;
                if ($text === '[') {
                    $depth++;
                    continue;
                }

                if ($text === ']') {
                    if ($depth === 0) {
                        break;
                    }

                    $depth--;
                    continue;
                }

                if (! is_array($token) || $depth !== 0) {
                    continue;
                }

                if (! in_array($token[0], [T_STRING, T_NAME_QUALIFIED, T_NAME_FULLY_QUALIFIED, T_NAME_RELATIVE], true)) {
                    continue;
                }

                $id = $this->alpsId($tokens, $i);
                if ($id === null) {
                    continue;
                }

                $ids[] = $id;
            }
        }

        return $ids;
    }

    /** @param array<int, array{0: int, 1: string, 2: int}|string> $tokens */
    private function alpsId(array $tokens, int $nameIndex): string|null
    {
        $token = $tokens[$nameIndex];
        $name = is_array($token) ? $token[1] : $token;
        $separator = strrpos($name, '\\');
        $shortName = $separator === false ? $name : substr($name, $separator + 1);
        if (strcasecmp($shortName, 'Alps') !== 0) {
            return null;
        }

        $index = $this->nextToken($tokens, $nameIndex + 1);
        if ($index === null || $tokens[$index] !== '(') {
            return null;
        }

        $arguments = [];
        $depth = 0;
        for (
            $index = $this->nextToken($tokens, $index + 1);
            $index !== null;
            $index = $this->nextToken($tokens, $index + 1)
        ) {
            $token = $tokens[$index];
            $text = is_array($token) ? $token[1] : $token;
            if ($text === '(' || $text === '[') {
                $depth++;
                $arguments[] = $token;
                continue;
            }

            if ($text === ')' || $text === ']') {
                if ($depth === 0) {
                    break;
                }

                $depth--;
                $arguments[] = $token;
                continue;
            }

            $arguments[] = $token;
        }

        if (
            count($arguments) >= 2
            && is_array($arguments[0])
            && $arguments[0][0] === T_STRING
            && $arguments[0][1] === 'id'
            && $arguments[1] === ':'
        ) {
            $arguments = array_slice($arguments, 2);
        }

        if ($arguments !== [] && $arguments[count($arguments) - 1] === ',') {
            $arguments = array_slice($arguments, 0, -1);
        }

        if ($arguments === []) {
            return null;
        }

        $id = '';
        $source = '';
        $literal = count($arguments) % 2 === 1;
        foreach ($arguments as $position => $argument) {
            $text = is_array($argument) ? $argument[1] : $argument;
            $source .= $text;
            if ($position % 2 === 0) {
                if (! is_array($argument) || $argument[0] !== T_CONSTANT_ENCAPSED_STRING) {
                    $literal = false;
                    continue;
                }

                $id .= substr($text, 1, -1);
                continue;
            }

            if ($argument === '.') {
                continue;
            }

            $literal = false;
        }

        return $literal ? $id : self::UNSUPPORTED . $source;
    }

    /** @param array<int, array{0: int, 1: string, 2: int}|string> $tokens */
    private function nextToken(array $tokens, int $start): int|null
    {
        $count = count($tokens);
        for ($index = $start; $index < $count; $index++) {
            $token = $tokens[$index];
            if (is_array($token) && in_array($token[0], [T_WHITESPACE, T_COMMENT, T_DOC_COMMENT], true)) {
                continue;
            }

            return $index;
        }

        return null;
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
