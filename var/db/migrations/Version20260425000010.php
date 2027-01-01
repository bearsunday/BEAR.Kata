<?php

declare(strict_types=1);

namespace BEAR\Kata\Migrations;

use Doctrine\DBAL\Platforms\AbstractMySQLPlatform;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20260425000010 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Make auth identity subjects case-sensitive on MySQL';
    }

    public function up(Schema $schema): void
    {
        // Returning records the migration as done; skipIf() would leave it pending on every run.
        if (! $this->connection->getDatabasePlatform() instanceof AbstractMySQLPlatform) {
            return;
        }

        $this->addSql('ALTER TABLE auth_identities MODIFY subject VARCHAR(191) CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL');
    }

    public function down(Schema $schema): void
    {
        if (! $this->connection->getDatabasePlatform() instanceof AbstractMySQLPlatform) {
            return;
        }

        $this->addSql('ALTER TABLE auth_identities MODIFY subject VARCHAR(191) NOT NULL');
    }
}
