<?php

declare(strict_types=1);

namespace MyVendor\Todo\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;
use Override;

final class Version20260115000001 extends AbstractMigration
{
    #[Override]
    public function getDescription(): string
    {
        return 'Create lists and todos tables';
    }

    #[Override]
    public function up(Schema $schema): void
    {
        $lists = $schema->createTable('lists');
        $lists->addColumn('id', 'integer', ['autoincrement' => true]);
        $lists->addColumn('name', 'string', ['length' => 50]);
        $lists->setPrimaryKey(['id']);
        $lists->addUniqueIndex(['name'], 'uq_lists_name');

        $todos = $schema->createTable('todos');
        $todos->addColumn('id', 'string', ['length' => 36]);
        $todos->addColumn('list_id', 'integer');
        $todos->addColumn('title', 'string', ['length' => 100]);
        $todos->addColumn('note', 'string', ['length' => 500, 'notnull' => false]);
        $todos->addColumn('due_date', 'date', ['notnull' => false]);
        $todos->addColumn('priority', 'string', ['length' => 6]);
        $todos->addColumn('completed_at', 'datetime', ['notnull' => false]);
        $todos->setPrimaryKey(['id']);
        $todos->addIndex(['list_id', 'completed_at', 'due_date'], 'idx_todos_list');
        $todos->addForeignKeyConstraint('lists', ['list_id'], ['id'], [], 'fk_todos_list');
    }

    #[Override]
    public function down(Schema $schema): void
    {
        $schema->dropTable('todos');
        $schema->dropTable('lists');
    }
}
