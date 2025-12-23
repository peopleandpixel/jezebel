<?php

namespace Jezebel\Core\CDR;

use PDO;

class CDRService
{
    public function __construct(private PDO $pdo)
    {
    }

    /**
     * @return CDR[]
     */
    public function getAll(int $limit = 100, int $offset = 0, string $sort = 'calldate', string $direction = 'DESC', array $filters = [], ?int $tenantId = null): array
    {
        try {
            $allowedSortColumns = ['calldate', 'src', 'dst', 'duration', 'billsec', 'disposition'];
            if (!in_array($sort, $allowedSortColumns)) {
                $sort = 'calldate';
            }
            $direction = strtoupper($direction) === 'ASC' ? 'ASC' : 'DESC';

            $whereClauses = [];
            $params = [];

            if ($tenantId !== null) {
                $whereClauses[] = '(tenant_id = :tenant_id OR tenant_id IS NULL)';
                $params[':tenant_id'] = $tenantId;
            }

            if (!empty($filters['search'])) {
                $whereClauses[] = '(src LIKE :search OR dst LIKE :search OR clid LIKE :search)';
                $params[':search'] = '%' . $filters['search'] . '%';
            }

            if (!empty($filters['disposition'])) {
                $whereClauses[] = 'disposition = :disposition';
                $params[':disposition'] = $filters['disposition'];
            }

            $whereSql = !empty($whereClauses) ? ' WHERE ' . implode(' AND ', $whereClauses) : '';

            $sql = sprintf(
                'SELECT * FROM cdr%s ORDER BY %s %s LIMIT :limit OFFSET :offset',
                $whereSql,
                $sort,
                $direction
            );

            $stmt = $this->pdo->prepare($sql);
            $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
            $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
            foreach ($params as $key => $value) {
                $stmt->bindValue($key, $value);
            }
            $stmt->execute();

            $cdrs = [];
            while ($row = $stmt->fetch()) {
                $cdrs[] = $this->mapToCDR($row);
            }

            return $cdrs;
        } catch (\Exception $e) {
            error_log("CDR Query Error: " . $e->getMessage());
            return [];
        }
    }

    public function count(array $filters = [], ?int $tenantId = null): int
    {
        try {
            $whereClauses = [];
            $params = [];

            if ($tenantId !== null) {
                $whereClauses[] = '(tenant_id = :tenant_id OR tenant_id IS NULL)';
                $params[':tenant_id'] = $tenantId;
            }

            if (!empty($filters['search'])) {
                $whereClauses[] = '(src LIKE :search OR dst LIKE :search OR clid LIKE :search)';
                $params[':search'] = '%' . $filters['search'] . '%';
            }

            if (!empty($filters['disposition'])) {
                $whereClauses[] = 'disposition = :disposition';
                $params[':disposition'] = $filters['disposition'];
            }

            $whereSql = !empty($whereClauses) ? ' WHERE ' . implode(' AND ', $whereClauses) : '';

            $stmt = $this->pdo->prepare('SELECT COUNT(*) FROM cdr' . $whereSql);
            foreach ($params as $key => $value) {
                $stmt->bindValue($key, $value);
            }
            $stmt->execute();
            return (int)$stmt->fetchColumn();
        } catch (\Exception $e) {
            error_log("CDR Count Error: " . $e->getMessage());
            return 0;
        }
    }

    private function mapToCDR(array $data): CDR
    {
        return new CDR(
            (int)$data['id'],
            $data['calldate'],
            $data['clid'] ?? '',
            $data['src'] ?? '',
            $data['dst'] ?? '',
            $data['dcontext'] ?? '',
            $data['channel'] ?? '',
            $data['dstchannel'] ?? '',
            $data['lastapp'] ?? '',
            $data['lastdata'] ?? '',
            (int)($data['duration'] ?? 0),
            (int)($data['billsec'] ?? 0),
            $data['disposition'] ?? '',
            (int)($data['amaflags'] ?? 0),
            $data['accountcode'] ?? '',
            $data['uniqueid'] ?? '',
            $data['userfield'] ?? ''
        );
    }
}
