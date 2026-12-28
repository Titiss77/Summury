<?php

declare(strict_types=1);

namespace Tests\Support\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Schéma minimal de la table des favoris pour la base SQLite PHPUnit.
 */
class CreateUserFavorites extends Migration
{
    public function up(): void
    {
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
        $this->forge->addKey('item_id');
        $this->forge->createTable('user_favorites', true);
    }

    public function down(): void
    {
        $this->forge->dropTable('user_favorites', true);
    }
}
