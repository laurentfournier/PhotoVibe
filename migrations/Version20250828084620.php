<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20250828084620 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add email verification fields to user';
    }

    public function up(Schema $schema): void
    {
        if ($this->connection->getDatabasePlatform()->getName() === 'sqlite') {
            $this->addSql('ALTER TABLE user ADD COLUMN is_verified TINYINT(1) DEFAULT 0 NOT NULL');
            $this->addSql('ALTER TABLE user ADD COLUMN verification_token VARCHAR(64) DEFAULT NULL');
        } else {
            $this->addSql('ALTER TABLE `user` ADD COLUMN IF NOT EXISTS `is_verified` TINYINT(1) DEFAULT 0 NOT NULL');
            $this->addSql('ALTER TABLE `user` ADD COLUMN IF NOT EXISTS `verification_token` VARCHAR(64) DEFAULT NULL');
        }
    }

    public function down(Schema $schema): void
    {
        if ($this->connection->getDatabasePlatform()->getName() !== 'sqlite') {
            $this->addSql('ALTER TABLE `user` DROP COLUMN IF EXISTS `is_verified`');
            $this->addSql('ALTER TABLE `user` DROP COLUMN IF EXISTS `verification_token`');
        }
    }
}
