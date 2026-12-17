<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261217143000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add unique index on goals (activity_id, period)';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE UNIQUE INDEX uniq_goals_activity_period ON goals (activity_id, period)');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP INDEX uniq_goals_activity_period');
    }
}
