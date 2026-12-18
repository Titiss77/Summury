<?php declare(strict_types=1);

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddItemTransferManagement extends Migration
{
    public function up() : void
    {
        if (!$this->db->fieldExists('transfer_original_owner_id', 'item')) {
            $this->forge->addColumn('item', [
                'transfer_original_owner_id' => [
                    'type' => 'INT',
                    'constraint' => 10,
                    'unsigned' => true,
                    'null' => true,
                    'default' => null,
                ],
            ]);
        }

        if (!$this->db->fieldExists('transfer_ignored', 'item')) {
            $this->forge->addColumn('item', [
                'transfer_ignored' => [
                    'type' => 'TINYINT',
                    'constraint' => 1,
                    'unsigned' => true,
                    'default' => 0,
                ],
            ]);
        }
    }

    public function down(): void
    {
        $this->db->query('DROP INDEX idx_item_transfer_owner ON item');
        $this->forge->dropColumn('item', ['transfer_original_owner_id', 'transfer_ignored']);
    }
}