<?php

namespace Jezebel\Core\Webhook;

use PDO;

class WebhookService
{
    public function __construct(private PDO $pdo) {}

    public function getAll(?int $tenantId = null): array
    {
        $sql = 'SELECT * FROM webhooks';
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
        if (isset($data['id'])) {
            $stmt = $this->pdo->prepare('UPDATE webhooks SET name = :name, url = :url, event_type = :event_type, is_enabled = :is_enabled WHERE id = :id');
            $stmt->execute([
                'id' => $data['id'],
                'name' => $data['name'],
                'url' => $data['url'],
                'event_type' => $data['event_type'],
                'is_enabled' => $data['is_enabled'] ? 1 : 0
            ]);
        } else {
            $stmt = $this->pdo->prepare('INSERT INTO webhooks (name, url, event_type, is_enabled, tenant_id) VALUES (:name, :url, :event_type, :is_enabled, :tenant_id)');
            $stmt->execute([
                'name' => $data['name'],
                'url' => $data['url'],
                'event_type' => $data['event_type'],
                'is_enabled' => $data['is_enabled'] ? 1 : 0,
                'tenant_id' => $tenantId
            ]);
        }
    }

    public function delete(int $id, ?int $tenantId = null): void
    {
        $sql = 'DELETE FROM webhooks WHERE id = :id';
        $params = ['id' => $id];
        if ($tenantId !== null) {
            $sql .= ' AND tenant_id = :tenant_id';
            $params['tenant_id'] = $tenantId;
        }
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
    }

    public function getEnabledByEvent(string $event): array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM webhooks WHERE is_enabled = 1 AND (event_type = :event OR event_type = "all")');
        $stmt->execute(['event' => $event]);
        return $stmt->fetchAll();
    }

    public function dispatch(string $event, array $payload): void
    {
        $webhooks = $this->getEnabledByEvent($event);
        foreach ($webhooks as $webhook) {
            $this->sendRequest($webhook['url'], [
                'event' => $event,
                'timestamp' => time(),
                'payload' => $payload
            ]);
        }
    }

    private function sendRequest(string $url, array $data): void
    {
        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
        curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
        curl_setopt($ch, CURLOPT_TIMEOUT, 2);
        // Non-blocking like execution
        curl_exec($ch);
        curl_close($ch);
    }
}
