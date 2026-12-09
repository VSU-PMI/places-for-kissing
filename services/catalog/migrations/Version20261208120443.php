<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261208120443 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Справочник людей';
    }

    public function up(Schema $schema): void
    {
        // Правило сравнения case_insensitive создано миграцией справочника жанров.
        $this->addSql('CREATE TABLE person (id UUID NOT NULL, name VARCHAR(255) NOT NULL COLLATE "case_insensitive", PRIMARY KEY (id))');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE person');
    }
}
