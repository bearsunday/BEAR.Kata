<?php

declare(strict_types=1);

namespace MyVendor\Library\Module;

use MyVendor\Library\Exception\MissingAllowedOriginException;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\TestCase;
use Ray\Di\Injector;

use function getenv;
use function putenv;

/** The other tests run in other contexts, where a missing origin only turns the same-origin check off. */
final class ProdModuleTest extends TestCase
{
    #[RunInSeparateProcess]
    #[PreserveGlobalState(false)]
    public function testProductionRefusesToStartWithoutAnAllowedOrigin(): void
    {
        putenv('LIBRARY_ALLOWED_ORIGIN');
        $this->expectException(MissingAllowedOriginException::class);
        $this->expectExceptionMessage('LIBRARY_ALLOWED_ORIGIN');

        new Injector(new ProdModule());
    }

    #[RunInSeparateProcess]
    #[PreserveGlobalState(false)]
    public function testProductionStartsWithAnAllowedOrigin(): void
    {
        putenv('LIBRARY_ALLOWED_ORIGIN=https://library.example.com');

        new Injector(new ProdModule());

        $this->assertSame('https://library.example.com', getenv('LIBRARY_ALLOWED_ORIGIN'));
    }
}
