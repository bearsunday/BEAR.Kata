<?php

declare(strict_types=1);

namespace MyVendor\Event\Rule;

use BEAR\ApiDoc\Annotation\Alps;
use BEAR\Resource\Code;
use BEAR\Resource\ResourceInterface;
use MyVendor\Event\Attribute\OrganizerOnly;
use MyVendor\Event\Exception\UnauthenticatedException;
use MyVendor\Event\Injector;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use ReflectionClass;

use function array_diff;
use function basename;
use function dirname;
use function file_get_contents;
use function glob;
use function json_decode;
use function sort;
use function str_contains;

use const JSON_THROW_ON_ERROR;

/** The transitions of organizers, by their tag in alps.json, are closed to a visitor; the others are not. */
final class OrganizerOnlyTest extends TestCase
{
    /** @return array<string, array{string, string}> */
    public static function calls(): array
    {
        return [
            'read' => ['get', 'app://self/organizer-events'],
            'read a file' => ['get', 'app://self/applicants-csv?eventId=e0000000-0000-4000-8000-000000000001'],
            'write' => ['put', 'app://self/event-cancel?eventId=e0000000-0000-4000-8000-000000000001'],
            // Told to sign in, not what is wrong with the input
            'write with a wrong input' => ['put', 'app://self/event-edit?eventId=e0000000-0000-4000-8000-000000000001&title='],
            'create with a wrong input' => ['post', 'app://self/organizer-events?title=&startsAt=&endsAt=&place=&capacity=0&description='],
        ];
    }

    public function testEveryOrganizerTransitionIsGuardedAndNoOther(): void
    {
        /** @var array{alps: array{descriptor: list<array{id: string, type?: string, tag?: string}>}} $alps */
        $alps = json_decode((string) file_get_contents(dirname(__DIR__, 2) . '/alps.json'), true, 512, JSON_THROW_ON_ERROR);
        $expected = [];
        foreach ($alps['alps']['descriptor'] as $descriptor) {
            if (! isset($descriptor['type']) || ! str_contains($descriptor['tag'] ?? '', 'actor-organizer')) {
                continue;
            }

            $expected[] = $descriptor['id'];
        }

        $guarded = $this->guarded();
        sort($expected);
        sort($guarded);
        $this->assertNotSame([], $expected);
        $this->assertSame([], array_diff($expected, $guarded), 'Open to anyone');
        $this->assertSame($expected, $guarded);
    }

    #[DataProvider('calls')]
    public function testVisitorIsToldToSignIn(string $method, string $uri): void
    {
        $this->expectException(UnauthenticatedException::class);
        $this->expectExceptionCode(Code::UNAUTHORIZED);

        Injector::getInstance('fake-hal-api-app')->getInstance(ResourceInterface::class)->{$method}($uri);
    }

    /** @return list<string> */
    private function guarded(): array
    {
        $guarded = [];
        foreach (glob(dirname(__DIR__, 2) . '/src/Resource/App/*.php') ?: [] as $file) {
            /** @var class-string $class */
            $class = 'MyVendor\Event\Resource\App\\' . basename($file, '.php');
            foreach ((new ReflectionClass($class))->getMethods() as $method) {
                foreach ($method->getAttributes(OrganizerOnly::class) === [] ? [] : $method->getAttributes(Alps::class) as $alps) {
                    $guarded[] = $alps->newInstance()->id;
                }
            }
        }

        return $guarded;
    }
}
