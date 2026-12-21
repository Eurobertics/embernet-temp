<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20260415131658 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE master_ai_conversation (id BINARY(16) NOT NULL, title VARCHAR(255) DEFAULT NULL, created_at DATETIME NOT NULL, updated_at DATETIME NOT NULL, summary LONGTEXT DEFAULT NULL, summary_updated_at DATETIME DEFAULT NULL, PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE master_ai_message (id BINARY(16) NOT NULL, role VARCHAR(50) NOT NULL, content LONGTEXT DEFAULT NULL, created_at DATETIME NOT NULL, master_ai_conversation_id BINARY(16) NOT NULL, INDEX IDX_82A69C227A34B085 (master_ai_conversation_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE master_ai_message ADD CONSTRAINT FK_82A69C227A34B085 FOREIGN KEY (master_ai_conversation_id) REFERENCES master_ai_conversation (id) ON DELETE CASCADE');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE master_ai_message DROP FOREIGN KEY FK_82A69C227A34B085');
        $this->addSql('DROP TABLE master_ai_conversation');
        $this->addSql('DROP TABLE master_ai_message');
    }
}
