<?php

declare(strict_types=1);

namespace MyVendor\Event\Rule;

use MyVendor\Event\Exception\TokenKeyException;
use MyVendor\Event\Provider\TokenKeyProvider;
use Override;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

use function getenv;
use function putenv;
use function str_repeat;

/** Without a key of its own the app makes no links: anyone could forge them. */
final class TokenKeyTest extends TestCase
{
    private string|false $key;

    #[Override]
    protected function setUp(): void
    {
        $this->key = getenv('EVENT_TOKEN_KEY');
    }

    #[Override]
    protected function tearDown(): void
    {
        putenv($this->key === false ? 'EVENT_TOKEN_KEY' : 'EVENT_TOKEN_KEY=' . $this->key);
    }

    /** @return array<string, array{string}> */
    public static function weakKeys(): array
    {
        return ['not set' => ['EVENT_TOKEN_KEY'], 'empty' => ['EVENT_TOKEN_KEY='], '31 bytes' => ['EVENT_TOKEN_KEY=' . str_repeat('k', 31)]];
    }

    #[DataProvider('weakKeys')]
    public function testWeakKeyIsRefused(string $setting): void
    {
        putenv($setting);
        $this->expectException(TokenKeyException::class);

        (new TokenKeyProvider())->get();
    }

    public function testKeyOf32BytesIsUsed(): void
    {
        $key = str_repeat('k', 32);
        putenv('EVENT_TOKEN_KEY=' . $key);

        $this->assertSame($key, (new TokenKeyProvider())->get());
    }
}
