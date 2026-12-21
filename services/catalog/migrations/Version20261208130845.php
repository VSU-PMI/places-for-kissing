<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261208130845 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Фильмы, их жанры и участники';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE film (id UUID NOT NULL, title VARCHAR(255) NOT NULL COLLATE "case_insensitive", duration_minutes INT NOT NULL, description TEXT NOT NULL, age_rating VARCHAR(3) NOT NULL, status VARCHAR(11) NOT NULL, PRIMARY KEY (id))');

        $this->addSql('CREATE TABLE film_genre (film_id UUID NOT NULL, genre_id UUID NOT NULL, PRIMARY KEY (film_id, genre_id))');
        $this->addSql('CREATE INDEX IDX_1A3CCDA8567F5183 ON film_genre (film_id)');
        $this->addSql('CREATE INDEX IDX_1A3CCDA84296D31F ON film_genre (genre_id)');

        $this->addSql('CREATE TABLE film_person (role VARCHAR(8) NOT NULL, position INT NOT NULL, film_id UUID NOT NULL, person_id UUID NOT NULL, PRIMARY KEY (film_id, person_id, role))');
        $this->addSql('CREATE INDEX IDX_5F2EEC7C567F5183 ON film_person (film_id)');
        $this->addSql('CREATE INDEX IDX_5F2EEC7C217BBB47 ON film_person (person_id)');

        // Жанр и человека, указанных в фильме, база удалить не даст.
        $this->addSql('ALTER TABLE film_genre ADD CONSTRAINT FK_1A3CCDA8567F5183 FOREIGN KEY (film_id) REFERENCES film (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE film_genre ADD CONSTRAINT FK_1A3CCDA84296D31F FOREIGN KEY (genre_id) REFERENCES genre (id) ON DELETE RESTRICT NOT DEFERRABLE');
        $this->addSql('ALTER TABLE film_person ADD CONSTRAINT FK_5F2EEC7C567F5183 FOREIGN KEY (film_id) REFERENCES film (id) NOT DEFERRABLE');
        $this->addSql('ALTER TABLE film_person ADD CONSTRAINT FK_5F2EEC7C217BBB47 FOREIGN KEY (person_id) REFERENCES person (id) NOT DEFERRABLE');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE film_person');
        $this->addSql('DROP TABLE film_genre');
        $this->addSql('DROP TABLE film');
    }
}
