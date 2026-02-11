<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20260211122821 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        // Store JSON array of roles. Default = [].
        $this->addSql('ALTER TABLE registered_user ADD COLUMN roles CLOB NOT NULL DEFAULT \'[]\'');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TEMPORARY TABLE __temp__registered_user AS SELECT id, name, email, phone, password, created_at FROM registered_user');
        $this->addSql('DROP TABLE registered_user');
        $this->addSql('CREATE TABLE registered_user (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, name VARCHAR(120) NOT NULL, email VARCHAR(180) NOT NULL, phone VARCHAR(30) NOT NULL, password VARCHAR(255) NOT NULL, created_at DATETIME NOT NULL)');
        $this->addSql('INSERT INTO registered_user (id, name, email, phone, password, created_at) SELECT id, name, email, phone, password, created_at FROM __temp__registered_user');
        $this->addSql('DROP TABLE __temp__registered_user');
        $this->addSql('CREATE UNIQUE INDEX uniq_registered_user_email ON registered_user (email)');
    }
}
