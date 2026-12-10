<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddItemTransferManagement extends Migration
{
    public function up(): void
    {
        $this->forge->addColumn('item', [
            'transfer_original_owner_id' => [
                'type' => 'INT',
                'constraint' => 10,
                'unsigned' => true,
                'null' => true,
                'default' => null,
            ],
            'transfer_ignored' => [
                'type' => 'TINYINT',
                'constraint' => 1,
                'unsigned' => true,
                'null' => false,
                'default' => 0,
            ],
        ]);

        $this->db->query('CREATE INDEX idx_item_transfer_owner ON item (id_user, transfer_original_owner_id)');
    }

    public function down(): void
    {
        $this->db->query('DROP INDEX idx_item_transfer_owner ON item');
        $this->forge->dropColumn('item', ['transfer_original_owner_id', 'transfer_ignored']);
    }
}
