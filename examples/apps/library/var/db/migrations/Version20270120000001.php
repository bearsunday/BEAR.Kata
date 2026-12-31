<?php

declare(strict_types=1);

namespace MyVendor\Library\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;
use Override;

/** Dates are those of Japan and times are UTC. The unique indexes are the last guard when two requests meet. */
final class Version20270120000001 extends AbstractMigration
{
    #[Override]
    public function getDescription(): string
    {
        return 'Create books, members, loans, reservations, tokens and attempts tables';
    }

    #[Override]
    public function up(Schema $schema): void
    {
        // One row is one copy; the id is the number on its label.
        $this->addSql(<<<'SQL'
            CREATE TABLE books (
                id INTEGER NOT NULL PRIMARY KEY,
                title VARCHAR(200) NOT NULL,
                author VARCHAR(100) NOT NULL
            )
            SQL);
        $this->addSql('CREATE INDEX idx_books_order ON books (title, author, id)');
        // The id is the number on the library card.
        $this->addSql(<<<'SQL'
            CREATE TABLE members (
                id INTEGER NOT NULL PRIMARY KEY,
                name VARCHAR(50) NOT NULL,
                phone VARCHAR(20) NOT NULL,
                is_staff INTEGER NOT NULL CHECK (is_staff IN (0, 1)),
                password_hash VARCHAR(255) NOT NULL
            )
            SQL);
        $this->addSql(<<<'SQL'
            CREATE TABLE loans (
                id VARCHAR(36) NOT NULL PRIMARY KEY,
                book_id INTEGER NOT NULL REFERENCES books (id),
                member_id INTEGER NOT NULL REFERENCES members (id),
                lent_on DATE NOT NULL,
                due_on DATE NOT NULL,
                returned_on DATE
            )
            SQL);
        $this->addSql('CREATE UNIQUE INDEX uq_loans_open_book ON loans (book_id) WHERE returned_on IS NULL');
        $this->addSql('CREATE INDEX idx_loans_member ON loans (member_id, returned_on)');
        $this->addSql('CREATE INDEX idx_loans_due ON loans (returned_on, due_on)');
        // hold_from and hold_until are set for the whole queue while the book is on the shelf, and NULL while it is on loan.
        $this->addSql(<<<'SQL'
            CREATE TABLE reservations (
                id VARCHAR(36) NOT NULL PRIMARY KEY,
                book_id INTEGER NOT NULL REFERENCES books (id),
                member_id INTEGER NOT NULL REFERENCES members (id),
                queue_no INTEGER NOT NULL,
                reserved_at DATETIME NOT NULL,
                hold_from DATE,
                hold_until DATE,
                CONSTRAINT ck_reservations_hold CHECK ((hold_from IS NULL) = (hold_until IS NULL))
            )
            SQL);
        $this->addSql('CREATE UNIQUE INDEX uq_reservations_book_member ON reservations (book_id, member_id)');
        $this->addSql('CREATE UNIQUE INDEX uq_reservations_queue ON reservations (book_id, queue_no)');
        $this->addSql('CREATE INDEX idx_reservations_member ON reservations (member_id)');
        $this->addSql('CREATE INDEX idx_reservations_hold ON reservations (hold_until)');
        // A hash of the token, so that a copy of the database signs nobody in.
        $this->addSql(<<<'SQL'
            CREATE TABLE tokens (
                token_hash CHAR(64) NOT NULL PRIMARY KEY,
                member_id INTEGER NOT NULL REFERENCES members (id),
                expires_at DATETIME NOT NULL
            )
            SQL);
        $this->addSql(<<<'SQL'
            CREATE TABLE attempts (
                id VARCHAR(36) NOT NULL PRIMARY KEY,
                throttle_key CHAR(64) NOT NULL,
                expires_at DATETIME NOT NULL
            )
            SQL);
        $this->addSql('CREATE INDEX idx_attempts_key ON attempts (throttle_key, expires_at)');
    }

    #[Override]
    public function down(Schema $schema): void
    {
        foreach (['attempts', 'tokens', 'reservations', 'loans', 'members', 'books'] as $table) {
            $this->addSql('DROP TABLE ' . $table);
        }
    }
}
