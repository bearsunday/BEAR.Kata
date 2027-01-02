<?php

declare(strict_types=1);

namespace BEAR\Kata\Service\TokenAuth;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class ServerBearerTokenTest extends TestCase
{
    protected function tearDown(): void
    {
        unset($_SERVER['HTTP_AUTHORIZATION']);
    }

    /** @return array<string, array{string|null, string|null}> */
    public static function headers(): array
    {
        return [
            'no header' => [null, null],
            'bearer' => ['Bearer abc.def.ghi', 'abc.def.ghi'],
            'scheme in another case' => ['bearer abc', 'abc'],
            'scheme only' => ['Bearer', ''],
            'trailing text stays' => ['Bearer abc def', 'abc def'],
            'another scheme' => ['Basic dXNlcjpwYXNz', null],
            'longer scheme' => ['BearerX abc', null],
        ];
    }

    #[DataProvider('headers')]
    public function testValue(string|null $header, string|null $expected): void
    {
        if ($header !== null) {
            $_SERVER['HTTP_AUTHORIZATION'] = $header;
        }

        $this->assertSame($expected, (new ServerBearerToken())->value());
    }
}
