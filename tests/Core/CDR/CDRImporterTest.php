<?php

namespace Jezebel\Tests\Core\CDR;

use Jezebel\Core\CDR\CDRImporter;
use PHPUnit\Framework\TestCase;
use PDO;

class CDRImporterTest extends TestCase
{
    private PDO $remotePdo;
    private PDO $localPdo;
    private CDRImporter $importer;

    protected function setUp(): void
    {
        $this->remotePdo = new PDO('sqlite::memory:');
        $this->localPdo = new PDO('sqlite::memory:');

        $schema = "
            CREATE TABLE cdr (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                calldate DATETIME,
                clid TEXT,
                src TEXT,
                dst TEXT,
                dcontext TEXT,
                channel TEXT,
                dstchannel TEXT,
                lastapp TEXT,
                lastdata TEXT,
                duration INTEGER,
                billsec INTEGER,
                disposition TEXT,
                amaflags INTEGER,
                accountcode TEXT,
                uniqueid TEXT,
                userfield TEXT
            )
        ";

        $this->remotePdo->exec($schema);
        $this->localPdo->exec($schema);

        $this->importer = new CDRImporter($this->remotePdo, $this->localPdo);
    }

    public function testNormalizePhoneNumber(): void
    {
        $this->assertEquals('123456', $this->importer->normalizePhoneNumber('123-456'));
        $this->assertEquals('+49123456', $this->importer->normalizePhoneNumber('+49 123 456'));
        $this->assertEquals('+49123456', $this->importer->normalizePhoneNumber('0049 123 456'));
        $this->assertEquals('123456', $this->importer->normalizePhoneNumber('(123) 456'));
    }

    public function testImport(): void
    {
        $this->remotePdo->exec("INSERT INTO cdr (calldate, src, dst, uniqueid) VALUES ('2025-01-01 10:00:00', '0049123', '456-789', 'uid1')");
        
        $count = $this->importer->import();
        
        $this->assertEquals(1, $count);
        
        $stmt = $this->localPdo->query("SELECT * FROM cdr");
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        
        $this->assertEquals('+49123', $row['src']);
        $this->assertEquals('456789', $row['dst']);
        $this->assertEquals('uid1', $row['uniqueid']);
    }

    public function testImportSkipsAlreadyImported(): void
    {
        $this->remotePdo->exec("INSERT INTO cdr (calldate, src, dst, uniqueid) VALUES ('2025-01-01 10:00:00', '100', '101', 'uid1')");
        $this->localPdo->exec("INSERT INTO cdr (calldate, src, dst, uniqueid) VALUES ('2025-01-01 10:00:00', '100', '101', 'uid1')");
        
        $this->remotePdo->exec("INSERT INTO cdr (calldate, src, dst, uniqueid) VALUES ('2025-01-01 11:00:00', '200', '201', 'uid2')");

        $count = $this->importer->import();
        
        $this->assertEquals(1, $count);
        
        $stmt = $this->localPdo->query("SELECT COUNT(*) FROM cdr");
        $this->assertEquals(2, $stmt->fetchColumn());
    }
}
