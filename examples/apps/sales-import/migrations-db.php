<?php

declare(strict_types=1);

use Doctrine\DBAL\DriverManager;

// The same SALES_DB_* variables AppModule reads, as a DBAL connection for doctrine-migrations and bin/seed.php
$dsn = (string) (getenv('SALES_DB_DSN') ?: 'sqlite:' . __DIR__ . '/var/db/sales.sqlite3');
if (str_starts_with($dsn, 'sqlite:')) {
    return DriverManager::getConnection(['driver' => 'pdo_sqlite', 'path' => substr($dsn, strlen('sqlite:'))]);
}

[$driver, $pairs] = explode(':', $dsn, 2);
$params = [];
foreach (array_filter(explode(';', $pairs)) as $pair) {
    [$key, $value] = explode('=', $pair, 2) + [1 => ''];
    $params[trim($key)] = $value;
}

return DriverManager::getConnection([
    'driver' => 'pdo_' . $driver,
    'user' => (string) getenv('SALES_DB_USER'),
    'password' => (string) getenv('SALES_DB_PASSWORD'),
] + $params);
