<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreatePrivateMessageItemCopies extends Migration
{
    public function up(): void
    {
        $this->repairMigrationsPrimaryKey();

        $this->forge->addField([
            'id' => [
                'type' => 'BIGINT',
                'constraint' => 20,
                'unsigned' => true,
                'auto_increment' => true,
            ],
            'message_id' => [
                'type' => 'BIGINT',
                'constraint' => 20,
                'unsigned' => true,
            ],
            'recipient_id' => [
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
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['message_id', 'recipient_id'], 'uq_private_message_copy_recipient');
        $this->forge->addKey('recipient_id', false, false, 'idx_private_message_copy_recipient');
        $this->forge->createTable('private_message_item_copies', true);
    }

    /**
     * Répare les installations où l'identifiant de la table des migrations
     * n'est pas auto-incrémenté, y compris celles ayant déjà appliqué les
     * migrations précédentes avant l'ajout du correctif.
     */
    private function repairMigrationsPrimaryKey(): void
    {
        if (!$this->db->tableExists('migrations')) {
            return;
        }

        $this->db->query('ALTER TABLE migrations MODIFY id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT');
    }

    public function down(): void
    {
        $this->forge->dropTable('private_message_item_copies', true);
    }
}
