<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261206200705 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Справочник жанров';
    }

    public function up(Schema $schema): void
    {
        // Правило сравнения строк без учёта регистра и с русским алфавитным порядком.
        // Doctrine правила сравнения не создаёт, поэтому строка добавлена вручную.
        $this->addSql("CREATE COLLATION case_insensitive (provider = icu, locale = 'und-u-ks-level2', deterministic = false)");

        $this->addSql('CREATE TABLE genre (id UUID NOT NULL, name VARCHAR(100) NOT NULL COLLATE "case_insensitive", PRIMARY KEY (id))');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_835033F85E237E06 ON genre (name)');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE genre');
        $this->addSql('DROP COLLATION case_insensitive');
    }
}
