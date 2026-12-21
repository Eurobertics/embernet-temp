<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20260425000000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add ember_scheduled_task table';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE ember_scheduled_task (
            id BINARY(16) NOT NULL COMMENT \'(DC2Type:uuid)\',
            name VARCHAR(255) NOT NULL,
            description LONGTEXT DEFAULT NULL,
            cron_expression VARCHAR(100) NOT NULL,
            execute_prompt LONGTEXT NOT NULL,
            conversation_title_prefix VARCHAR(255) DEFAULT NULL,
            is_active TINYINT(1) NOT NULL DEFAULT 1,
            last_run_at DATETIME DEFAULT NULL COMMENT \'(DC2Type:datetime_immutable)\',
            next_run_at DATETIME DEFAULT NULL COMMENT \'(DC2Type:datetime_immutable)\',
            created_at DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\',
            updated_at DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\',
            PRIMARY KEY(id)
        ) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE ember_scheduled_task');
    }
}
