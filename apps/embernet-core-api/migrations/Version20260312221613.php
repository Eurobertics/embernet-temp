<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20260312221613 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE ai_analysis_result (id BINARY(16) NOT NULL, created_at DATETIME NOT NULL, sensor_identifier VARCHAR(128) NOT NULL, sensor_type VARCHAR(50) NOT NULL, analysis_period_from DATETIME NOT NULL, analysis_period_to DATETIME NOT NULL, status VARCHAR(50) NOT NULL, summary LONGTEXT NOT NULL, findings LONGTEXT NOT NULL, anomalies LONGTEXT NOT NULL, recommendation LONGTEXT DEFAULT NULL, model_used VARCHAR(255) NOT NULL, confidence DOUBLE PRECISION DEFAULT NULL, PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE raw_sensor_data (id BINARY(16) NOT NULL, created_at DATETIME NOT NULL, sensor_identifier VARCHAR(255) NOT NULL, data LONGTEXT NOT NULL, sensor_type VARCHAR(50) NOT NULL, is_processed TINYINT NOT NULL, PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE sensor_analysis_state (id BINARY(16) NOT NULL, sensor_identifier VARCHAR(128) NOT NULL, last_analysis_at DATETIME DEFAULT NULL, unanalysed_points_count INT NOT NULL, next_analyses_due_at DATETIME NOT NULL, UNIQUE INDEX UNIQ_B8372EA81A8A2D2D (sensor_identifier), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE sensor_data_point (id BINARY(16) NOT NULL, created_at DATETIME NOT NULL, measured_at DATETIME NOT NULL, sensor_identifier VARCHAR(255) NOT NULL, sensor_type VARCHAR(50) NOT NULL, value DOUBLE PRECISION NOT NULL, unit VARCHAR(50) NOT NULL, raw_data_ref BINARY(16) NOT NULL, ai_analysed_at DATETIME DEFAULT NULL, PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE sensor_source (id BINARY(16) NOT NULL, identifier VARCHAR(128) NOT NULL, name VARCHAR(255) NOT NULL, sensor_type VARCHAR(50) NOT NULL, enabled TINYINT NOT NULL, endpoint_url VARCHAR(2048) NOT NULL, confirm_url VARCHAR(2048) DEFAULT NULL, auth_token VARCHAR(512) NOT NULL, interval_seconds INT NOT NULL, next_run_at DATETIME DEFAULT NULL, last_success_at DATETIME DEFAULT NULL, created_at DATETIME NOT NULL, updated_at DATETIME NOT NULL, analysis_interval_seconds INT DEFAULT NULL, UNIQUE INDEX UNIQ_F11D5163772E836A (identifier), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE messenger_messages (id BIGINT AUTO_INCREMENT NOT NULL, body LONGTEXT NOT NULL, headers LONGTEXT NOT NULL, queue_name VARCHAR(190) NOT NULL, created_at DATETIME NOT NULL, available_at DATETIME NOT NULL, delivered_at DATETIME DEFAULT NULL, INDEX IDX_75EA56E0FB7336F0E3BD61CE16BA31DBBF396750 (queue_name, available_at, delivered_at, id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('DROP TABLE ai_analysis_result');
        $this->addSql('DROP TABLE raw_sensor_data');
        $this->addSql('DROP TABLE sensor_analysis_state');
        $this->addSql('DROP TABLE sensor_data_point');
        $this->addSql('DROP TABLE sensor_source');
        $this->addSql('DROP TABLE messenger_messages');
    }
}
