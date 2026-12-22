<?php

declare(strict_types=1);

use App\Libraries\AtomicRateLimiter;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * @internal
 */
final class AtomicRateLimiterTest extends CIUnitTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $db = db_connect();
        $db->query('DROP TABLE IF EXISTS ' . $db->prefixTable('security_rate_limits'));
    }

    protected function tearDown(): void
    {
        $db = db_connect();
        $db->query('DROP TABLE IF EXISTS ' . $db->prefixTable('security_rate_limits'));
        parent::tearDown();
    }

    public function testCreatesTheRateLimitTableWhenItIsMissing(): void
    {
        $db = db_connect();
        $table = $db->prefixTable('security_rate_limits');

        $this->assertFalse($db->tableExists($table, false));

        $limiter = new AtomicRateLimiter();

        $this->assertFalse($limiter->isExceeded('bootstrap-table-test', 2, 60, 1_800_000_000));
        $this->assertTrue($db->tableExists($table, false));
        $row = $db->table('security_rate_limits')
            ->where('bucket_key', 'bootstrap-table-test')
            ->get()
            ->getRowArray();

        $this->assertIsArray($row);
        $this->assertSame(1_800_000_000, (int) $row['window_started_at']);
        $this->assertSame(1, (int) $row['attempts']);
    }

    public function testAllowsConfiguredAttemptsAndBlocksTheNextAttempt(): void
    {
        $limiter = new AtomicRateLimiter();
        $now = 1_800_000_000;

        $this->assertFalse($limiter->isExceeded('reset-email-test', 2, 900, $now));
        $this->assertFalse($limiter->isExceeded('reset-email-test', 2, 900, $now + 1));
        $this->assertTrue($limiter->isExceeded('reset-email-test', 2, 900, $now + 2));
    }

    public function testStartsANewCounterWhenTheWindowChanges(): void
    {
        $limiter = new AtomicRateLimiter();
        $now = 1_800_000_000;

        $limiter->isExceeded('reset-ip-test', 1, 900, $now);
        $this->assertTrue($limiter->isExceeded('reset-ip-test', 1, 900, $now + 1));
        $this->assertFalse($limiter->isExceeded('reset-ip-test', 1, 900, $now + 900));
    }

    public function testRejectsInvalidLimiterParameters(): void
    {
        $this->expectException(RuntimeException::class);
        (new AtomicRateLimiter())->isExceeded('', 0, 0, 1);
    }
}
