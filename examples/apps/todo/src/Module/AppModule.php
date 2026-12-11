<?php

declare(strict_types=1);

namespace MyVendor\Todo\Module;

use BEAR\Package\AbstractAppModule;
use BEAR\Package\PackageModule;
use BEAR\Resource\Module\JsonSchemaModule;
use MyVendor\Todo\Factory\TodoFactory;
use MyVendor\Todo\Service\ClockInterface;
use MyVendor\Todo\Service\IdGeneratorInterface;
use MyVendor\Todo\Service\SystemClock;
use MyVendor\Todo\Service\UuidGenerator;
use Override;
use Ray\AuraSqlModule\AuraSqlModule;
use Ray\Di\Scope;
use Ray\MediaQuery\MediaQuerySqlModule;

use function getenv;

final class AppModule extends AbstractAppModule
{
    #[Override]
    protected function configure(): void
    {
        $appDir = $this->appMeta->appDir;
        $this->install(new PackageModule());
        $dsn = (string) (getenv('TODO_DB_DSN') ?: 'sqlite:' . $appDir . '/var/db/todo.sqlite3');
        $this->install(new AuraSqlModule($dsn, (string) getenv('TODO_DB_USER'), (string) getenv('TODO_DB_PASSWORD')));
        $this->install(new MediaQuerySqlModule($appDir . '/src/Query', $appDir . '/var/db/sql'));
        $this->install(new JsonSchemaModule($appDir . '/var/json_schema', $appDir . '/var/json_validate'));
        $this->bind(TodoFactory::class)->in(Scope::SINGLETON);
        $this->bind(ClockInterface::class)->to(SystemClock::class);
        $this->bind(IdGeneratorInterface::class)->to(UuidGenerator::class);
    }
}
