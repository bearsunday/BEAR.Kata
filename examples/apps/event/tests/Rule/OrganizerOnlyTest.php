<?php

declare(strict_types=1);

namespace MyVendor\Event\Rule;

use BEAR\ApiDoc\Annotation\Alps;
use BEAR\RepositoryModule\Annotation\NoHttpCache;
use MyVendor\Event\Attribute\OrganizerOnly;
use MyVendor\Event\Exception\UnauthenticatedException;
use PHPUnit\Framework\Attributes\DataProvider;
use ReflectionClass;
use ReflectionMethod;

use function array_column;
use function array_filter;
use function array_map;
use function basename;
use function class_exists;
use function dirname;
use function explode;
use function file_get_contents;
use function glob;
use function in_array;
use function json_decode;
use function sort;
use function str_starts_with;

use const JSON_THROW_ON_ERROR;

/** The transitions of `actor-organizer` in alps.json are exactly the methods with #[OrganizerOnly]. */
final class OrganizerOnlyTest extends RuleTestCase
{
    public function testEveryOrganizerTransitionIsGuarded(): void
    {
        /** @var array{alps: array{descriptor: list<array{id: string, type?: string, tag?: string}>}} $profile */
        $profile = json_decode((string) file_get_contents(dirname(__DIR__, 2) . '/alps.json'), true, 512, JSON_THROW_ON_ERROR);
        $organizers = array_filter(
            $profile['alps']['descriptor'],
            static fn (array $descriptor): bool => isset($descriptor['type'])
                && $descriptor['type'] !== 'semantic'
                && in_array('actor-organizer', explode(' ', $descriptor['tag'] ?? ''), true),
        );
        $expected = array_column($organizers, 'id');
        $guarded = array_map(static fn (ReflectionMethod $method): string => self::alps($method), self::guardedMethods());
        sort($expected);
        sort($guarded);

        $this->assertNotSame([], $expected);
        $this->assertSame($expected, $guarded);
    }

    public function testNoAnswerToAnOrganizerIsKeptByACache(): void
    {
        foreach (self::guardedMethods() as $method) {
            $this->assertCount(1, $method->getDeclaringClass()->getAttributes(NoHttpCache::class), $method->class);
        }
    }

    /** @return iterable<string, array{string, string}> */
    public static function guarded(): iterable
    {
        $paths = [
            'OrganizerEvents' => 'organizer-events',
            'OrganizerEvent' => 'organizer-event',
            'EventEdit' => 'event-edit',
            'EventDiscard' => 'event-discard',
            'EventPublish' => 'event-publish',
            'EventClose' => 'event-close',
            'EventCancel' => 'event-cancel',
            'Applicants' => 'applicants',
            'ApplicantsCsv' => 'applicants-csv',
        ];
        foreach (self::guardedMethods() as $method) {
            $class = $method->getDeclaringClass()->getShortName();

            yield "{$class}::{$method->name}" => [$method->name, $paths[$class]];
        }
    }

    /** The input breaks every rule: who sends it is looked at first. */
    #[DataProvider('guarded')]
    public function testVisitorIsRefusedBeforeTheInputIsLookedAt(string $method, string $path): void
    {
        $input = ['eventId' => self::UNKNOWN, 'title' => '', 'startsAt' => 'x', 'endsAt' => 'x', 'place' => '', 'capacity' => 0, 'description' => ''];
        $uri = 'app://self/' . $path;

        $this->expectException(UnauthenticatedException::class);
        $this->expectExceptionCode(401);

        match ($method) {
            'onGet' => $this->resource->get($uri, $input),
            'onPost' => $this->resource->post($uri, $input),
            'onPut' => $this->resource->put($uri, $input),
            default => $this->resource->delete($uri, $input),
        };
    }

    /** @return list<ReflectionMethod> */
    private static function guardedMethods(): array
    {
        $methods = [];
        foreach (glob(dirname(__DIR__, 2) . '/src/Resource/App/*.php') ?: [] as $file) {
            $class = 'MyVendor\\Event\\Resource\\App\\' . basename($file, '.php');
            self::assertTrue(class_exists($class));
            foreach ((new ReflectionClass($class))->getMethods(ReflectionMethod::IS_PUBLIC) as $method) {
                if (! str_starts_with($method->name, 'on') || $method->getAttributes(OrganizerOnly::class) === []) {
                    continue;
                }

                $methods[] = $method;
            }
        }

        return $methods;
    }

    private static function alps(ReflectionMethod $method): string
    {
        return (string) $method->getAttributes(Alps::class)[0]->getArguments()[0];
    }
}
