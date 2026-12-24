<?php

declare(strict_types=1);

use App\Models\WhitelistModel;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * @internal
 */
final class WhitelistModelTest extends CIUnitTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $forge = \\Config\\Database::forge();
        $forge->dropTable('test_whitelist_cleanup', true);
        $forge->addField([
            'id' => [
                'type' => 'INT',
                'unsigned' => true,
                'auto_increment' => true,
            ],
            'domain' => [
                'type' => 'VARCHAR',
                'constraint' => 255,
            ],
            'created_at' => [
                'type' => 'DATETIME',
            ],
        ]);
        $forge->addKey('id', true);
        $forge->createTable('test_whitelist_cleanup', true);
    }

    protected function tearDown(): void
    {
        \\Config\\Database::forge()->dropTable('test_whitelist_cleanup', true);

        parent::tearDown();
    }

    public function testDeletesWhitelistEntriesAtOrAfterFourDayExpiryAndKeepsNewerOnes(): void
    {
        $model = new TestWhitelistCleanupModel();
        $now = strtotime('2026-12-25 12:00:00');
        $cutoff = $now - (WhitelistModel::PROTECTION_DAYS * 86400);

        $model->insert([
            'domain' => 'expired.example',
            'created_at' => date('Y-m-d H:i:s', $cutoff - 1),
        ]);
        $model->insert([
            'domain' => 'exactly-expired.example',
            'created_at' => date('Y-m-d H:i:s', $cutoff),
        ]);
        $model->insert([
            'domain' => 'active.example',
            'created_at' => date('Y-m-d H:i:s', $cutoff + 1),
        ]);

        $this->assertSame(2, $model->deleteExpired($now));
        $this->assertSame(['active.example'], array_column($model->findAll(), 'domain'));
    }
}

final class TestWhitelistCleanupModel extends WhitelistModel
{
    protected $table = 'test_whitelist_cleanup';
}
