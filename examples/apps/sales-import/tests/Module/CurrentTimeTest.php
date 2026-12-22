<?php

declare(strict_types=1);

namespace MyVendor\SalesImport\Module;

use DateTimeInterface;
use MyVendor\SalesImport\Injector;
use Override;
use PHPUnit\Framework\TestCase;
use Ray\Di\NullModule;

use function date_default_timezone_get;
use function date_default_timezone_set;

/** The database keeps UTC, and Ray.MediaQuery writes a date in the timezone it carries. */
final class CurrentTimeTest extends TestCase
{
    private string $timezone;

    #[Override]
    protected function setUp(): void
    {
        $this->timezone = date_default_timezone_get();
        date_default_timezone_set('Asia/Tokyo');
    }

    #[Override]
    protected function tearDown(): void
    {
        date_default_timezone_set($this->timezone);
    }

    public function testCurrentTimeIsUtc(): void
    {
        $now = Injector::getOverrideInstance('hal-api-app', new NullModule())->getInstance(DateTimeInterface::class);

        $this->assertSame(0, $now->getOffset());
    }
}
