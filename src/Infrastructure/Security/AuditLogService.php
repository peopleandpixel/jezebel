<?php

namespace Jezebel\Infrastructure\Security;

use PDO;

class AuditLogService
{
    public function __construct(private PDO $db)
    {
    }

    public function log(
        string $action,
        ?string $entityType = null,
        ?string $entityId = null,
        ?array $oldData = null,
        ?array $newData = null
    ): void {
        $userId = $_SESSION['user']['id'] ?? null;
        $username = $_SESSION['user']['username'] ?? null;
        $ipAddress = $_SERVER['REMOTE_ADDR'] ?? null;

        $stmt = $this->db->prepare("
            INSERT INTO audit_log (user_id, username, action, entity_type, entity_id, old_data, new_data, ip_address)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)
        ");

        $stmt->execute([
            $userId,
            $username,
            $action,
            $entityType,
            $entityId,
            $oldData ? json_encode($oldData) : null,
            $newData ? json_encode($newData) : null,
            $ipAddress
        ]);
    }

    public function getLogs(int $limit = 100, int $offset = 0): array
    {
        $stmt = $this->db->prepare("
            SELECT * FROM audit_log 
            ORDER BY datetime(created_at) DESC, id DESC
            LIMIT ? OFFSET ?
        ");
        $stmt->execute([$limit, $offset]);
        return $stmt->fetchAll();
    }

    public function countLogs(): int
    {
        return (int)$this->db->query("SELECT COUNT(*) FROM audit_log")->fetchColumn();
    }
}
