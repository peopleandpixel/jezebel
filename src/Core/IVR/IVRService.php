<?php

namespace Jezebel\Core\IVR;

use PDO;

class IVRService
{
    public function __construct(private PDO $pdo)
    {
    }

    public function getAll(?int $tenantId = null): array
    {
        $sql = 'SELECT * FROM ivrs';
        $params = [];
        if ($tenantId !== null) {
            $sql .= ' WHERE tenant_id = :tenant_id OR tenant_id IS NULL';
            $params['tenant_id'] = $tenantId;
        }
        $sql .= ' ORDER BY name ASC';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function findById(int $id, ?int $tenantId = null): ?array
    {
        $sql = 'SELECT * FROM ivrs WHERE id = :id';
        $params = ['id' => $id];
        if ($tenantId !== null) {
            $sql .= ' AND (tenant_id = :tenant_id OR tenant_id IS NULL)';
            $params['tenant_id'] = $tenantId;
        }
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        $ivr = $stmt->fetch();
        return $ivr ?: null;
    }

    public function save(array $data, ?int $tenantId = null): int
    {
        if (isset($data['id']) && !empty($data['id'])) {
            $stmt = $this->pdo->prepare('UPDATE ivrs SET name = :name, description = :description, builder_data = :builder_data, is_enabled = :is_enabled WHERE id = :id');
            $stmt->execute([
                'id' => $data['id'],
                'name' => $data['name'],
                'description' => $data['description'],
                'builder_data' => $data['builder_data'],
                'is_enabled' => $data['is_enabled'] ? 1 : 0
            ]);
            return (int)$data['id'];
        } else {
            $stmt = $this->pdo->prepare('INSERT INTO ivrs (name, description, builder_data, is_enabled, tenant_id) VALUES (:name, :description, :builder_data, :is_enabled, :tenant_id)');
            $stmt->execute([
                'name' => $data['name'],
                'description' => $data['description'],
                'builder_data' => $data['builder_data'],
                'is_enabled' => $data['is_enabled'] ? 1 : 0,
                'tenant_id' => $tenantId
            ]);
            return (int)$this->pdo->lastInsertId();
        }
    }

    public function delete(int $id, ?int $tenantId = null): void
    {
        $sql = 'DELETE FROM ivrs WHERE id = :id';
        $params = ['id' => $id];
        if ($tenantId !== null) {
            $sql .= ' AND tenant_id = :tenant_id';
            $params['tenant_id'] = $tenantId;
        }
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
    }
}
