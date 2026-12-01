<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261127133411 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE activities DROP goal');
        $this->addSql('ALTER TABLE goals ALTER activity_id DROP NOT NULL');
        $this->addSql('ALTER TABLE goals ADD CONSTRAINT FK_C7241E2F81C06096 FOREIGN KEY (activity_id) REFERENCES activities (id)');
        $this->addSql('CREATE INDEX IDX_C7241E2F81C06096 ON goals (activity_id)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE activities ADD goal INT DEFAULT 0 NOT NULL');
        $this->addSql('ALTER TABLE goals DROP CONSTRAINT FK_C7241E2F81C06096');
        $this->addSql('DROP INDEX IDX_C7241E2F81C06096');
        $this->addSql('ALTER TABLE goals ALTER activity_id SET NOT NULL');
    }
}
