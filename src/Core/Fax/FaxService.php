<?php

namespace Jezebel\Core\Fax;

use PDO;

class FaxService
{
    public function __construct(private PDO $pdo) {}

    public function getAll(?int $tenantId = null): array
    {
        $sql = 'SELECT * FROM fax_destinations';
        $params = [];
        if ($tenantId !== null) {
            $sql .= ' WHERE tenant_id = :tenant_id OR tenant_id IS NULL';
            $params['tenant_id'] = $tenantId;
        }
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function save(array $data, ?int $tenantId = null): void
    {
        $stmt = $this->pdo->prepare('INSERT INTO fax_destinations (extension, email, tenant_id) VALUES (:extension, :email, :tenant_id) 
            ON CONFLICT(extension) DO UPDATE SET email = :email');
        $stmt->execute([
            'extension' => $data['extension'],
            'email' => $data['email'],
            'tenant_id' => $tenantId
        ]);
    }

    public function findByExtension(string $extension): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM fax_destinations WHERE extension = :extension');
        $stmt->execute(['extension' => $extension]);
        $data = $stmt->fetch();
        return $data ?: null;
    }
}
