<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddItemTransferManagement extends Migration
{
    public function up(): void
    {
        // Répare la clé primaire de l'historique des migrations si elle a été créée sans AUTO_INCREMENT.
        // CodeIgniter insère une nouvelle ligne sans fournir la valeur de "id".
        if ($this->db->tableExists('migrations') && $this->db->fieldExists('id', 'migrations')) {
            $this->db->query(
                'ALTER TABLE `migrations` MODIFY `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT'
            );
        }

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
        // Cet index peut préexister dans les dumps importés. Le rollback ne le
        // supprime pas, car cette migration ne peut pas prouver qu'elle l'a créé.
        $this->forge->dropColumn('item', ['transfer_original_owner_id', 'transfer_ignored']);
    }
}
