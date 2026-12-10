<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261208190000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Брони и билеты';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE booking (id UUID NOT NULL, code VARCHAR(6) NOT NULL, session_id UUID NOT NULL, user_id UUID NOT NULL, status VARCHAR(16) NOT NULL, expires_at TIMESTAMP(0) WITH TIME ZONE DEFAULT NULL, total_price INT NOT NULL, created_at TIMESTAMP(0) WITH TIME ZONE NOT NULL, PRIMARY KEY (id))');
        $this->addSql('CREATE UNIQUE INDEX uniq_booking_code ON booking (code)');
        $this->addSql('CREATE INDEX idx_booking_session ON booking (session_id)');

        $this->addSql('CREATE TABLE ticket (id UUID NOT NULL, booking_id UUID NOT NULL, session_id UUID NOT NULL, seat_row INT NOT NULL, seat_number INT NOT NULL, price INT NOT NULL, released BOOLEAN NOT NULL, PRIMARY KEY (id))');
        $this->addSql('CREATE INDEX IDX_97A0ADA33301C60 ON ticket (booking_id)');
        // Защита от двойной продажи: одно действующее место на сеансе.
        $this->addSql('CREATE UNIQUE INDEX uniq_ticket_active_seat ON ticket (session_id, seat_row, seat_number) WHERE (released = false)');
        $this->addSql('ALTER TABLE ticket ADD CONSTRAINT FK_97A0ADA33301C60 FOREIGN KEY (booking_id) REFERENCES booking (id) NOT DEFERRABLE');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE ticket');
        $this->addSql('DROP TABLE booking');
    }
}
