<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreatePrivateMessaging extends Migration
{
    public function up(): void
    {
        $this->repairMigrationsPrimaryKey();
        $this->forge->addField([
            'id' => [
                'type' => 'INT',
                'constraint' => 10,
                'unsigned' => true,
                'auto_increment' => true,
            ],
            'user_one_id' => [
                'type' => 'INT',
                'constraint' => 10,
                'unsigned' => true,
            ],
            'user_two_id' => [
                'type' => 'INT',
                'constraint' => 10,
                'unsigned' => true,
            ],
            'created_at' => [
                'type' => 'DATETIME',
                'null' => false,
            ],
            'updated_at' => [
                'type' => 'DATETIME',
                'null' => false,
            ],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['user_one_id', 'user_two_id'], 'uq_private_conversation_users');
        $this->forge->addKey('user_one_id', false, false, 'idx_private_conversation_user_one');
        $this->forge->addKey('user_two_id', false, false, 'idx_private_conversation_user_two');
        $this->forge->createTable('private_conversations', true);

        $this->forge->addField([
            'id' => [
                'type' => 'BIGINT',
                'constraint' => 20,
                'unsigned' => true,
                'auto_increment' => true,
            ],
            'conversation_id' => [
                'type' => 'INT',
                'constraint' => 10,
                'unsigned' => true,
            ],
            'sender_id' => [
                'type' => 'INT',
                'constraint' => 10,
                'unsigned' => true,
            ],
            'body' => [
                'type' => 'TEXT',
                'null' => true,
            ],
            'shared_item_snapshot' => [
                'type' => 'LONGTEXT',
                'null' => true,
            ],
            'created_at' => [
                'type' => 'DATETIME',
                'null' => false,
            ],
            'read_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(['conversation_id', 'id'], false, false, 'idx_private_messages_conversation');
        $this->forge->addKey(['conversation_id', 'read_at'], false, false, 'idx_private_messages_unread');
        $this->forge->addKey('sender_id', false, false, 'idx_private_messages_sender');
        $this->forge->createTable('private_messages', true);
    }

    /**
     * Corrige les anciennes installations où migrations.id n'était pas AUTO_INCREMENT.
     * Le runner enregistre la migration juste après up(), donc la correction
     * doit intervenir avant la création des tables applicatives.
     */
    private function repairMigrationsPrimaryKey(): void
    {
        if (!$this->db->tableExists('migrations')) {
            return;
        }

        foreach ($this->db->getFieldData('migrations') as $field) {
            if ($field->name === 'id' && !str_contains(strtolower((string) ($field->extra ?? '')), 'auto_increment')) {
                $this->db->query('ALTER TABLE migrations MODIFY id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT');
                break;
            }
        }
    }

    public function down(): void
    {
        $this->forge->dropTable('private_messages', true);
        $this->forge->dropTable('private_conversations', true);
    }
}
