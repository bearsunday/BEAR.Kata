<?php

declare(strict_types=1);

use Doctrine\DBAL\DriverManager;

// The same TODO_DB_* variables AppModule reads, as a DBAL connection for doctrine-migrations and bin/seed.php
$dsn = (string) (getenv('TODO_DB_DSN') ?: 'sqlite:' . __DIR__ . '/var/db/todo.sqlite3');
if (str_starts_with($dsn, 'sqlite:')) {
    return DriverManager::getConnection(['driver' => 'pdo_sqlite', 'path' => substr($dsn, strlen('sqlite:'))]);
}

[$driver, $pairs] = explode(':', $dsn, 2);
parse_str(str_replace(';', '&', $pairs), $params);

return DriverManager::getConnection([
    'driver' => 'pdo_' . $driver,
    'user' => (string) getenv('TODO_DB_USER'),
    'password' => (string) getenv('TODO_DB_PASSWORD'),
] + $params);
