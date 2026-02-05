<?php

namespace Jezebel\Tests\Core\Queue;

use Jezebel\Core\Queue\QueueService;
use PHPUnit\Framework\TestCase;
use PDO;

class QueueServiceTest extends TestCase
{
    private PDO $db;
    private QueueService $queueService;

    protected function setUp(): void
    {
        $this->db = new PDO('sqlite::memory:');
        $this->db->exec("
            CREATE TABLE tasks (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                type TEXT,
                payload TEXT,
                status TEXT,
                result TEXT,
                error TEXT,
                progress INTEGER,
                created_at DATETIME,
                started_at DATETIME,
                completed_at DATETIME
            )
        ");
        $this->queueService = new QueueService($this->db);
    }

    public function testAddTask(): void
    {
        $id = $this->queueService->addTask('test', ['foo' => 'bar']);
        $this->assertGreaterThan(0, $id);

        $task = $this->queueService->getTaskStatus($id);
        $this->assertEquals('test', $task['type']);
        $this->assertEquals('{"foo":"bar"}', $task['payload']);
        $this->assertEquals('pending', $task['status']);
    }

    public function testGetNextTask(): void
    {
        $this->queueService->addTask('task1');
        $this->queueService->addTask('task2');

        $task = $this->queueService->getNextTask();
        $this->assertEquals('task1', $task['type']);
    }

    public function testUpdateTaskStatus(): void
    {
        $id = $this->queueService->addTask('test');
        $this->queueService->updateTaskStatus($id, 'running', null, null, 0);

        $task = $this->queueService->getTaskStatus($id);
        $this->assertEquals('running', $task['status']);
        $this->assertEquals(0, $task['progress']);
        $this->assertNotNull($task['started_at']);

        $this->queueService->updateTaskStatus($id, 'running', null, null, 50);
        $task = $this->queueService->getTaskStatus($id);
        $this->assertEquals(50, $task['progress']);

        $this->queueService->updateTaskStatus($id, 'completed', 'all done', null, 100);
        $task = $this->queueService->getTaskStatus($id);
        $this->assertEquals('completed', $task['status']);
        $this->assertEquals('all done', $task['result']);
        $this->assertNotNull($task['completed_at']);
    }
}
