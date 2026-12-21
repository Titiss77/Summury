<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateBugReports extends Migration
{
    public function up(): void
    {
        if ($this->db->tableExists('migrations')) {
            $this->db->query('ALTER TABLE migrations MODIFY id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT');
        }

        $this->forge->addField([
            'id' => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'auto_increment' => true],
            'user_id' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'null' => true],
            'type' => ['type' => 'VARCHAR', 'constraint' => 30, 'default' => 'manual'],
            'severity' => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'warning'],
            'message' => ['type' => 'VARCHAR', 'constraint' => 500],
            'details' => ['type' => 'LONGTEXT', 'null' => true],
            'url' => ['type' => 'VARCHAR', 'constraint' => 500, 'null' => true],
            'http_method' => ['type' => 'VARCHAR', 'constraint' => 10, 'null' => true],
            'browser' => ['type' => 'VARCHAR', 'constraint' => 500, 'null' => true],
            'ip_address' => ['type' => 'VARCHAR', 'constraint' => 45, 'null' => true],
            'fingerprint' => ['type' => 'CHAR', 'constraint' => 64],
            'status' => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'open'],
            'occurrences' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'default' => 1],
            'created_at' => ['type' => 'DATETIME'],
            'updated_at' => ['type' => 'DATETIME'],
            'last_seen_at' => ['type' => 'DATETIME'],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(['status', 'last_seen_at'], false, false, 'idx_bug_reports_status_seen');
        $this->forge->addKey(['type', 'last_seen_at'], false, false, 'idx_bug_reports_type_seen');
        $this->forge->addUniqueKey('fingerprint', 'uq_bug_reports_fingerprint');
        $this->forge->createTable('bug_reports', true);
    }

    public function down(): void
    {
        $this->forge->dropTable('bug_reports', true);
    }
}
