<?php

declare(strict_types=1);

namespace MyVendor\Event\Rule;

use BEAR\Resource\Code;
use BEAR\Resource\ResourceInterface;
use MyVendor\Event\Injector;
use PHPUnit\Framework\Attributes\DataProvider;
use Ray\AuraSqlModule\AuraSqlModule;

use function getenv;

/** A production context compiles every resource before it answers: a page whose dependency is not bound stops the API too. */
final class ProductionContextTest extends RuleTestCase
{
    /** @param non-empty-string $context */
    #[DataProvider('contexts')]
    public function testContextAnswers(string $context): void
    {
        $db = new AuraSqlModule($this->dsn, (string) getenv('EVENT_DB_USER'), (string) getenv('EVENT_DB_PASSWORD'));
        $resource = Injector::getOverrideInstance($context, $db)->getInstance(ResourceInterface::class);

        $this->assertSame(Code::OK, $resource->get('app://self/events')->code);
    }

    /** @return list<array{non-empty-string}> */
    public static function contexts(): array
    {
        return [['prod-html-app'], ['prod-hal-api-app']];
    }
}
