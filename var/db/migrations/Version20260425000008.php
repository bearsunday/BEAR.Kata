<?php

declare(strict_types=1);

namespace BEAR\Kata\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20260425000008 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Make media filename unique';
    }

    public function up(Schema $schema): void
    {
        $schema->getTable('media')->addUniqueIndex(['filename'], 'uq_media_filename');
    }

    public function down(Schema $schema): void
    {
        $schema->getTable('media')->dropIndex('uq_media_filename');
    }
}
