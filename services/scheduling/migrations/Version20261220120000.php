<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261220120000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Залы и сеансы кинотеатра';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE hall (id UUID NOT NULL, name VARCHAR(100) NOT NULL, status VARCHAR(8) NOT NULL, rows JSON NOT NULL, PRIMARY KEY(id))');
        $this->addSql('CREATE TABLE cinema_session (id UUID NOT NULL, film_id UUID NOT NULL, hall_id UUID NOT NULL, starts_at TIMESTAMP(0) WITH TIME ZONE NOT NULL, ends_at TIMESTAMP(0) WITH TIME ZONE NOT NULL, price INT NOT NULL, PRIMARY KEY(id), CONSTRAINT FK_SESSION_HALL FOREIGN KEY (hall_id) REFERENCES hall (id) ON DELETE RESTRICT)');
        $this->addSql('CREATE INDEX IDX_SESSION_STARTS_AT ON cinema_session (starts_at)');
        $this->addSql('CREATE INDEX IDX_SESSION_HALL_TIME ON cinema_session (hall_id, starts_at, ends_at)');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE cinema_session');
        $this->addSql('DROP TABLE hall');
    }
}
