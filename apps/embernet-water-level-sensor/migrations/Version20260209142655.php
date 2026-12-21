<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20260209142655 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE zistern_data ADD COLUMN was_reboot INTEGER NOT NULL');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TEMPORARY TABLE __temp__zistern_data AS SELECT id, created_at, rangesensor, tempsensor, is_transmitted FROM zistern_data');
        $this->addSql('DROP TABLE zistern_data');
        $this->addSql('CREATE TABLE zistern_data (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, created_at DATETIME NOT NULL, rangesensor INTEGER NOT NULL, tempsensor INTEGER NOT NULL, is_transmitted BOOLEAN NOT NULL)');
        $this->addSql('INSERT INTO zistern_data (id, created_at, rangesensor, tempsensor, is_transmitted) SELECT id, created_at, rangesensor, tempsensor, is_transmitted FROM __temp__zistern_data');
        $this->addSql('DROP TABLE __temp__zistern_data');
    }
}
