<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateUserFavorites extends Migration
{
    public function up(): void
    {
        $this->repairMigrationsPrimaryKey();

        $this->forge->addField([
            'user_id' => [
                'type' => 'INT',
                'constraint' => 10,
                'unsigned' => true,
            ],
            'item_id' => [
                'type' => 'INT',
                'constraint' => 10,
                'unsigned' => true,
            ],
            'created_at' => [
                'type' => 'DATETIME',
                'null' => false,
            ],
        ]);
        $this->forge->addKey(['user_id', 'item_id'], true);
        $this->forge->addKey('item_id', false, false, 'idx_user_favorites_item');
        $this->forge->createTable('user_favorites', true);
    }

    public function down(): void
    {
        $this->forge->dropTable('user_favorites', true);
    }

    /**
     * Corrige les anciennes installations où migrations.id n'était pas AUTO_INCREMENT.
     */
    private function repairMigrationsPrimaryKey(): void
    {
        if (!$this->db->tableExists('migrations')) {
            return;
        }

        $this->db->query('ALTER TABLE migrations MODIFY id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT');
    }
}
