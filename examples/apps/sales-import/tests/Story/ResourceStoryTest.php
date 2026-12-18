<?php

declare(strict_types=1);

namespace MyVendor\SalesImport\Story;

use BEAR\Dev\Story\AbstractStoryTest;
use BEAR\Dev\Story\StoryResource;
use BEAR\Resource\ResourceInterface;
use Override;
use PHPUnit\Framework\Attributes\DataProviderExternal;

/** Follows every story on var/fake (the `test` context). */
class ResourceStoryTest extends AbstractStoryTest
{
    #[Override]
    public static function setUpBeforeClass(): void
    {
        (new TooManyRowsCsv())->write();
    }

    #[Override]
    public static function tearDownAfterClass(): void
    {
        (new TooManyRowsCsv())->remove();
    }

    #[Override]
    protected function newResource(): ResourceInterface
    {
        return StoryResource::create('MyVendor\SalesImport', 'test-hal-api-app');
    }

    /**
     * @param array<string, mixed>  $body
     * @param array<string, string> $files
     */
    #[DataProviderExternal(Stories::class, 'followable')]
    #[DataProviderExternal(Stories::class, 'apiOnly')]
    public function testStory(string $uri, int $code, string $path, array $body, array $files = [], mixed ...$meta): void
    {
        $this->assertStory($uri, $code, $path, $body, $files);
    }
}
