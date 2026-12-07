<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261207044012 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Create the MySQL schema, including user, company, Zoho, lead finder, secrets, and messenger';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql(<<<'SQL'
            CREATE TABLE company (
              id INT AUTO_INCREMENT NOT NULL,
              name VARCHAR(255) NOT NULL,
              address VARCHAR(255) DEFAULT NULL,
              phone VARCHAR(100) DEFAULT NULL,
              website VARCHAR(255) DEFAULT NULL,
              PRIMARY KEY(id)
            ) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB
        SQL);
        $this->addSql(<<<'SQL'
            CREATE TABLE company_lead_finder_settings (
              id INT AUTO_INCREMENT NOT NULL,
              company_id INT NOT NULL,
              enabled TINYINT(1) NOT NULL,
              lead_types JSON NOT NULL,
              markets JSON NOT NULL,
              zones JSON NOT NULL,
              qualification_prompt_override LONGTEXT DEFAULT NULL,
              qualification_criteria_override LONGTEXT DEFAULT NULL,
              created_at DATETIME NOT NULL COMMENT '(DC2Type:datetime_immutable)',
              updated_at DATETIME NOT NULL COMMENT '(DC2Type:datetime_immutable)',
              UNIQUE INDEX uniq_company_lead_finder_settings (company_id),
              PRIMARY KEY(id)
            ) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB
        SQL);
        $this->addSql(<<<'SQL'
            CREATE TABLE company_secret (
              id INT AUTO_INCREMENT NOT NULL,
              company_id INT NOT NULL,
              name VARCHAR(100) NOT NULL,
              ciphertext LONGTEXT NOT NULL,
              nonce VARCHAR(255) NOT NULL,
              last_four VARCHAR(4) NOT NULL,
              created_at DATETIME NOT NULL COMMENT '(DC2Type:datetime_immutable)',
              updated_at DATETIME NOT NULL COMMENT '(DC2Type:datetime_immutable)',
              INDEX IDX_613D8C90979B1AD6 (company_id),
              UNIQUE INDEX uniq_company_secret_name (company_id, name),
              PRIMARY KEY(id)
            ) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB
        SQL);
        $this->addSql(<<<'SQL'
            CREATE TABLE `user` (
              id INT AUTO_INCREMENT NOT NULL,
              company_id INT DEFAULT NULL,
              email VARCHAR(180) NOT NULL,
              roles JSON NOT NULL,
              password VARCHAR(255) NOT NULL,
              full_name VARCHAR(255) DEFAULT NULL,
              UNIQUE INDEX UNIQ_8D93D649E7927C74 (email),
              INDEX IDX_8D93D649979B1AD6 (company_id),
              PRIMARY KEY(id)
            ) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB
        SQL);
        $this->addSql(<<<'SQL'
            CREATE TABLE zoho_crm (
              id INT AUTO_INCREMENT NOT NULL,
              company_id INT NOT NULL,
              api_token LONGTEXT DEFAULT NULL,
              refresh_token LONGTEXT DEFAULT NULL,
              client_id VARCHAR(255) DEFAULT NULL,
              client_secret VARCHAR(255) DEFAULT NULL,
              api_domain VARCHAR(255) DEFAULT NULL,
              access_token_expires_at DATETIME DEFAULT NULL,
              is_active TINYINT(1) NOT NULL,
              last_synced DATETIME DEFAULT NULL,
              created_at DATETIME NOT NULL,
              updated_at DATETIME NOT NULL,
              UNIQUE INDEX UNIQ_2D7C6F8A979B1AD6 (company_id),
              PRIMARY KEY(id)
            ) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB
        SQL);
        $this->addSql(<<<'SQL'
            CREATE TABLE messenger_messages (
              id BIGINT AUTO_INCREMENT NOT NULL,
              body LONGTEXT NOT NULL,
              headers LONGTEXT NOT NULL,
              queue_name VARCHAR(190) NOT NULL,
              created_at DATETIME NOT NULL COMMENT '(DC2Type:datetime_immutable)',
              available_at DATETIME NOT NULL COMMENT '(DC2Type:datetime_immutable)',
              delivered_at DATETIME DEFAULT NULL COMMENT '(DC2Type:datetime_immutable)',
              INDEX IDX_75EA56E0FB7336F0 (queue_name),
              INDEX IDX_75EA56E0E3BD61CE (available_at),
              INDEX IDX_75EA56E016BA31DB (delivered_at),
              PRIMARY KEY(id)
            ) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE
              company_lead_finder_settings
            ADD
              CONSTRAINT FK_D6A86870979B1AD6 FOREIGN KEY (company_id) REFERENCES company (id) ON DELETE CASCADE
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE
              company_secret
            ADD
              CONSTRAINT FK_613D8C90979B1AD6 FOREIGN KEY (company_id) REFERENCES company (id) ON DELETE CASCADE
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE
              `user`
            ADD
              CONSTRAINT FK_8D93D649979B1AD6 FOREIGN KEY (company_id) REFERENCES company (id)
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE
              zoho_crm
            ADD
              CONSTRAINT FK_2D7C6F8A979B1AD6 FOREIGN KEY (company_id) REFERENCES company (id)
        SQL);
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql(<<<'SQL'
            ALTER TABLE company_lead_finder_settings DROP FOREIGN KEY FK_D6A86870979B1AD6
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE company_secret DROP FOREIGN KEY FK_613D8C90979B1AD6
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE `user` DROP FOREIGN KEY FK_8D93D649979B1AD6
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE zoho_crm DROP FOREIGN KEY FK_2D7C6F8A979B1AD6
        SQL);
        $this->addSql(<<<'SQL'
            DROP TABLE company
        SQL);
        $this->addSql(<<<'SQL'
            DROP TABLE company_lead_finder_settings
        SQL);
        $this->addSql(<<<'SQL'
            DROP TABLE company_secret
        SQL);
        $this->addSql(<<<'SQL'
            DROP TABLE `user`
        SQL);
        $this->addSql(<<<'SQL'
            DROP TABLE zoho_crm
        SQL);
        $this->addSql(<<<'SQL'
            DROP TABLE messenger_messages
        SQL);
    }
}
