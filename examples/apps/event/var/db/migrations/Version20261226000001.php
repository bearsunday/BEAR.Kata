<?php

declare(strict_types=1);

namespace MyVendor\Event\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;
use Override;

/** Times are UTC. The CHECK and UNIQUE constraints are the last guard when two requests meet. */
final class Version20261226000001 extends AbstractMigration
{
    #[Override]
    public function getDescription(): string
    {
        return 'Create organizers, events, applications and attempts tables';
    }

    #[Override]
    public function up(Schema $schema): void
    {
        $this->addSql(<<<'SQL'
            CREATE TABLE organizers (
                id INTEGER NOT NULL PRIMARY KEY,
                name VARCHAR(50) NOT NULL,
                email VARCHAR(254) NOT NULL,
                provider VARCHAR(50),
                subject VARCHAR(255)
            )
            SQL);
        $this->addSql('CREATE UNIQUE INDEX uq_organizers_email ON organizers (email)');
        $this->addSql('CREATE UNIQUE INDEX uq_organizers_identity ON organizers (provider, subject)');
        $this->addSql(<<<'SQL'
            CREATE TABLE events (
                id VARCHAR(36) NOT NULL PRIMARY KEY,
                title VARCHAR(60) NOT NULL,
                starts_at DATETIME NOT NULL,
                ends_at DATETIME NOT NULL,
                place VARCHAR(100) NOT NULL,
                description TEXT NOT NULL,
                capacity INTEGER NOT NULL CHECK (capacity BETWEEN 1 AND 500),
                taken INTEGER NOT NULL,
                status VARCHAR(9) NOT NULL CHECK (status IN ('draft', 'published', 'closed', 'cancelled')),
                created_at DATETIME(6) NOT NULL,
                CONSTRAINT ck_events_taken CHECK (taken BETWEEN 0 AND capacity),
                CONSTRAINT ck_events_times CHECK (ends_at > starts_at)
            )
            SQL);
        $this->addSql('CREATE INDEX idx_events_starts ON events (starts_at, id)');
        $this->addSql(<<<'SQL'
            CREATE TABLE applications (
                id VARCHAR(36) NOT NULL PRIMARY KEY,
                event_id VARCHAR(36) NOT NULL,
                attendee_name VARCHAR(50) NOT NULL,
                email VARCHAR(254) NOT NULL,
                applied_at DATETIME(6) NOT NULL,
                CONSTRAINT fk_applications_event FOREIGN KEY (event_id) REFERENCES events (id)
            )
            SQL);
        $this->addSql('CREATE UNIQUE INDEX uq_applications_event_email ON applications (event_id, email)');
        $this->addSql('CREATE INDEX idx_applications_order ON applications (event_id, applied_at, id)');
        // The key is a hash of the address, not the address.
        $this->addSql(<<<'SQL'
            CREATE TABLE attempts (
                id VARCHAR(36) NOT NULL PRIMARY KEY,
                throttle_key CHAR(64) NOT NULL,
                expires_at DATETIME(6) NOT NULL
            )
            SQL);
        $this->addSql('CREATE INDEX idx_attempts_key ON attempts (throttle_key, expires_at)');
        $this->addSql('CREATE INDEX idx_attempts_expires ON attempts (expires_at)');
    }

    #[Override]
    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE attempts');
        $this->addSql('DROP TABLE applications');
        $this->addSql('DROP TABLE events');
        $this->addSql('DROP TABLE organizers');
    }
}
