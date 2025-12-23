<?php

namespace Jezebel\Core\Asterisk;

use PDO;

class BlacklistService
{
    public function __construct(private PDO $pdo)
    {
    }

    public function getAll(?int $tenantId = null): array
    {
        $sql = 'SELECT * FROM blacklist';
        $params = [];
        if ($tenantId !== null) {
            $sql .= ' WHERE tenant_id = :tenant_id OR tenant_id IS NULL';
            $params['tenant_id'] = $tenantId;
        }
        $sql .= ' ORDER BY number ASC';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function findById(int $id, ?int $tenantId = null): ?array
    {
        $sql = 'SELECT * FROM blacklist WHERE id = :id';
        $params = ['id' => $id];
        if ($tenantId !== null) {
            $sql .= ' AND (tenant_id = :tenant_id OR tenant_id IS NULL)';
            $params['tenant_id'] = $tenantId;
        }
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        $entry = $stmt->fetch();
        return $entry ?: null;
    }

    public function save(array $data, ?int $tenantId = null): int
    {
        if (isset($data['id']) && !empty($data['id'])) {
            $stmt = $this->pdo->prepare('UPDATE blacklist SET number = :number, description = :description WHERE id = :id');
            $stmt->execute([
                'id' => $data['id'],
                'number' => $data['number'],
                'description' => $data['description']
            ]);
            return (int)$data['id'];
        } else {
            $stmt = $this->pdo->prepare('INSERT INTO blacklist (number, description, tenant_id) VALUES (:number, :description, :tenant_id)');
            $stmt->execute([
                'number' => $data['number'],
                'description' => $data['description'],
                'tenant_id' => $tenantId
            ]);
            return (int)$this->pdo->lastInsertId();
        }
    }

    public function delete(int $id, ?int $tenantId = null): void
    {
        $sql = 'DELETE FROM blacklist WHERE id = :id';
        $params = ['id' => $id];
        if ($tenantId !== null) {
            $sql .= ' AND tenant_id = :tenant_id';
            $params['tenant_id'] = $tenantId;
        }
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
    }
}
