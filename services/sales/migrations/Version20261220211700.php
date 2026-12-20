<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261220211700 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Индекс для списка броней пользователя';
    }

    public function up(Schema $schema): void
    {
        // Список броней зрителя: отбор по user_id, новые сверху.
        $this->addSql('CREATE INDEX idx_booking_user ON booking (user_id, created_at)');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP INDEX idx_booking_user');
    }
}
