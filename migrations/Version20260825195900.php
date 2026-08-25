<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20260825195900 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Store Zoho OAuth token metadata and make legacy manual credential columns optional';
    }

    public function up(Schema $schema): void
    {
        // SQLite requires rebuilding this table to relax the legacy NOT NULL columns.
        $this->addSql('CREATE TABLE zoho_crm_oauth (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, company_id INTEGER NOT NULL REFERENCES company (id), api_token CLOB DEFAULT NULL, refresh_token CLOB DEFAULT NULL, client_id VARCHAR(255) DEFAULT NULL, client_secret VARCHAR(255) DEFAULT NULL, api_domain VARCHAR(255) DEFAULT NULL, access_token_expires_at DATETIME DEFAULT NULL, is_active BOOLEAN NOT NULL, last_synced DATETIME DEFAULT NULL, created_at DATETIME NOT NULL, updated_at DATETIME NOT NULL, CONSTRAINT UNIQ_ZOHO_CRM_OAUTH_COMPANY UNIQUE (company_id))');
        $this->addSql('INSERT INTO zoho_crm_oauth (id, company_id, api_token, refresh_token, client_id, client_secret, is_active, last_synced, created_at, updated_at) SELECT id, company_id, api_token, refresh_token, client_id, client_secret, is_active, last_synced, created_at, updated_at FROM zoho_crm');
        $this->addSql('DROP TABLE zoho_crm');
        $this->addSql('ALTER TABLE zoho_crm_oauth RENAME TO zoho_crm');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('CREATE TABLE zoho_crm_legacy (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, company_id INTEGER NOT NULL REFERENCES company (id), api_token VARCHAR(255) NOT NULL, refresh_token VARCHAR(255) NOT NULL, client_id VARCHAR(255) NOT NULL, client_secret VARCHAR(255) NOT NULL, is_active BOOLEAN NOT NULL, last_synced DATETIME DEFAULT NULL, created_at DATETIME NOT NULL, updated_at DATETIME NOT NULL, CONSTRAINT FK_ZOHO_CRM_COMPANY UNIQUE (company_id))');
        $this->addSql("INSERT INTO zoho_crm_legacy (id, company_id, api_token, refresh_token, client_id, client_secret, is_active, last_synced, created_at, updated_at) SELECT id, company_id, COALESCE(api_token, ''), COALESCE(refresh_token, ''), COALESCE(client_id, ''), COALESCE(client_secret, ''), is_active, last_synced, created_at, updated_at FROM zoho_crm");
        $this->addSql('DROP TABLE zoho_crm');
        $this->addSql('ALTER TABLE zoho_crm_legacy RENAME TO zoho_crm');
    }
}
