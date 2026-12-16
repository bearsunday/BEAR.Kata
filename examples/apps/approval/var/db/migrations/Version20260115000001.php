<?php

declare(strict_types=1);

namespace MyVendor\Approval\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\DBAL\Types\Types;
use Doctrine\Migrations\AbstractMigration;
use Override;

/** Times are stored as `Y-m-d\TH:i:s.u\Z` text in UTC, so that ORDER BY and `=` on them follow time order. */
final class Version20260115000001 extends AbstractMigration
{
    private const int TIMESTAMP_LENGTH = 27;

    #[Override]
    public function getDescription(): string
    {
        return 'Create users, requests, attachments and decisions tables';
    }

    #[Override]
    public function up(Schema $schema): void
    {
        $users = $schema->createTable('users');
        $users->addColumn('id', Types::INTEGER, ['autoincrement' => true]);
        $users->addColumn('name', Types::STRING, ['length' => 50]);
        $users->addColumn('is_approver', Types::SMALLINT, ['default' => 0]);
        $users->addColumn('email', Types::STRING, ['length' => 255]);
        $users->addColumn('provider', Types::STRING, ['length' => 50, 'notnull' => false]);
        $users->addColumn('subject', Types::STRING, ['length' => 255, 'notnull' => false]);
        $users->setPrimaryKey(['id']);
        $users->addUniqueIndex(['email'], 'uq_users_email');
        $users->addUniqueIndex(['provider', 'subject'], 'uq_users_identity');

        $requests = $schema->createTable('requests');
        $requests->addColumn('id', Types::STRING, ['length' => 36]);
        $requests->addColumn('applicant_id', Types::INTEGER);
        $requests->addColumn('title', Types::STRING, ['length' => 50]);
        $requests->addColumn('body', Types::STRING, ['length' => 1000]);
        $requests->addColumn('amount', Types::INTEGER);
        $requests->addColumn('status', Types::STRING, ['length' => 9]);
        $requests->addColumn('created_at', Types::STRING, ['length' => self::TIMESTAMP_LENGTH]);
        $requests->addColumn('submitted_at', Types::STRING, ['length' => self::TIMESTAMP_LENGTH, 'notnull' => false]);
        $requests->setPrimaryKey(['id']);
        $requests->addIndex(['applicant_id', 'created_at'], 'idx_requests_mine');
        $requests->addIndex(['status', 'submitted_at'], 'idx_requests_pending');
        $requests->addForeignKeyConstraint('users', ['applicant_id'], ['id'], [], 'fk_requests_applicant');

        $attachments = $schema->createTable('attachments');
        $attachments->addColumn('id', Types::STRING, ['length' => 36]);
        $attachments->addColumn('request_id', Types::STRING, ['length' => 36]);
        $attachments->addColumn('file_name', Types::STRING, ['length' => 255]);
        $attachments->addColumn('media_type', Types::STRING, ['length' => 50]);
        $attachments->addColumn('size', Types::INTEGER);
        $attachments->addColumn('content', Types::BLOB);
        $attachments->setPrimaryKey(['id']);
        $attachments->addIndex(['request_id'], 'idx_attachments_request');
        $attachments->addForeignKeyConstraint('requests', ['request_id'], ['id'], ['onDelete' => 'CASCADE'], 'fk_attachments_request');

        $decisions = $schema->createTable('decisions');
        $decisions->addColumn('id', Types::STRING, ['length' => 36]);
        $decisions->addColumn('request_id', Types::STRING, ['length' => 36]);
        $decisions->addColumn('approver_id', Types::INTEGER);
        $decisions->addColumn('decision', Types::STRING, ['length' => 9]);
        $decisions->addColumn('comment', Types::STRING, ['length' => 500, 'notnull' => false]);
        $decisions->addColumn('decided_at', Types::STRING, ['length' => self::TIMESTAMP_LENGTH]);
        $decisions->setPrimaryKey(['id']);
        $decisions->addIndex(['request_id', 'decided_at'], 'idx_decisions_request');
        $decisions->addForeignKeyConstraint('requests', ['request_id'], ['id'], [], 'fk_decisions_request');
        $decisions->addForeignKeyConstraint('users', ['approver_id'], ['id'], [], 'fk_decisions_approver');
    }

    #[Override]
    public function down(Schema $schema): void
    {
        $schema->dropTable('decisions');
        $schema->dropTable('attachments');
        $schema->dropTable('requests');
        $schema->dropTable('users');
    }
}
