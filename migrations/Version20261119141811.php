<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261119141811 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE goals ADD period INT NOT NULL DEFAULT 0');
        $this->addSql('ALTER TABLE goals ALTER period DROP DEFAULT;');
        
        $this->addSql('
            INSERT INTO goals ("value", activity_id, created_at, updated_at, period)
            SELECT 0, a.id, a.created_at, a.updated_at, p.period
            FROM activities a
            CROSS JOIN generate_series(1, 4) AS p(period)
        ');
        $this->addSql('
            UPDATE goals AS g
            SET "value" = a.goal
            FROM activities AS a
            WHERE g.period = 1
            AND g.activity_id = a.id
        ');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE goals DROP period');
    }
}
