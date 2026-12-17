<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Align DB constraints with non-nullable entity associations.
 */
final class Version20261217123300 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Restore goals.activity_id NOT NULL; add missing FKs for categories, activities, records';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE goals ALTER activity_id SET NOT NULL');

        $this->addSql('ALTER TABLE categories ADD CONSTRAINT FK_3AF34668A76ED395 FOREIGN KEY (user_id) REFERENCES "users" (id) NOT DEFERRABLE INITIALLY IMMEDIATE');
        $this->addSql('CREATE INDEX IDX_3AF34668A76ED395 ON categories (user_id)');

        $this->addSql('ALTER TABLE activities ADD CONSTRAINT FK_B5F322B12469DE2 FOREIGN KEY (category_id) REFERENCES categories (id) NOT DEFERRABLE INITIALLY IMMEDIATE');
        $this->addSql('CREATE INDEX IDX_B5F322B12469DE2 ON activities (category_id)');

        $this->addSql('ALTER TABLE records ADD CONSTRAINT FK_9C9A346681C06096 FOREIGN KEY (activity_id) REFERENCES activities (id) NOT DEFERRABLE INITIALLY IMMEDIATE');
        $this->addSql('CREATE INDEX IDX_9C9A346681C06096 ON records (activity_id)');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE records DROP CONSTRAINT FK_9C9A346681C06096');
        $this->addSql('DROP INDEX IDX_9C9A346681C06096');

        $this->addSql('ALTER TABLE activities DROP CONSTRAINT FK_B5F322B12469DE2');
        $this->addSql('DROP INDEX IDX_B5F322B12469DE2');

        $this->addSql('ALTER TABLE categories DROP CONSTRAINT FK_3AF34668A76ED395');
        $this->addSql('DROP INDEX IDX_3AF34668A76ED395');

        $this->addSql('ALTER TABLE goals ALTER activity_id DROP NOT NULL');
    }
}
