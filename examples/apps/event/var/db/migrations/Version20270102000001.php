<?php

declare(strict_types=1);

namespace MyVendor\Event\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;
use Override;

final class Version20270102000001 extends AbstractMigration
{
    #[Override]
    public function getDescription(): string
    {
        return 'Keep the idempotency key with the application';
    }

    #[Override]
    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE applications ADD COLUMN idempotency_key VARCHAR(36)');
    }

    #[Override]
    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE applications DROP COLUMN idempotency_key');
    }
}
