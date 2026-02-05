<?php

namespace Jezebel\Tests\Core\Queue;

use Jezebel\Core\CDR\CDRImporter;
use Jezebel\Core\Maintenance\BackupService;
use Jezebel\Core\Maintenance\UpdateService;
use Jezebel\Core\Queue\QueueService;
use Jezebel\Core\Queue\TaskWorker;
use Jezebel\Infrastructure\Security\GeoIPUpdaterService;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

class TaskWorkerTest extends TestCase
{
    public function testProcessOnceExecutesCDRImport(): void
    {
        $queueService = $this->createMock(QueueService::class);
        $backupService = $this->createMock(BackupService::class);
        $updateService = $this->createMock(UpdateService::class);
        $geoIPUpdaterService = $this->createMock(GeoIPUpdaterService::class);
        $cdrImporter = $this->createMock(CDRImporter::class);
        $logger = $this->createMock(LoggerInterface::class);

        $worker = new TaskWorker(
            $queueService,
            $backupService,
            $updateService,
            $geoIPUpdaterService,
            $cdrImporter,
            $logger
        );

        // Mock getting a task from the queue
        $queueService->expects($this->once())
            ->method('getNextTask')
            ->willReturn(['id' => 1, 'type' => 'cdr_import', 'payload' => null]);

        $cdrImporter->expects($this->once())
            ->method('import')
            ->willReturn(10);

        $queueService->expects($this->exactly(2))
            ->method('updateTaskStatus')
            ->willReturnCallback(function($id, $status, $result, $error, $progress) {
                static $callCount = 0;
                $callCount++;
                if ($callCount === 1) {
                    $this->assertEquals(1, $id);
                    $this->assertEquals('running', $status);
                } elseif ($callCount === 2) {
                    $this->assertEquals(1, $id);
                    $this->assertEquals('completed', $status);
                    $this->assertEquals('Imported 10 CDR records', $result);
                }
            });

        $this->assertTrue($worker->processOnce());
    }
}
