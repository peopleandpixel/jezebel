<?php

namespace Jezebel\Core\Queue;

use PDO;

class QueueService
{
    public function __construct(
        private PDO $db
    ) {}

    public function addTask(string $type, array $payload = []): int
    {
        $stmt = $this->db->prepare("
            INSERT INTO tasks (type, payload, status, created_at)
            VALUES (?, ?, 'pending', CURRENT_TIMESTAMP)
        ");
        $stmt->execute([$type, json_encode($payload)]);
        return (int)$this->db->lastInsertId();
    }

    public function getNextTask(): ?array
    {
        $stmt = $this->db->query("
            SELECT * FROM tasks 
            WHERE status = 'pending' 
            ORDER BY created_at ASC 
            LIMIT 1
        ");
        $task = $stmt->fetch(PDO::FETCH_ASSOC);
        return $task ?: null;
    }

    public function updateTaskStatus(int $id, string $status, ?string $result = null, ?string $error = null, int $progress = 0): void
    {
        $sql = "UPDATE tasks SET status = ?, progress = ?";
        $params = [$status, $progress];

        if ($status === 'running' && $progress === 0) {
            $sql .= ", started_at = CURRENT_TIMESTAMP";
        }

        if ($status === 'completed' || $status === 'failed') {
            $sql .= ", completed_at = CURRENT_TIMESTAMP";
        }

        if ($result !== null) {
            $sql .= ", result = ?";
            $params[] = $result;
        }

        if ($error !== null) {
            $sql .= ", error = ?";
            $params[] = $error;
        }

        $sql .= " WHERE id = ?";
        $params[] = $id;

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
    }

    public function getTaskStatus(int $id): ?array
    {
        $stmt = $this->db->prepare("SELECT * FROM tasks WHERE id = ?");
        $stmt->execute([$id]);
        $task = $stmt->fetch(PDO::FETCH_ASSOC);
        return $task ?: null;
    }

    public function getRecentTasks(int $limit = 5): array
    {
        $stmt = $this->db->prepare("SELECT * FROM tasks ORDER BY created_at DESC LIMIT ?");
        $stmt->execute([$limit]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
