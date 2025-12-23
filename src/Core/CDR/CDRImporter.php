<?php

namespace Jezebel\Core\CDR;

use PDO;

class CDRImporter
{
    public function __construct(
        private PDO $remotePdo,
        private PDO $localPdo
    ) {
    }

    public function import(int $limit = 1000): int
    {
        // Get the last imported uniqueid to avoid duplicates
        $lastUniqueId = $this->getLastImportedUniqueId();

        $query = 'SELECT * FROM cdr';
        if ($lastUniqueId) {
            $query .= ' WHERE calldate > (SELECT calldate FROM cdr WHERE uniqueid = :last_uniqueid LIMIT 1)';
        }
        $query .= ' ORDER BY calldate ASC LIMIT :limit';

        $stmt = $this->remotePdo->prepare($query);
        if ($lastUniqueId) {
            $stmt->bindValue(':last_uniqueid', $lastUniqueId);
        }
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();

        $count = 0;
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $this->importRow($row);
            $count++;
        }

        return $count;
    }

    private function getLastImportedUniqueId(): ?string
    {
        $stmt = $this->localPdo->query('SELECT uniqueid FROM cdr ORDER BY calldate DESC LIMIT 1');
        return $stmt->fetchColumn() ?: null;
    }

    private function importRow(array $row): void
    {
        $row['src'] = $this->normalizePhoneNumber($row['src']);
        $row['dst'] = $this->normalizePhoneNumber($row['dst']);

        $columns = array_keys($row);
        // Exclude id if it's autoincrement in local but not necessarily matching remote
        if (isset($row['id'])) {
             // We might want to keep the same ID or let local DB generate it.
             // Given the migration, 'id' is likely the primary key and autoincrement.
             unset($row['id']);
             $columns = array_keys($row);
        }

        $placeholders = array_map(fn($col) => ":$col", $columns);

        $sql = sprintf(
            'INSERT INTO cdr (%s) VALUES (%s)',
            implode(', ', $columns),
            implode(', ', $placeholders)
        );

        $stmt = $this->localPdo->prepare($sql);
        foreach ($row as $key => $value) {
            $stmt->bindValue(":$key", $value);
        }
        $stmt->execute();
    }

    public function normalizePhoneNumber(string $number): string
    {
        // Basic normalization: keep only digits and leading +
        // If it starts with 00, replace with +
        if (str_starts_with($number, '00')) {
            $number = '+' . substr($number, 2);
        }

        // Remove everything except digits and +
        $normalized = preg_replace('/[^\d+]/', '', $number);

        // If it starts with + followed by digits, keep it.
        // If it's just digits, keep it.

        return $normalized;
    }
}
