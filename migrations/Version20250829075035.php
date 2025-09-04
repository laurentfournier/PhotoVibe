<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20250829075035 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Create message table';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE IF NOT EXISTS `message` (
            `id` INT AUTO_INCREMENT NOT NULL,
            `conversation_id` VARCHAR(36) NOT NULL,
            `sender_email` VARCHAR(255) NOT NULL,
            `subject` VARCHAR(255) NOT NULL,
            `content` LONGTEXT NOT NULL,
            `created_at` DATETIME NOT NULL,
            `is_read` TINYINT(1) NOT NULL,
            `is_admin` TINYINT(1) NOT NULL,
            `attachments` LONGTEXT NOT NULL COMMENT "(DC2Type:json)",
            PRIMARY KEY(`id`)
        ) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE IF EXISTS `message`');
    }
}
