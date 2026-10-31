<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261029123507 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE post_category ADD parent_id BINARY(16) DEFAULT NULL');
        $this->addSql('ALTER TABLE post_category ADD CONSTRAINT FK_B9A19060727ACA70 FOREIGN KEY (parent_id) REFERENCES post_category (id) ON DELETE CASCADE');
        $this->addSql('CREATE INDEX IDX_B9A19060727ACA70 ON post_category (parent_id)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE post_category DROP FOREIGN KEY FK_B9A19060727ACA70');
        $this->addSql('DROP INDEX IDX_B9A19060727ACA70 ON post_category');
        $this->addSql('ALTER TABLE post_category DROP parent_id');
    }
}
