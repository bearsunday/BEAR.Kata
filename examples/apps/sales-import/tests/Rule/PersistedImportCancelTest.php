<?php

declare(strict_types=1);

namespace MyVendor\SalesImport\Rule;

use MyVendor\SalesImport\Injector;
use MyVendor\SalesImport\Story\PersistedModule;
use MyVendor\SalesImport\Story\TestDb;
use Override;
use Ray\Di\InjectorInterface;

/** The same rules on the SQL of var/db/sql, on a fresh copy of var/db/test.sqlite3 for each test. */
final class PersistedImportCancelTest extends ImportCancelTest
{
    #[Override]
    protected function newInjector(): InjectorInterface
    {
        return Injector::getOverrideInstance('hal-api-app', new PersistedModule((new TestDb())->copy('rule.sqlite3')));
    }
}
