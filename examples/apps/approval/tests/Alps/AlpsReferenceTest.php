<?php

declare(strict_types=1);

namespace MyVendor\Approval\Alps;

use BEAR\ApiDoc\Annotation\Alps;
use BEAR\Resource\Annotation\Link;
use PHPUnit\Framework\TestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use ReflectionAttribute;
use ReflectionClass;
use ReflectionMethod;
use SplFileInfo;

use function array_count_values;
use function array_diff;
use function array_filter;
use function array_map;
use function array_merge;
use function array_unique;
use function array_values;
use function assert;
use function basename;
use function class_exists;
use function count;
use function dirname;
use function file_get_contents;
use function glob;
use function implode;
use function in_array;
use function interface_exists;
use function json_decode;
use function ltrim;
use function method_exists;
use function preg_match_all;
use function preg_replace;
use function preg_split;
use function sort;
use function sprintf;
use function str_replace;
use function strlen;
use function strtolower;
use function substr;

use const GLOB_BRACE;
use const JSON_THROW_ON_ERROR;
use const PREG_SPLIT_NO_EMPTY;

/**
 * The app names its resources, links and page elements with the ids of alps.json (alps-reference-integrity).
 *
 * A class of src/Resource/App that answers GET is a state: it carries the state id with a class-level #[Alps], and its
 * methods carry the ids of the transitions. The class name follows the URL, not the profile.
 * Attributes are read by reflection, so a commented-out attribute or a string does not count.
 */
final class AlpsReferenceTest extends TestCase
{
    private const string NAMESPACE = 'MyVendor\\Approval\\';

    /** The trial sign-in page, shown only when APPROVAL_DEV_SIGN_IN=1; the stories sign in through the company's OAuth */
    private const array OUT_OF_PROFILE = ['doSignInAs' => 'Page/DevSignIn.php'];

    /** @var list<array{id: string, type?: string, rt?: string}> */
    private array $descriptors = [];

    protected function setUp(): void
    {
        /** @var array{alps: array{descriptor: list<array{id: string, type?: string, rt?: string}>}} $alps */
        $alps = json_decode((string) file_get_contents(dirname(__DIR__, 2) . '/alps.json'), true, 512, JSON_THROW_ON_ERROR);
        $this->descriptors = $alps['alps']['descriptor'];
    }

    public function testProfileAndReferencesArePopulated(): void
    {
        $this->assertGreaterThan(20, count($this->ids()));
        $this->assertCount(16, $this->transitions());
        $this->assertCount(7, $this->states());
        $this->assertCount(23, $this->alpsIdsUnderSrc(), '16 transitions on methods and 7 states on classes');
    }

    public function testEveryAlpsIdUnderSrcIsAnIdOfTheProfile(): void
    {
        $this->assertSame([], $this->unknown($this->alpsIdsUnderSrc()), '#[Alps] ids not in alps.json');
    }

    public function testEveryTransitionIsOnExactlyOneAppMethod(): void
    {
        $counts = array_count_values($this->alpsIdsOfAppMethods());
        $wrong = [];
        foreach ($this->transitions() as $transition) {
            $count = $counts[$transition] ?? 0;
            if ($count === 1) {
                continue;
            }

            $wrong[] = sprintf('%s on %d methods', $transition, $count);
        }

        $this->assertSame([], $wrong);
    }

    public function testEveryAppResourceThatAnswersGetCarriesOneStateAndEveryStateIsOnOneClass(): void
    {
        $states = [];
        $wrong = [];
        foreach ($this->appClasses() as $class) {
            if (! method_exists($class->getName(), 'onGet')) {
                continue;
            }

            $ids = array_map(static fn (ReflectionAttribute $a): string => $a->newInstance()->id, $class->getAttributes(Alps::class));
            if (count($ids) !== 1 || ! in_array($ids[0], $this->states(), true)) {
                $wrong[] = sprintf('%s carries [%s]', $class->getShortName(), implode(', ', $ids));
                continue;
            }

            $states[] = $ids[0];
        }

        sort($states);
        $this->assertSame([], $wrong, 'An App resource with onGet carries exactly one #[Alps] of a state');
        $this->assertSame($this->states(), $states, 'Every state of alps.json is on exactly one App resource');
    }

    public function testEveryLinkRelOfTheAppIsATransitionOfTheProfile(): void
    {
        $rels = [];
        foreach ($this->appClasses() as $class) {
            foreach ($class->getMethods() as $method) {
                foreach ($method->getAttributes(Link::class) as $attribute) {
                    $rels[] = $attribute->newInstance()->rel;
                }
            }
        }

        $this->assertNotSame([], $rels);
        $this->assertSame([], array_values(array_diff(array_unique($rels), $this->transitions())), 'Link rels that are not transitions in alps.json');
    }

    public function testEveryTransitionIsOnTheMethodOfItsTypeAndGetsTheStateOfItsClass(): void
    {
        $places = $this->transitionPlaces();
        $methods = ['safe' => ['onGet'], 'unsafe' => ['onPost'], 'idempotent' => ['onPut', 'onDelete']];
        $wrong = [];
        foreach ($this->descriptors as $descriptor) {
            if (! isset($descriptor['type'], $descriptor['rt'], $places[$descriptor['id']])) {
                continue;
            }

            [$class, $method] = $places[$descriptor['id']];
            if (! in_array($method, $methods[$descriptor['type']], true)) {
                $wrong[] = sprintf('%s (%s) is on %s::%s', $descriptor['id'], $descriptor['type'], $class->getShortName(), $method);
            }

            $state = ltrim($descriptor['rt'], '#');
            if ($method !== 'onGet' || in_array($state, $this->alpsIdsOf($class), true)) {
                continue;
            }

            $wrong[] = sprintf('%s goes to %s but is on %s', $descriptor['id'], $state, $class->getShortName());
        }

        $this->assertNotSame([], $places);
        $this->assertSame([], $wrong);
    }

    public function testEveryLinkGoesToTheMethodOfItsTransition(): void
    {
        $places = $this->transitionPlaces();
        $wrong = [];
        foreach ($this->appClasses() as $class) {
            foreach ($class->getMethods() as $method) {
                foreach ($method->getAttributes(Link::class) as $attribute) {
                    $link = $attribute->newInstance();
                    if (! isset($places[$link->rel])) {
                        continue;
                    }

                    [$target, $targetMethod] = $places[$link->rel];
                    $path = strtolower((string) preg_replace('/(?<!^)[A-Z]/', '-$0', $target->getShortName()));
                    $expected = sprintf('%s app://self/%s', strtolower(substr($targetMethod, 2)), $path);
                    $actual = sprintf('%s %s', strtolower($link->method), (string) preg_replace('/\{.*$/', '', $link->href));
                    if ($actual === $expected) {
                        continue;
                    }

                    $wrong[] = sprintf('%s of %s: %s, not %s', $link->rel, $class->getShortName(), $actual, $expected);
                }
            }
        }

        $this->assertNotSame([], $places);
        $this->assertSame([], $wrong);
    }

    public function testEveryClassOfThePagesIsADescriptorOfTheProfile(): void
    {
        $classes = $this->templateClasses();
        $unexplained = [];
        foreach ($classes as $class => $templates) {
            if (in_array($class, $this->ids(), true)) {
                continue;
            }

            if (isset(self::OUT_OF_PROFILE[$class]) && $templates === [self::OUT_OF_PROFILE[$class]]) {
                continue;
            }

            $unexplained[$class] = $templates;
        }

        $this->assertNotSame([], $classes);
        $this->assertSame([], $unexplained, 'Template classes not in alps.json');
    }

    public function testEveryClassOutOfTheProfileIsStillUsedOnlyOnItsTemplate(): void
    {
        $classes = $this->templateClasses();
        foreach (self::OUT_OF_PROFILE as $class => $template) {
            $this->assertNotContains($class, $this->ids(), sprintf('%s is in alps.json; remove it from OUT_OF_PROFILE', $class));
            $this->assertSame([$template], $classes[$class] ?? [], sprintf('%s is used only on %s', $class, $template));
        }
    }

    /**
     * Each class of templates/, with the templates that use it
     *
     * @return array<string, list<string>> paths relative to templates/
     */
    private function templateClasses(): array
    {
        $dir = dirname(__DIR__, 2) . '/templates/';
        $classes = [];
        foreach (glob($dir . '{,*/}*.php', GLOB_BRACE) ?: [] as $file) {
            preg_match_all('/\sclass\s*=\s*(["\'])(.*?)\1/s', (string) file_get_contents($file), $matches);
            foreach ($matches[2] as $value) {
                foreach (preg_split('/\s+/', $value, -1, PREG_SPLIT_NO_EMPTY) ?: [] as $class) {
                    $classes[$class][] = substr($file, strlen($dir));
                }
            }
        }

        return array_map(static fn (array $templates): array => array_values(array_unique($templates)), $classes);
    }

    /** @return list<string> */
    private function ids(): array
    {
        return array_map(static fn (array $d): string => $d['id'], $this->descriptors);
    }

    /** @return list<string> The ids of the descriptors with a type */
    private function transitions(): array
    {
        return array_values(array_map(
            static fn (array $d): string => $d['id'],
            array_filter($this->descriptors, static fn (array $d): bool => isset($d['type'])),
        ));
    }

    /** @return list<string> The states the transitions go to, sorted */
    private function states(): array
    {
        $states = [];
        foreach ($this->descriptors as $descriptor) {
            if (! isset($descriptor['rt'])) {
                continue;
            }

            $states[] = ltrim($descriptor['rt'], '#');
        }

        $states = array_values(array_unique($states));
        sort($states);

        return $states;
    }

    /** @return list<string> */
    private function alpsIdsUnderSrc(): array
    {
        $ids = [];
        foreach ($this->srcClasses() as $class) {
            $ids = array_merge($ids, $this->alpsIds($class));
        }

        return $ids;
    }

    /** @return list<string> */
    private function alpsIdsOfAppMethods(): array
    {
        $ids = [];
        foreach ($this->appClasses() as $class) {
            foreach ($class->getMethods() as $method) {
                if ($method->getDeclaringClass()->getName() !== $class->getName()) {
                    continue;
                }

                $ids = array_merge($ids, array_map(static fn (ReflectionAttribute $a): string => $a->newInstance()->id, $method->getAttributes(Alps::class)));
            }
        }

        return $ids;
    }

    /**
     * The ids of #[Alps] on the class and on the methods it declares
     *
     * @param ReflectionClass<object> $class
     *
     * @return list<string>
     */
    private function alpsIds(ReflectionClass $class): array
    {
        $attributes = $class->getAttributes(Alps::class);
        foreach ($class->getMethods() as $method) {
            if ($method->getDeclaringClass()->getName() !== $class->getName()) {
                continue;
            }

            $attributes = [...$attributes, ...$method->getAttributes(Alps::class)];
        }

        return array_map(static fn (ReflectionAttribute $attribute): string => $attribute->newInstance()->id, $attributes);
    }

    /** @return array<string, array{ReflectionClass<object>, string}> The App class and method that carry each id */
    private function transitionPlaces(): array
    {
        $places = [];
        foreach ($this->appClasses() as $class) {
            foreach ($class->getMethods() as $method) {
                foreach ($this->alpsIdsOf($method) as $id) {
                    $places[$id] = [$class, $method->getName()];
                }
            }
        }

        return $places;
    }

    /**
     * @param ReflectionClass<object>|ReflectionMethod $reflection
     *
     * @return list<string>
     */
    private function alpsIdsOf(ReflectionClass|ReflectionMethod $reflection): array
    {
        return array_map(static fn (ReflectionAttribute $a): string => $a->newInstance()->id, $reflection->getAttributes(Alps::class));
    }

    /** @return list<ReflectionClass<object>> */
    private function appClasses(): array
    {
        return array_values(array_filter(
            $this->srcClasses(),
            static fn (ReflectionClass $class): bool => $class->getNamespaceName() === self::NAMESPACE . 'Resource\\App',
        ));
    }

    /**
     * Every class and interface of src/, by PSR-4; a file that does not load fails the test
     *
     * @return list<ReflectionClass<object>>
     */
    private function srcClasses(): array
    {
        $src = dirname(__DIR__, 2) . '/src/';
        $classes = [];
        foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($src)) as $file) {
            assert($file instanceof SplFileInfo);
            if ($file->getExtension() !== 'php') {
                continue;
            }

            $name = self::NAMESPACE . str_replace(['/', '.php'], ['\\', ''], substr($file->getPathname(), strlen($src)));
            if (! class_exists($name) && ! interface_exists($name)) {
                $this->fail(sprintf('%s does not load as %s', basename($file->getPathname()), $name));
            }

            $classes[] = new ReflectionClass($name);
        }

        return $classes;
    }

    /**
     * @param list<string> $names
     *
     * @return list<string>
     */
    private function unknown(array $names): array
    {
        $unknown = array_values(array_unique(array_diff(array_filter($names), $this->ids())));
        sort($unknown);

        return $unknown;
    }
}
