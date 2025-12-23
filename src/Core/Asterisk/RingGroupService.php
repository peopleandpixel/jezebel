<?php

namespace Jezebel\Core\Asterisk;

use PDO;

class RingGroupService
{
    public function __construct(private PDO $pdo)
    {
    }

    public function getAll(?int $tenantId = null): array
    {
        $sql = 'SELECT * FROM ring_groups';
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
        $sql = 'SELECT * FROM ring_groups WHERE id = :id';
        $params = ['id' => $id];
        if ($tenantId !== null) {
            $sql .= ' AND (tenant_id = :tenant_id OR tenant_id IS NULL)';
            $params['tenant_id'] = $tenantId;
        }
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        $group = $stmt->fetch();
        return $group ?: null;
    }

    public function save(array $data, ?int $tenantId = null): int
    {
        if (isset($data['id']) && !empty($data['id'])) {
            $stmt = $this->pdo->prepare('UPDATE ring_groups SET name = :name, extension = :extension, strategy = :strategy, members = :members, timeout = :timeout, description = :description WHERE id = :id');
            $stmt->execute([
                'id' => $data['id'],
                'name' => $data['name'],
                'extension' => $data['extension'],
                'strategy' => $data['strategy'],
                'members' => $data['members'],
                'timeout' => $data['timeout'],
                'description' => $data['description']
            ]);
            return (int)$data['id'];
        } else {
            $stmt = $this->pdo->prepare('INSERT INTO ring_groups (name, extension, strategy, members, timeout, description, tenant_id) VALUES (:name, :extension, :strategy, :members, :timeout, :description, :tenant_id)');
            $stmt->execute([
                'name' => $data['name'],
                'extension' => $data['extension'],
                'strategy' => $data['strategy'],
                'members' => $data['members'],
                'timeout' => $data['timeout'],
                'description' => $data['description'],
                'tenant_id' => $tenantId
            ]);
            return (int)$this->pdo->lastInsertId();
        }
    }

    public function delete(int $id, ?int $tenantId = null): void
    {
        $sql = 'DELETE FROM ring_groups WHERE id = :id';
        $params = ['id' => $id];
        if ($tenantId !== null) {
            $sql .= ' AND tenant_id = :tenant_id';
            $params['tenant_id'] = $tenantId;
        }
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
    }
}
