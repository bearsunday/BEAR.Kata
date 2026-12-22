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
        $duplicate = $this->connection->fetchOne('SELECT filename FROM media GROUP BY filename HAVING COUNT(*) > 1');
        $this->abortIf($duplicate !== false, 'media.filename has duplicates. Give each row its own filename (and its own copy of the stored file), then migrate again.');

        $schema->getTable('media')->addUniqueIndex(['filename'], 'uq_media_filename');
    }

    public function down(Schema $schema): void
    {
        $schema->getTable('media')->dropIndex('uq_media_filename');
    }
}
