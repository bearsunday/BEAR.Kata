<?php

declare(strict_types=1);

namespace BEAR\Kata\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20260425000009 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Create members and member identities tables';
    }

    public function up(Schema $schema): void
    {
        $members = $schema->createTable('members');
        $members->addColumn('id', 'string', ['length' => 32]);
        $members->addColumn('name', 'string', ['length' => 100]);
        $members->setPrimaryKey(['id']);

        $identities = $schema->createTable('member_identities');
        $identities->addColumn('provider', 'string', ['length' => 32]);
        $identities->addColumn('subject', 'string', ['length' => 191]);
        $identities->addColumn('member_id', 'string', ['length' => 32]);
        $identities->setPrimaryKey(['provider', 'subject']);
        $identities->addIndex(['member_id'], 'idx_member_identities_member_id');
        $identities->addForeignKeyConstraint('members', ['member_id'], ['id'], ['onDelete' => 'CASCADE'], 'fk_member_identities_member');
    }

    public function down(Schema $schema): void
    {
        $schema->dropTable('member_identities');
        $schema->dropTable('members');
    }
}
