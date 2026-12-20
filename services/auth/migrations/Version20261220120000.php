<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261220120000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Пользователи с логином, хешем пароля и ролью';
    }

    public function up(Schema $schema): void
    {
        // Правило сравнения строк без учёта регистра и с русским алфавитным порядком.
        // Doctrine правила сравнения не создаёт, поэтому строка добавлена вручную.
        $this->addSql("CREATE COLLATION case_insensitive (provider = icu, locale = 'und-u-ks-level2', deterministic = false)");

        // user — зарезервированное слово PostgreSQL, поэтому таблица называется app_user.
        $this->addSql('CREATE TABLE app_user (id UUID NOT NULL, login VARCHAR(100) NOT NULL COLLATE "case_insensitive", password_hash VARCHAR(255) NOT NULL, role VARCHAR(255) NOT NULL, PRIMARY KEY (id))');
        $this->addSql('CREATE UNIQUE INDEX uniq_app_user_login ON app_user (login)');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE app_user');
        $this->addSql('DROP COLLATION case_insensitive');
    }
}
