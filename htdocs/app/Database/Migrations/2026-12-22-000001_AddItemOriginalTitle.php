<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddItemOriginalTitle extends Migration
{
    public function up(): void
    {
        if (!$this->db->tableExists('item') || $this->db->fieldExists('titre_original', 'item')) {
            return;
        }

        $this->forge->addColumn('item', [
            'titre_original' => [
                'type' => 'VARCHAR',
                'constraint' => 255,
                'null' => true,
                'default' => null,
            ],
        ]);
    }

    public function down(): void
    {
        if ($this->db->tableExists('item') && $this->db->fieldExists('titre_original', 'item')) {
            $this->forge->dropColumn('item', 'titre_original');
        }
    }
}
