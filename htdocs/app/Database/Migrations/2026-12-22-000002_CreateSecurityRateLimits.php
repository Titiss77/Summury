<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateSecurityRateLimits extends Migration
{
    public function up(): void
    {
        if ($this->db->tableExists('security_rate_limits')) {
            return;
        }

        $this->forge->addField([
            'bucket_key' => [
                'type' => 'VARCHAR',
                'constraint' => 128,
                'null' => false,
            ],
            'window_started_at' => [
                'type' => 'BIGINT',
                'constraint' => 20,
                'unsigned' => true,
                'null' => false,
            ],
            'attempts' => [
                'type' => 'INT',
                'constraint' => 10,
                'unsigned' => true,
                'null' => false,
                'default' => 0,
            ],
        ]);
        $this->forge->addKey('bucket_key', true);
        $this->forge->addKey('window_started_at', false, false, 'idx_security_rate_limits_window');
        $this->forge->createTable('security_rate_limits', true);
    }

    public function down(): void
    {
        $this->forge->dropTable('security_rate_limits', true);
    }
}
