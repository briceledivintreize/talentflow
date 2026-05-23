<?php
// src/Services/AuditLogger.php

namespace App\Services;

use App\Core\Database;

class AuditLogger
{
    private static Database $db;

    private static function db(): Database
    {
        return self::$db ??= Database::getInstance();
    }

    /**
     * Enregistre une action d'audit.
     *
     * @param string     $action    ex: 'user.delete', 'settings.update'
     * @param string     $entity    ex: 'User', 'Setting', 'Page'
     * @param int|null   $entityId
     * @param array|null $oldValues Données avant modification
     * @param array|null $newValues Données après modification
     */
    public static function log(
        string $action,
        string $entity = '',
        ?int $entityId = null,
        ?array $oldValues = null,
        ?array $newValues = null
    ): void {
        $userId   = $_SESSION['admin_id'] ?? $_SESSION['user_id'] ?? null;
        $userType = isset($_SESSION['admin_id']) ? 'admin' : 'public';

        self::db()->insert('audit_logs', [
            'user_id'    => $userId,
            'user_type'  => $userType,
            'action'     => $action,
            'entity'     => $entity ?: null,
            'entity_id'  => $entityId,
            'old_values' => $oldValues ? json_encode($oldValues, JSON_UNESCAPED_UNICODE) : null,
            'new_values' => $newValues ? json_encode($newValues, JSON_UNESCAPED_UNICODE) : null,
            'ip'         => self::getIp(),
            'user_agent' => substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 500),
        ]);
    }

    public static function getIp(): string
    {
        foreach (['HTTP_CF_CONNECTING_IP','HTTP_X_FORWARDED_FOR','REMOTE_ADDR'] as $key) {
            if (!empty($_SERVER[$key])) {
                return explode(',', $_SERVER[$key])[0];
            }
        }
        return '0.0.0.0';
    }

    /**
     * Purge les logs plus anciens que $days jours.
     */
    public static function purge(int $days): int
    {
        $stmt = self::db()->query(
            "DELETE FROM audit_logs WHERE created_at < DATE_SUB(NOW(), INTERVAL ? DAY)",
            [$days]
        );
        return $stmt->rowCount();
    }

    /**
     * Récupère les logs avec filtres et pagination.
     */
    public static function fetch(array $filters = [], int $page = 1, int $perPage = 50): array
    {
        $where  = ['1=1'];
        $params = [];

        if (!empty($filters['user_id'])) {
            $where[]  = 'al.user_id = ?';
            $params[] = $filters['user_id'];
        }
        if (!empty($filters['action'])) {
            $where[]  = 'al.action LIKE ?';
            $params[] = '%' . $filters['action'] . '%';
        }
        if (!empty($filters['entity'])) {
            $where[]  = 'al.entity = ?';
            $params[] = $filters['entity'];
        }
        if (!empty($filters['date_from'])) {
            $where[]  = 'al.created_at >= ?';
            $params[] = $filters['date_from'] . ' 00:00:00';
        }
        if (!empty($filters['date_to'])) {
            $where[]  = 'al.created_at <= ?';
            $params[] = $filters['date_to'] . ' 23:59:59';
        }

        $sql = "SELECT al.*, a.full_name AS admin_name, a.email AS admin_email
                FROM audit_logs al
                LEFT JOIN admin_users a ON a.id = al.user_id AND al.user_type = 'admin'
                WHERE " . implode(' AND ', $where) . "
                ORDER BY al.created_at DESC";

        return self::db()->paginate($sql, $params, $page, $perPage);
    }
}
