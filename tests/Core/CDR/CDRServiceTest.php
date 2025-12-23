<?php

namespace Jezebel\Tests\Core\CDR;

use Jezebel\Core\CDR\CDRService;
use PHPUnit\Framework\TestCase;
use PDO;

class CDRServiceTest extends TestCase
{
    private PDO $pdo;
    private CDRService $service;

    protected function setUp(): void
    {
        $this->pdo = new PDO('sqlite::memory:');
        $this->pdo->exec("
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
        ");

        $this->service = new CDRService($this->pdo);
    }

    public function testGetAllReturnsEmptyWhenNoRecords(): void
    {
        $this->assertEmpty($this->service->getAll());
    }

    public function testGetAllReturnsRecords(): void
    {
        $this->pdo->exec("INSERT INTO cdr (calldate, src, dst, disposition) VALUES ('2025-01-01 10:00:00', '100', '101', 'ANSWERED')");
        
        $results = $this->service->getAll();
        
        $this->assertCount(1, $results);
        $this->assertEquals('100', $results[0]->src);
        $this->assertEquals('101', $results[0]->dst);
        $this->assertEquals('ANSWERED', $results[0]->disposition);
    }

    public function testCountReturnsCorrectNumber(): void
    {
        $this->pdo->exec("INSERT INTO cdr (calldate) VALUES ('2025-01-01 10:00:00')");
        $this->pdo->exec("INSERT INTO cdr (calldate) VALUES ('2025-01-01 11:00:00')");
        
        $this->assertEquals(2, $this->service->count());
    }

    public function testSorting(): void
    {
        $this->pdo->exec("INSERT INTO cdr (calldate, duration) VALUES ('2025-01-01 10:00:00', 10)");
        $this->pdo->exec("INSERT INTO cdr (calldate, duration) VALUES ('2025-01-01 11:00:00', 20)");

        $results = $this->service->getAll(sort: 'duration', direction: 'ASC');
        $this->assertEquals(10, $results[0]->duration);

        $results = $this->service->getAll(sort: 'duration', direction: 'DESC');
        $this->assertEquals(20, $results[0]->duration);
    }

    public function testFiltering(): void
    {
        $this->pdo->exec("INSERT INTO cdr (calldate, src, dst, disposition) VALUES ('2025-01-01 12:00:00', '123', '456', 'ANSWERED')");
        $this->pdo->exec("INSERT INTO cdr (calldate, src, dst, disposition) VALUES ('2025-01-01 13:00:00', '789', '000', 'NO ANSWER')");

        $results = $this->service->getAll(filters: ['search' => '123']);
        $this->assertCount(1, $results);
        $this->assertEquals('123', $results[0]->src);

        $results = $this->service->getAll(filters: ['disposition' => 'NO ANSWER']);
        $this->assertCount(1, $results);
        $this->assertEquals('NO ANSWER', $results[0]->disposition);

        $this->assertEquals(1, $this->service->count(['search' => '789']));
    }
}
