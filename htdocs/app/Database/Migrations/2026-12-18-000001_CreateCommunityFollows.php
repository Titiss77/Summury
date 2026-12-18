<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateCommunityFollows extends Migration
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
            'follower_id' => [
                'type' => 'INT',
                'constraint' => 10,
                'unsigned' => true,
            ],
            'followed_id' => [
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
        $this->forge->addUniqueKey(['follower_id', 'followed_id'], 'uq_community_follow');
        $this->forge->addKey('follower_id', false, false, 'idx_community_follower');
        $this->forge->addKey('followed_id', false, false, 'idx_community_followed');
        $this->forge->createTable('community_follows', true);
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
        $this->forge->dropTable('community_follows', true);
    }
}
