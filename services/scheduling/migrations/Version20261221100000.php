<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Аудит (п. 6 ТЗ): кто и когда создал и изменил запись, и журнал изменений.
 * Всё пишут триггеры, поэтому учитываются и изменения через ORM, и прямой SQL.
 */
final class Version20261221100000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Аудит изменений';
    }

    public function up(Schema $schema): void
    {
        $this->addSql(<<<'SQL'
CREATE TABLE audit_log (id UUID NOT NULL DEFAULT gen_random_uuid(), entity_type VARCHAR(32) NOT NULL, entity_id UUID NOT NULL, action VARCHAR(6) NOT NULL, actor VARCHAR(64) NOT NULL, changed_at TIMESTAMP(6) WITH TIME ZONE NOT NULL DEFAULT clock_timestamp(), changes JSONB NOT NULL, PRIMARY KEY (id))
SQL);
        $this->addSql(<<<'SQL'
CREATE INDEX idx_audit_entity ON audit_log (entity_type, entity_id, changed_at)
SQL);
        $this->addSql(<<<'SQL'
CREATE INDEX idx_audit_type_time ON audit_log (entity_type, changed_at)
SQL);
        $this->addSql(<<<'SQL'
CREATE FUNCTION audit_enabled() RETURNS boolean LANGUAGE sql STABLE AS $$
SELECT coalesce(current_setting('audit.enabled', true), '') <> 'off' $$
SQL);
        $this->addSql(<<<'SQL'
CREATE FUNCTION audit_actor() RETURNS varchar LANGUAGE sql STABLE AS $$
SELECT CASE WHEN current_setting('audit.as_system', true) = 'on' THEN 'system'
    ELSE coalesce(nullif(current_setting('audit.actor', true), ''), 'system') END $$
SQL);
        $this->addSql(<<<'SQL'
CREATE FUNCTION audit_stamp() RETURNS trigger LANGUAGE plpgsql AS $$
BEGIN
    IF NOT audit_enabled() THEN RETURN NEW; END IF;
    IF TG_OP = 'INSERT' THEN
        NEW.created_by := audit_actor();
        NEW.created_at := coalesce(NEW.created_at, now());
        NEW.updated_by := NEW.created_by;
        NEW.updated_at := NEW.created_at;
    ELSE
        NEW.created_by := OLD.created_by;
        NEW.created_at := OLD.created_at;
        NEW.updated_by := audit_actor();
        NEW.updated_at := now();
    END IF;
    RETURN NEW;
END $$
SQL);
        $this->addSql(<<<'SQL'
CREATE FUNCTION audit_write() RETURNS trigger LANGUAGE plpgsql AS $$
DECLARE
    before jsonb := '{}';
    after jsonb := '{}';
    diff jsonb;
    record_id uuid;
BEGIN
    IF NOT audit_enabled() THEN RETURN NULL; END IF;
    IF TG_OP <> 'INSERT' THEN before := to_jsonb(OLD) - ARRAY['created_by','updated_by','created_at','updated_at']; record_id := OLD.id; END IF;
    IF TG_OP <> 'DELETE' THEN after := to_jsonb(NEW) - ARRAY['created_by','updated_by','created_at','updated_at']; record_id := NEW.id; END IF;
    SELECT jsonb_object_agg(key, jsonb_build_object('old', before -> key, 'new', after -> key)) INTO diff
    FROM jsonb_object_keys(before || after) AS key
    WHERE (before -> key) IS DISTINCT FROM (after -> key);
    IF diff IS NOT NULL THEN
        INSERT INTO audit_log (entity_type, entity_id, action, actor, changes)
        VALUES (TG_ARGV[0], record_id,
            CASE TG_OP WHEN 'INSERT' THEN 'create' WHEN 'UPDATE' THEN 'update' ELSE 'delete' END,
            audit_actor(), diff);
    END IF;
    RETURN NULL;
END $$
SQL);
        $this->addSql(<<<'SQL'
ALTER TABLE hall ADD created_by VARCHAR(64) NOT NULL DEFAULT 'system'
SQL);
        $this->addSql(<<<'SQL'
ALTER TABLE hall ADD updated_by VARCHAR(64) NOT NULL DEFAULT 'system'
SQL);
        $this->addSql(<<<'SQL'
ALTER TABLE hall ADD created_at TIMESTAMP(0) WITH TIME ZONE NOT NULL DEFAULT now()
SQL);
        $this->addSql(<<<'SQL'
ALTER TABLE hall ADD updated_at TIMESTAMP(0) WITH TIME ZONE NOT NULL DEFAULT now()
SQL);
        $this->addSql(<<<'SQL'
CREATE TRIGGER audit_stamp BEFORE INSERT OR UPDATE ON hall FOR EACH ROW EXECUTE FUNCTION audit_stamp()
SQL);
        $this->addSql(<<<'SQL'
CREATE TRIGGER audit_write AFTER INSERT OR UPDATE OR DELETE ON hall FOR EACH ROW EXECUTE FUNCTION audit_write('hall')
SQL);
        $this->addSql(<<<'SQL'
ALTER TABLE cinema_session ADD created_by VARCHAR(64) NOT NULL DEFAULT 'system'
SQL);
        $this->addSql(<<<'SQL'
ALTER TABLE cinema_session ADD updated_by VARCHAR(64) NOT NULL DEFAULT 'system'
SQL);
        $this->addSql(<<<'SQL'
ALTER TABLE cinema_session ADD created_at TIMESTAMP(0) WITH TIME ZONE NOT NULL DEFAULT now()
SQL);
        $this->addSql(<<<'SQL'
ALTER TABLE cinema_session ADD updated_at TIMESTAMP(0) WITH TIME ZONE NOT NULL DEFAULT now()
SQL);
        $this->addSql(<<<'SQL'
CREATE TRIGGER audit_stamp BEFORE INSERT OR UPDATE ON cinema_session FOR EACH ROW EXECUTE FUNCTION audit_stamp()
SQL);
        $this->addSql(<<<'SQL'
CREATE TRIGGER audit_write AFTER INSERT OR UPDATE OR DELETE ON cinema_session FOR EACH ROW EXECUTE FUNCTION audit_write('session')
SQL);
    }

    public function down(Schema $schema): void
    {
        $this->addSql(<<<'SQL'
DROP TRIGGER audit_stamp ON cinema_session
SQL);
        $this->addSql(<<<'SQL'
DROP TRIGGER audit_write ON cinema_session
SQL);
        $this->addSql(<<<'SQL'
DROP TRIGGER audit_stamp ON hall
SQL);
        $this->addSql(<<<'SQL'
DROP TRIGGER audit_write ON hall
SQL);
        $this->addSql(<<<'SQL'
ALTER TABLE hall DROP created_by
SQL);
        $this->addSql(<<<'SQL'
ALTER TABLE hall DROP updated_by
SQL);
        $this->addSql(<<<'SQL'
ALTER TABLE hall DROP created_at
SQL);
        $this->addSql(<<<'SQL'
ALTER TABLE hall DROP updated_at
SQL);
        $this->addSql(<<<'SQL'
ALTER TABLE cinema_session DROP created_by
SQL);
        $this->addSql(<<<'SQL'
ALTER TABLE cinema_session DROP updated_by
SQL);
        $this->addSql(<<<'SQL'
ALTER TABLE cinema_session DROP created_at
SQL);
        $this->addSql(<<<'SQL'
ALTER TABLE cinema_session DROP updated_at
SQL);
        $this->addSql(<<<'SQL'
DROP TABLE audit_log
SQL);
        $this->addSql(<<<'SQL'
DROP FUNCTION audit_write()
SQL);
        $this->addSql(<<<'SQL'
DROP FUNCTION audit_stamp()
SQL);
        $this->addSql(<<<'SQL'
DROP FUNCTION audit_actor()
SQL);
        $this->addSql(<<<'SQL'
DROP FUNCTION audit_enabled()
SQL);
    }
}
