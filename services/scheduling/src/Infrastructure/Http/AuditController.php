<?php

declare(strict_types=1);

namespace App\Infrastructure\Http;

use App\Domain\Hall\HallNotFound;
use App\Domain\Session\SessionNotFound;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\ParameterType;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Uid\Uuid;

/**
 * Журнал изменений (п. 6 ТЗ). Доступен только администратору.
 */
#[Route('/api/v1/audit', name: 'audit_')]
final readonly class AuditController
{
    /** Тип в адресе → таблица. */
    private const array TABLES = ['hall' => 'hall', 'session' => 'cinema_session'];

    public function __construct(
        private Connection $connection,
        private CurrentUser $currentUser,
    ) {
    }

    #[Route('/{type}', name: 'journal', requirements: ['type' => 'hall|session'], methods: ['GET'])]
    public function journal(string $type, Request $request): Response
    {
        $this->currentUser->requireRole($request, 'admin');
        $limit = filter_var($request->query->get('limit', '50'), \FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 200]]);
        $offset = filter_var($request->query->get('offset', '0'), \FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]);
        if ($limit === false || $offset === false) {
            throw new ValidationFailed('limit must be from 1 to 200, offset must not be negative');
        }

        $rows = $this->connection->fetchAllAssociative(
            'SELECT * FROM audit_log WHERE entity_type = ? ORDER BY changed_at DESC, id LIMIT ? OFFSET ?',
            [$type, $limit, $offset],
            [ParameterType::STRING, ParameterType::INTEGER, ParameterType::INTEGER],
        );

        return new ApiJsonResponse(['items' => array_map(self::entry(...), $rows)]);
    }

    #[Route('/{type}/{id}', name: 'record', requirements: ['type' => 'hall|session'], methods: ['GET'])]
    public function record(string $type, string $id, Request $request): Response
    {
        $this->currentUser->requireRole($request, 'admin');
        $record = Uuid::isValid($id) ? $this->connection->fetchAssociative(
            sprintf('SELECT created_by, created_at, updated_by, updated_at FROM %s WHERE id = ?', self::TABLES[$type]),
            [$id],
        ) : false;
        if ($record === false) {
            throw self::notFound($type);
        }
        $rows = $this->connection->fetchAllAssociative(
            'SELECT * FROM audit_log WHERE entity_type = ? AND entity_id = ? ORDER BY changed_at, id',
            [$type, $id],
        );

        return new ApiJsonResponse([
            'createdBy' => $record['created_by'],
            'createdAt' => self::date($record['created_at']),
            'updatedBy' => $record['updated_by'],
            'updatedAt' => self::date($record['updated_at']),
            'history' => array_map(self::entry(...), $rows),
        ]);
    }

    private static function notFound(string $type): \Throwable
    {
        return $type === 'hall' ? new HallNotFound('Hall not found') : new SessionNotFound('Session not found');
    }

    /**
     * @param array<string, mixed> $row
     *
     * @return array<string, mixed>
     */
    private static function entry(array $row): array
    {
        return [
            'id' => $row['id'],
            'entityType' => $row['entity_type'],
            'entityId' => $row['entity_id'],
            'action' => $row['action'],
            'actor' => $row['actor'],
            'changedAt' => self::date($row['changed_at']),
            'changes' => json_decode($row['changes'], false, 512, \JSON_THROW_ON_ERROR),
        ];
    }

    private static function date(string $value): string
    {
        return (new \DateTimeImmutable($value))->setTimezone(new \DateTimeZone('UTC'))->format('Y-m-d\TH:i:s\Z');
    }
}
