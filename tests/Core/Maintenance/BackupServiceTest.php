<?php

namespace Jezebel\Tests\Core\Maintenance;

use Jezebel\Core\Maintenance\BackupService;
use Jezebel\Infrastructure\Config\ConfigService;
use PHPUnit\Framework\TestCase;
use ZipArchive;

class BackupServiceTest extends TestCase
{
    private string $tempDir;
    private string $mockEtcAsterisk;
    private string $mockVarLibAsterisk;
    private string $mockUsrShareAsterisk;
    private string $dbFile;
    private string $localConfig;
    private string $defaultsFile;
    private array $defaultsFileContent;

    protected function setUp(): void
    {
        $this->tempDir = sys_get_temp_dir() . '/jezebel_test_' . uniqid();
        mkdir($this->tempDir, 0755, true);

        $this->mockEtcAsterisk = $this->tempDir . '/etc/asterisk';
        mkdir($this->mockEtcAsterisk, 0755, true);
        file_put_contents($this->mockEtcAsterisk . '/extensions.conf', 'test');

        $this->mockVarLibAsterisk = $this->tempDir . '/var/lib/asterisk';
        mkdir($this->mockVarLibAsterisk, 0755, true);
        file_put_contents($this->mockVarLibAsterisk . '/astdb', 'testdb');

        $this->mockUsrShareAsterisk = $this->tempDir . '/usr/share/asterisk';
        mkdir($this->mockUsrShareAsterisk, 0755, true);
        file_put_contents($this->mockUsrShareAsterisk . '/test.txt', 'test');

        $this->dbFile = $this->tempDir . '/database.sqlite';
        file_put_contents($this->dbFile, 'sqlite');

        $this->localConfig = $this->tempDir . '/local.php';
        file_put_contents($this->localConfig, '<?php return [];');

        $this->defaultsFile = $this->tempDir . '/defaults.php';
        $this->defaultsFileContent = [
            "db" => ["database" => $this->dbFile],
            "asterisk" => [
                "config_path" => $this->mockEtcAsterisk,
                "lib_path" => $this->mockVarLibAsterisk,
                "share_path" => $this->mockUsrShareAsterisk
            ]
        ];
        file_put_contents($this->defaultsFile, '<?php return ' . var_export($this->defaultsFileContent, true) . ';');
    }

    protected function tearDown(): void
    {
        $this->recursiveRmdir($this->tempDir);
    }

    public function testCreateBackupIncludesAsteriskDirectories(): void
    {
        $configService = new ConfigService($this->defaultsFile, $this->localConfig);
        
        $backupService = new class($configService, $this->tempDir) extends BackupService {
            private string $customBackupDir;
            public function __construct($configService, $tempDir) {
                parent::__construct($configService);
                $this->customBackupDir = $tempDir . '/backups';
                if (!is_dir($this->customBackupDir)) {
                    mkdir($this->customBackupDir, 0755, true);
                }
                $reflection = new \ReflectionClass(parent::class);
                $property = $reflection->getProperty('backupDir');
                $property->setValue($this, $this->customBackupDir);
            }
        };

        $filename = $backupService->createBackup();
        $filePath = $this->tempDir . '/backups/' . $filename;

        $this->assertFileExists($filePath);

        $zip = new ZipArchive();
        $zip->open($filePath);

        $this->assertNotFalse($zip->locateName('database.sqlite'));
        $this->assertNotFalse($zip->locateName('asterisk_conf/extensions.conf'));
        $this->assertNotFalse($zip->locateName('asterisk_lib/astdb'));
        $this->assertNotFalse($zip->locateName('asterisk_share/test.txt'));

        $zip->close();
    }

    public function testCreateBackupRespectsPermissions(): void
    {
        $configService = new ConfigService($this->defaultsFile, $this->localConfig);
        
        $backupService = new class($configService, $this->tempDir) extends BackupService {
            private string $customBackupDir;
            public function __construct($configService, $tempDir) {
                parent::__construct($configService);
                $this->customBackupDir = $tempDir . '/backups_perms';
                if (!is_dir($this->customBackupDir)) {
                    mkdir($this->customBackupDir, 0755, true);
                }
                $reflection = new \ReflectionClass(parent::class);
                $property = $reflection->getProperty('backupDir');
                $property->setValue($this, $this->customBackupDir);
            }
        };

        // Make one directory unreadable
        chmod($this->mockVarLibAsterisk, 0000);

        try {
            $filename = $backupService->createBackup();
            $filePath = $this->tempDir . '/backups_perms/' . $filename;

            $zip = new ZipArchive();
            $zip->open($filePath);

            $this->assertNotFalse($zip->locateName('asterisk_conf/extensions.conf'));
            $this->assertFalse($zip->locateName('asterisk_lib/astdb')); // Should NOT be in zip
            $this->assertNotFalse($zip->locateName('asterisk_share/test.txt'));

            $zip->close();
        } finally {
            chmod($this->mockVarLibAsterisk, 0755);
        }
    }

    public function testRestoreBackupRestoresAsteriskDirectories(): void
    {
        $configService = new ConfigService($this->defaultsFile, $this->localConfig);
        
        $backupService = new class($configService, $this->tempDir) extends BackupService {
            private string $customBackupDir;
            public function __construct($configService, $tempDir) {
                parent::__construct($configService);
                $this->customBackupDir = $tempDir . '/backups_restore';
                if (!is_dir($this->customBackupDir)) {
                    mkdir($this->customBackupDir, 0755, true);
                }
                $reflection = new \ReflectionClass(parent::class);
                $property = $reflection->getProperty('backupDir');
                $property->setValue($this, $this->customBackupDir);
            }
        };

        $filename = $backupService->createBackup();

        // Delete files before restore
        unlink($this->mockEtcAsterisk . '/extensions.conf');
        unlink($this->mockVarLibAsterisk . '/astdb');
        unlink($this->mockUsrShareAsterisk . '/test.txt');

        $backupService->restoreBackup($filename);

        $this->assertFileExists($this->mockEtcAsterisk . '/extensions.conf');
        $this->assertFileExists($this->mockVarLibAsterisk . '/astdb');
        $this->assertFileExists($this->mockUsrShareAsterisk . '/test.txt');
    }

    private function recursiveRmdir($dir): void
    {
        if (is_dir($dir)) {
            $objects = scandir($dir);
            foreach ($objects as $object) {
                if ($object != "." && $object != "..") {
                    if (is_dir($dir . DIRECTORY_SEPARATOR . $object) && !is_link($dir . DIRECTORY_SEPARATOR . $object)) {
                        $this->recursiveRmdir($dir . DIRECTORY_SEPARATOR . $object);
                    } else {
                        unlink($dir . DIRECTORY_SEPARATOR . $object);
                    }
                }
            }
            rmdir($dir);
        }
    }
}
