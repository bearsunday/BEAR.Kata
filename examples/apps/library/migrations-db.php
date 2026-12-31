<?php

declare(strict_types=1);

use Doctrine\DBAL\DriverManager;

// The database AppModule uses, as a DBAL connection for doctrine-migrations and bin/seed.php. SQLite only.
$dsn = (string) (getenv('LIBRARY_DB_DSN') ?: 'sqlite:' . __DIR__ . '/var/db/library.sqlite3');

return DriverManager::getConnection(['driver' => 'pdo_sqlite', 'path' => substr($dsn, strlen('sqlite:'))]);
