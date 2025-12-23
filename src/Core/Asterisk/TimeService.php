<?php

namespace Jezebel\Core\Asterisk;

use PDO;

class TimeService
{
    public function __construct(private PDO $pdo)
    {
    }

    // Time Groups
    public function getAllTimeGroups(?int $tenantId = null): array
    {
        $sql = 'SELECT * FROM time_groups';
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

    public function findTimeGroupById(int $id, ?int $tenantId = null): ?array
    {
        $sql = 'SELECT * FROM time_groups WHERE id = :id';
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

    public function saveTimeGroup(array $data, ?int $tenantId = null): int
    {
        if (isset($data['id']) && !empty($data['id'])) {
            $stmt = $this->pdo->prepare('UPDATE time_groups SET name = :name, description = :description, time_definitions = :time_definitions WHERE id = :id');
            $stmt->execute([
                'id' => $data['id'],
                'name' => $data['name'],
                'description' => $data['description'],
                'time_definitions' => $data['time_definitions']
            ]);
            return (int)$data['id'];
        } else {
            $stmt = $this->pdo->prepare('INSERT INTO time_groups (name, description, time_definitions, tenant_id) VALUES (:name, :description, :time_definitions, :tenant_id)');
            $stmt->execute([
                'name' => $data['name'],
                'description' => $data['description'],
                'time_definitions' => $data['time_definitions'],
                'tenant_id' => $tenantId
            ]);
            return (int)$this->pdo->lastInsertId();
        }
    }

    public function deleteTimeGroup(int $id, ?int $tenantId = null): void
    {
        $sql = 'DELETE FROM time_groups WHERE id = :id';
        $params = ['id' => $id];
        if ($tenantId !== null) {
            $sql .= ' AND tenant_id = :tenant_id';
            $params['tenant_id'] = $tenantId;
        }
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
    }

    // Time Conditions
    public function getAllTimeConditions(?int $tenantId = null): array
    {
        $sql = 'SELECT tc.*, tg.name as time_group_name FROM time_conditions tc JOIN time_groups tg ON tc.time_group_id = tg.id';
        $params = [];
        if ($tenantId !== null) {
            $sql .= ' WHERE tc.tenant_id = :tenant_id OR tc.tenant_id IS NULL';
            $params['tenant_id'] = $tenantId;
        }
        $sql .= ' ORDER BY tc.name ASC';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function findTimeConditionById(int $id, ?int $tenantId = null): ?array
    {
        $sql = 'SELECT * FROM time_conditions WHERE id = :id';
        $params = ['id' => $id];
        if ($tenantId !== null) {
            $sql .= ' AND (tenant_id = :tenant_id OR tenant_id IS NULL)';
            $params['tenant_id'] = $tenantId;
        }
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        $condition = $stmt->fetch();
        return $condition ?: null;
    }

    public function saveTimeCondition(array $data, ?int $tenantId = null): int
    {
        if (isset($data['id']) && !empty($data['id'])) {
            $stmt = $this->pdo->prepare('UPDATE time_conditions SET name = :name, time_group_id = :time_group_id, destination_match = :destination_match, destination_no_match = :destination_no_match WHERE id = :id');
            $stmt->execute([
                'id' => $data['id'],
                'name' => $data['name'],
                'time_group_id' => $data['time_group_id'],
                'destination_match' => $data['destination_match'],
                'destination_no_match' => $data['destination_no_match']
            ]);
            return (int)$data['id'];
        } else {
            $stmt = $this->pdo->prepare('INSERT INTO time_conditions (name, time_group_id, destination_match, destination_no_match, tenant_id) VALUES (:name, :time_group_id, :destination_match, :destination_no_match, :tenant_id)');
            $stmt->execute([
                'name' => $data['name'],
                'time_group_id' => $data['time_group_id'],
                'destination_match' => $data['destination_match'],
                'destination_no_match' => $data['destination_no_match'],
                'tenant_id' => $tenantId
            ]);
            return (int)$this->pdo->lastInsertId();
        }
    }

    public function deleteTimeCondition(int $id, ?int $tenantId = null): void
    {
        $sql = 'DELETE FROM time_conditions WHERE id = :id';
        $params = ['id' => $id];
        if ($tenantId !== null) {
            $sql .= ' AND tenant_id = :tenant_id';
            $params['tenant_id'] = $tenantId;
        }
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
    }
}
