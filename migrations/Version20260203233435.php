<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20260203233435 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE payments (method VARCHAR(30) NOT NULL, reference VARCHAR(100) DEFAULT NULL, paid_at DATETIME NOT NULL, id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, amount_cents INTEGER NOT NULL, amount_currency VARCHAR(3) NOT NULL, sale_id INTEGER NOT NULL, CONSTRAINT FK_65D29B324A7E4868 FOREIGN KEY (sale_id) REFERENCES sales (id) NOT DEFERRABLE INITIALLY IMMEDIATE)');
        $this->addSql('CREATE INDEX IDX_65D29B324A7E4868 ON payments (sale_id)');
        $this->addSql('CREATE TABLE sale_lines (line_number INTEGER NOT NULL, product_sku VARCHAR(50) NOT NULL, product_name VARCHAR(255) NOT NULL, quantity INTEGER NOT NULL, tax_rate DOUBLE PRECISION NOT NULL, id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, unit_price_ht_cents INTEGER NOT NULL, unit_price_ht_currency VARCHAR(3) NOT NULL, total_ht_cents INTEGER NOT NULL, total_ht_currency VARCHAR(3) NOT NULL, total_ttc_cents INTEGER NOT NULL, total_ttc_currency VARCHAR(3) NOT NULL, sale_id INTEGER NOT NULL, CONSTRAINT FK_9FDDD4154A7E4868 FOREIGN KEY (sale_id) REFERENCES sales (id) NOT DEFERRABLE INITIALLY IMMEDIATE)');
        $this->addSql('CREATE INDEX IDX_9FDDD4154A7E4868 ON sale_lines (sale_id)');
        $this->addSql('CREATE TABLE sales (receipt_number VARCHAR(50) NOT NULL, status VARCHAR(30) NOT NULL, operator_code VARCHAR(20) NOT NULL, created_at DATETIME NOT NULL, certified_at DATETIME DEFAULT NULL, id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, total_ht_cents INTEGER NOT NULL, total_ht_currency VARCHAR(3) NOT NULL, total_tax_cents INTEGER NOT NULL, total_tax_currency VARCHAR(3) NOT NULL, total_ttc_cents INTEGER NOT NULL, total_ttc_currency VARCHAR(3) NOT NULL, store_id INTEGER NOT NULL, CONSTRAINT FK_6B817044B092A811 FOREIGN KEY (store_id) REFERENCES stores (id) NOT DEFERRABLE INITIALLY IMMEDIATE)');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_6B817044B0ADB74C ON sales (receipt_number)');
        $this->addSql('CREATE INDEX IDX_6B817044B092A811 ON sales (store_id)');
        $this->addSql('CREATE TABLE stores (code VARCHAR(20) NOT NULL, name VARCHAR(100) NOT NULL, is_active BOOLEAN NOT NULL, created_at DATETIME NOT NULL, id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, address_street VARCHAR(255) NOT NULL, address_postal_code VARCHAR(20) NOT NULL, address_city VARCHAR(100) NOT NULL, address_country VARCHAR(2) NOT NULL)');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_D5907CCC77153098 ON stores (code)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('DROP TABLE payments');
        $this->addSql('DROP TABLE sale_lines');
        $this->addSql('DROP TABLE sales');
        $this->addSql('DROP TABLE stores');
    }
}
