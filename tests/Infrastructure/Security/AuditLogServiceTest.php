<?php

namespace Jezebel\Tests\Infrastructure\Security;

use Jezebel\Infrastructure\Security\AuditLogService;
use PHPUnit\Framework\TestCase;
use PDO;

class AuditLogServiceTest extends TestCase
{
    private PDO $pdo;
    private AuditLogService $auditLog;

    protected function setUp(): void
    {
        $this->pdo = new PDO('sqlite::memory:');
        $this->pdo->exec("
            CREATE TABLE audit_log (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                user_id INTEGER,
                username TEXT,
                action TEXT,
                entity_type TEXT,
                entity_id TEXT,
                old_data TEXT,
                new_data TEXT,
                ip_address TEXT,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            )
        ");

        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        $_SESSION['user'] = ['id' => 1, 'username' => 'admin'];
        $_SERVER['REMOTE_ADDR'] = '127.0.0.1';

        $this->auditLog = new AuditLogService($this->pdo);
    }

    public function testLog(): void
    {
        $this->auditLog->log('test_action', 'test_entity', '123', ['old' => 'data'], ['new' => 'data']);

        $stmt = $this->pdo->query("SELECT * FROM audit_log");
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        $this->assertEquals(1, $row['user_id']);
        $this->assertEquals('admin', $row['username']);
        $this->assertEquals('test_action', $row['action']);
        $this->assertEquals('test_entity', $row['entity_type']);
        $this->assertEquals('123', $row['entity_id']);
        $this->assertEquals(json_encode(['old' => 'data']), $row['old_data']);
        $this->assertEquals(json_encode(['new' => 'data']), $row['new_data']);
        $this->assertEquals('127.0.0.1', $row['ip_address']);
    }

    public function testGetLogs(): void
    {
        $this->auditLog->log('action1');
        $this->auditLog->log('action2');

        $logs = $this->auditLog->getLogs();
        $this->assertCount(2, $logs);
        $this->assertEquals('action2', $logs[0]['action']); // Ordered by DESC
    }

    public function testCountLogs(): void
    {
        $this->auditLog->log('action1');
        $this->assertEquals(1, $this->auditLog->countLogs());
    }
}
