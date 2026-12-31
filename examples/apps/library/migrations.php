<?php

declare(strict_types=1);

return [
    'table_storage' => ['table_name' => 'doctrine_migration_versions'],
    'migrations_paths' => [
        'MyVendor\\Library\\Migrations' => __DIR__ . '/var/db/migrations',
    ],
    'all_or_nothing' => true,
    'transactional' => true,
];
