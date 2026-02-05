<?php

namespace Jezebel\Core\Queue;

use Jezebel\Core\CDR\CDRImporter;
use Jezebel\Core\Maintenance\BackupService;
use Jezebel\Core\Maintenance\UpdateService;
use Jezebel\Infrastructure\Security\GeoIPUpdaterService;
use Psr\Log\LoggerInterface;
use Throwable;

class TaskWorker
{
    public function __construct(
        private QueueService $queueService,
        private BackupService $backupService,
        private UpdateService $updateService,
        private GeoIPUpdaterService $geoIPUpdaterService,
        private CDRImporter $cdrImporter,
        private LoggerInterface $logger
    ) {}

    public function run(): void
    {
        $this->logger->info("Starting Task Worker...");

        while (true) {
            $task = $this->queueService->getNextTask();

            if ($task) {
                $this->processTask($task);
                if (defined('PHPUNIT_JEZEBEL_TESTSUITE')) {
                    break;
                }
            } else {
                // No tasks, sleep for a bit
                if (defined('PHPUNIT_JEZEBEL_TESTSUITE')) {
                    break;
                }
                sleep(2);
            }
        }
    }

    public function processOnce(): bool
    {
        $task = $this->queueService->getNextTask();
        if ($task) {
            $this->processTask($task);
            return true;
        }
        return false;
    }

    private function processTask(array $task): void
    {
        $id = (int)$task['id'];
        $type = $task['type'];
        $payload = json_decode($task['payload'] ?? '', true) ?: [];

        $this->logger->info("Processing task #$id ($type)");
        $this->queueService->updateTaskStatus($id, 'running', null, null, 0);

        try {
            $result = null;
            switch ($type) {
                case 'backup':
                    $filename = $this->backupService->createBackup();
                    $result = "Backup created: $filename";
                    break;
                case 'update':
                    $success = $this->updateService->performUpdate();
                    if (!$success) {
                        throw new \RuntimeException("Update failed");
                    }
                    $result = "Update performed successfully";
                    break;
                case 'geoip_update':
                    $success = $this->geoIPUpdaterService->update();
                    if (!$success) {
                        throw new \RuntimeException("GeoIP update failed");
                    }
                    $result = "GeoIP database updated successfully";
                    break;
                case 'cdr_import':
                    $count = $this->cdrImporter->import();
                    $result = "Imported $count CDR records";
                    break;
                default:
                    throw new \RuntimeException("Unknown task type: $type");
            }

            $this->queueService->updateTaskStatus($id, 'completed', $result, null, 100);
            $this->logger->info("Task #$id completed");
        } catch (Throwable $e) {
            $this->logger->error("Task #$id failed: " . $e->getMessage());
            $this->queueService->updateTaskStatus($id, 'failed', null, $e->getMessage(), 0);
        }
    }
}
