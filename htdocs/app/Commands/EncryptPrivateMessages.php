<?php

declare(strict_types=1);

namespace App\Commands;

use App\Libraries\MessageCipher;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

class EncryptPrivateMessages extends BaseCommand
{
    protected $group = 'Messaging';
    protected $name = 'messages:encrypt';
    protected $description = 'Chiffre les anciens messages et instantanés de cartes stockés en clair.';
    protected $usage = 'messages:encrypt';

    public function run(array $params)
    {
        $db = db_connect();

        if (!$db->tableExists('private_messages')) {
            CLI::error('La table private_messages est absente. Exécute les migrations avant cette commande.');

            return EXIT_ERROR;
        }

        $lastId = 0;
        $processed = 0;

        try {
            while (true) {
                $rows = $db->table('private_messages')
                    ->select('id, body, shared_item_snapshot')
                    ->where('id >', $lastId)
                    ->orderBy('id', 'ASC')
                    ->limit(200)
                    ->get()
                    ->getResultArray()
                ;

                if ([] === $rows) {
                    break;
                }

                foreach ($rows as $row) {
                    $lastId = (int) $row['id'];
                    $updates = [];

                    if (!empty($row['body']) && !MessageCipher::isEncrypted((string) $row['body'])) {
                        $updates['body'] = MessageCipher::encrypt((string) $row['body']);
                    }
                    if (!empty($row['shared_item_snapshot']) && !MessageCipher::isEncrypted((string) $row['shared_item_snapshot'])) {
                        $updates['shared_item_snapshot'] = MessageCipher::encrypt((string) $row['shared_item_snapshot']);
                    }

                    if ([] !== $updates) {
                        $db->table('private_messages')->where('id', $lastId)->update($updates);
                        if ($db->affectedRows() < 0) {
                            throw new \RuntimeException('Échec de mise à jour du message ID '.$lastId);
                        }
                        ++$processed;
                    }
                }
            }
        } catch (\Throwable $e) {
            CLI::error($e->getMessage());

            return EXIT_ERROR;
        }

        CLI::write($processed.' message(s) historique(s) chiffré(s).', 'green');
        CLI::write('Commande idempotente : les données déjà chiffrées ne sont pas rechiffrées.');

        return EXIT_SUCCESS;
    }
}
