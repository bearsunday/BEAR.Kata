<?php

declare(strict_types=1);

namespace MyVendor\SalesImport\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;
use Override;

final class Version20261218000001 extends AbstractMigration
{
    #[Override]
    public function getDescription(): string
    {
        return 'Create imports, import_files, import_lines and sales tables';
    }

    #[Override]
    public function up(Schema $schema): void
    {
        $this->addSql(<<<'SQL'
            CREATE TABLE imports (
                id VARCHAR(36) NOT NULL PRIMARY KEY,
                file_name VARCHAR(255) NOT NULL,
                uploaded_at DATETIME NOT NULL,
                status VARCHAR(8) NOT NULL CHECK (status IN ('waiting', 'running', 'finished'))
            )
            SQL);
        $this->addSql('CREATE INDEX idx_imports_uploaded ON imports (uploaded_at, id)');
        $this->addSql(<<<'SQL'
            CREATE TABLE import_files (
                import_id VARCHAR(36) NOT NULL PRIMARY KEY,
                body TEXT NOT NULL
            )
            SQL);
        // A duplicate row has no reason; a failed row keeps its text and its reason.
        $this->addSql(<<<'SQL'
            CREATE TABLE import_lines (
                import_id VARCHAR(36) NOT NULL,
                row_number INTEGER NOT NULL,
                row_text TEXT,
                fail_reason VARCHAR(100),
                PRIMARY KEY (import_id, row_number)
            )
            SQL);
        $this->addSql(<<<'SQL'
            CREATE TABLE sales (
                sale_date DATE NOT NULL,
                receipt_number VARCHAR(100) NOT NULL,
                receipt_line_number VARCHAR(100) NOT NULL,
                product_name VARCHAR(50) NOT NULL,
                quantity INTEGER NOT NULL CHECK (quantity <> 0),
                amount INTEGER NOT NULL,
                import_id VARCHAR(36) NOT NULL,
                row_number INTEGER NOT NULL
            )
            SQL);
        $this->addSql('CREATE UNIQUE INDEX uq_sales_line ON sales (sale_date, receipt_number, receipt_line_number)');
        $this->addSql('CREATE INDEX idx_sales_import ON sales (import_id, row_number)');
    }

    #[Override]
    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE sales');
        $this->addSql('DROP TABLE import_lines');
        $this->addSql('DROP TABLE import_files');
        $this->addSql('DROP TABLE imports');
    }
}
