<?php

declare(strict_types=1);

namespace App\Controllers;

use CodeIgniter\HTTP\ResponseInterface;
use CodeIgniter\Exceptions\PageNotFoundException;

class MessageController extends BaseController
{
    private function currentUserId(): int
    {
        return (int) auth()->id();
    }

    private function adminUserIds(): array
    {
        $ids = [1];
        $db = db_connect();

        if ($db->tableExists('auth_groups_users')) {
            $rows = $db->table('auth_groups_users')
                ->select('user_id')
                ->whereIn('group', ['admin', 'superadmin'])
                ->get()
                ->getResultArray();

            foreach ($rows as $row) {
                $ids[] = (int) $row['user_id'];
            }
        }

        return array_values(array_unique(array_filter($ids, static fn (int $id): bool => $id > 0)));
    }

    private function isAdminUser(int $userId): bool
    {
        return in_array($userId, $this->adminUserIds(), true);
    }

    private function messagingTablesAvailable(): bool
    {
        $db = db_connect();

        return $db->tableExists('private_conversations')
            && $db->tableExists('private_messages');
    }

    private function findConversation(int $conversationId): ?object
    {
        $userId = $this->currentUserId();

        return db_connect()->table('private_conversations')
            ->groupStart()
                ->where('user_one_id', $userId)
                ->orWhere('user_two_id', $userId)
            ->groupEnd()
            ->where('id', $conversationId)
            ->get()
            ->getRow();
    }

    public function index()
    {
        $userId = $this->currentUserId();
        $db = db_connect();

        if (!$this->messagingTablesAvailable()) {
            log_message('error', '[Messaging] Tables absentes. Exécuter php spark migrate.');
            return view('messages/index', [
                'conversations' => [],
                'messagingUnavailable' => true,
            ]);
        }

        $query = $db->query(
            'SELECT c.id, c.updated_at AS conversation_updated_at, other.id AS other_id, other.username AS other_username, other.avatar AS other_avatar,
                (SELECT pm.body FROM private_messages pm WHERE pm.conversation_id = c.id ORDER BY pm.id DESC LIMIT 1) AS last_message,
                (SELECT pm.shared_item_snapshot FROM private_messages pm WHERE pm.conversation_id = c.id ORDER BY pm.id DESC LIMIT 1) AS last_shared_item,
                (SELECT pm.created_at FROM private_messages pm WHERE pm.conversation_id = c.id ORDER BY pm.id DESC LIMIT 1) AS last_message_at,
                (SELECT COUNT(*) FROM private_messages unread WHERE unread.conversation_id = c.id AND unread.sender_id != ? AND unread.read_at IS NULL) AS unread_count
             FROM private_conversations c
             INNER JOIN users other ON other.id = CASE WHEN c.user_one_id = ? THEN c.user_two_id ELSE c.user_one_id END
             WHERE (c.user_one_id = ? OR c.user_two_id = ?) AND other.deleted_at IS NULL
             ORDER BY COALESCE(
                (SELECT latest.created_at FROM private_messages latest WHERE latest.conversation_id = c.id ORDER BY latest.id DESC LIMIT 1),
                c.updated_at
             ) DESC, c.id DESC',
            [$userId, $userId, $userId, $userId]
        );

        if ($query === false) {
            $error = $db->error();
            log_message('error', '[Messaging] Échec du chargement des conversations : {message}', [
                'message' => $error['message'] ?? 'Erreur SQL inconnue',
            ]);

            return view('messages/index', [
                'conversations' => [],
                'messagingUnavailable' => false,
                'messagingError' => true,
            ]);
        }

        $conversations = $query->getResult();

        foreach ($conversations as $conversation) {
            $conversation->avatar_url = \App\Libraries\AvatarCatalog::getUrlById($conversation->other_avatar ?? null);
            $conversation->preview = trim((string) (\App\Libraries\MessageCipher::decrypt($conversation->last_message ?? null) ?? ''));
            if ($conversation->preview === '' && !empty($conversation->last_shared_item)) {
                $snapshot = json_decode((string) \App\Libraries\MessageCipher::decrypt((string) $conversation->last_shared_item), true);
                $conversation->preview = 'Carte partagée : ' . (string) ($snapshot['titre'] ?? 'Œuvre');
            }
        }

        return view('messages/index', ['conversations' => $conversations]);
    }

    public function start(string $userId)
    {
        $userId = (int) $userId;
        $currentUserId = $this->currentUserId();

        if ($userId <= 0 || $userId === $currentUserId) {
            return redirect()->back()->with('error', 'Destinataire invalide.');
        }

        $db = db_connect();

        if (!$this->messagingTablesAvailable()) {
            return redirect()->to('messages')->with('error', 'La messagerie n’est pas encore initialisée. Exécute la migration de la base de données.');
        }

        $recipient = $db->table('users')
            ->select('id')
            ->where('id', $userId)
            ->where('deleted_at IS NULL', null, false)
            ->get()
            ->getRow();

        if (!$recipient) {
            throw PageNotFoundException::forPageNotFound('Ce membre est introuvable.');
        }

        $one = min($currentUserId, $userId);
        $two = max($currentUserId, $userId);
        $existing = $db->table('private_conversations')
            ->where('user_one_id', $one)
            ->where('user_two_id', $two)
            ->get()
            ->getRow();

        if (!$existing) {
            $now = date('Y-m-d H:i:s');
            // INSERT IGNORE évite une erreur SQL si les deux membres ouvrent la conversation simultanément.
            $db->query(
                'INSERT IGNORE INTO private_conversations (user_one_id, user_two_id, created_at, updated_at) VALUES (?, ?, ?, ?)',
                [$one, $two, $now, $now]
            );
            $existing = $db->table('private_conversations')
                ->where('user_one_id', $one)
                ->where('user_two_id', $two)
                ->get()
                ->getRow();
            $conversationId = (int) ($existing->id ?? 0);
        } else {
            $conversationId = (int) $existing->id;
        }

        if ($conversationId <= 0) {
            return redirect()->to('messages')->with('error', 'Impossible de créer la conversation.');
        }

        return redirect()->to('messages/' . $conversationId);
    }

    public function show(string $conversationId)
    {
        $conversationId = (int) $conversationId;

        if (!$this->messagingTablesAvailable()) {
            return redirect()->to('messages')->with('error', 'La messagerie n’est pas encore initialisée. Exécute la migration de la base de données.');
        }

        $conversation = $this->findConversation($conversationId);

        if (!$conversation) {
            throw PageNotFoundException::forPageNotFound('Conversation introuvable.');
        }

        $userId = $this->currentUserId();
        $otherId = (int) ((int) $conversation->user_one_id === $userId ? $conversation->user_two_id : $conversation->user_one_id);
        $db = db_connect();

        $other = $db->table('users')
            ->select('id, username, avatar')
            ->where('id', $otherId)
            ->where('deleted_at IS NULL', null, false)
            ->get()
            ->getRow();

        if (!$other) {
            throw PageNotFoundException::forPageNotFound('Ce membre n’est plus disponible.');
        }

        $messages = $db->table('private_messages pm')
            ->select('pm.*, u.username AS sender_username')
            ->join('users u', 'u.id = pm.sender_id')
            ->where('pm.conversation_id', $conversationId)
            ->orderBy('pm.id', 'DESC')
            ->limit(300)
            ->get()
            ->getResult();

        // Ne marquer comme lus que les messages effectivement chargés à l'écran.
        $receivedUnreadIds = [];
        foreach ($messages as $message) {
            if ((int) $message->sender_id !== $userId && $message->read_at === null) {
                $receivedUnreadIds[] = (int) $message->id;
            }
        }
        if ($receivedUnreadIds !== []) {
            $db->table('private_messages')
                ->where('conversation_id', $conversationId)
                ->whereIn('id', $receivedUnreadIds)
                ->where('sender_id !=', $userId)
                ->where('read_at IS NULL', null, false)
                ->update(['read_at' => date('Y-m-d H:i:s')]);
        }

        $messages = array_reverse($messages);

        foreach ($messages as $message) {
            $message->body = \App\Libraries\MessageCipher::decrypt($message->body);
            $message->shared_item_snapshot = \App\Libraries\MessageCipher::decrypt($message->shared_item_snapshot);
        }

        $adminLimit = null;
        if ($this->isAdminUser($otherId)) {
            $windowStart = date('Y-m-d H:i:s', time() - 86400);
            $adminIds = $this->adminUserIds();
            $adminMessages = $db->table('private_messages pm')
                ->select('pm.created_at')
                ->join('private_conversations pc', 'pc.id = pm.conversation_id')
                ->where('pm.sender_id', $userId)
                ->where('pm.created_at >=', $windowStart)
                ->groupStart()
                    ->groupStart()
                        ->where('pc.user_one_id', $userId)
                        ->whereIn('pc.user_two_id', $adminIds)
                    ->groupEnd()
                    ->orGroupStart()
                        ->where('pc.user_two_id', $userId)
                        ->whereIn('pc.user_one_id', $adminIds)
                    ->groupEnd()
                ->groupEnd()
                ->orderBy('pm.created_at', 'ASC')
                ->limit(3)
                ->get()
                ->getResultArray();

            $adminLimit = [
                'sent' => count($adminMessages),
                'limit' => 3,
                'unlockAt' => count($adminMessages) >= 3
                    ? strtotime((string) $adminMessages[0]['created_at']) + 86400
                    : null,
            ];
        }

        $shareableItems = $db->table('item')
            ->select('id, titre, image, description, status, saison, total_saisons, episode, total_episodes, date_sortie, lien')
            ->where('id_user', $userId)
            ->where('deleted_at IS NULL', null, false)
            ->where('id_division !=', 12)
            ->orderBy('titre', 'ASC')
            ->get()
            ->getResult();

        return view('messages/show', [
            'conversation' => $conversation,
            'other' => $other,
            'otherAvatarUrl' => \App\Libraries\AvatarCatalog::getUrlById($other->avatar ?? null),
            'messages' => $messages,
            'shareableItems' => $shareableItems,
            'currentUserId' => $userId,
            'adminLimit' => $adminLimit,
        ]);
    }

    public function send(string $conversationId)
    {
        $conversationId = (int) $conversationId;

        if (!$this->messagingTablesAvailable()) {
            return redirect()->to('messages')->with('error', 'La messagerie n’est pas encore initialisée. Exécute la migration de la base de données.');
        }

        $conversation = $this->findConversation($conversationId);

        if (!$conversation) {
            throw PageNotFoundException::forPageNotFound('Conversation introuvable.');
        }

        $body = trim((string) $this->request->getPost('body'));
        $itemId = (int) $this->request->getPost('item_id');
        $snapshotJson = null;

        if (mb_strlen($body) > 4000) {
            return redirect()->back()->withInput()->with('error', 'Le message ne peut pas dépasser 4 000 caractères.');
        }

        // Limite générale anti-spam : 20 messages par minute.
        $db = db_connect();
        $recentMessages = $db->table('private_messages')
            ->where('sender_id', $this->currentUserId())
            ->where('created_at >=', date('Y-m-d H:i:s', time() - 60))
            ->countAllResults();

        if ($recentMessages >= 20) {
            return redirect()->back()->with('error', 'Trop de messages envoyés. Réessaie dans une minute.');
        }


        if ($itemId > 0) {
            $db = db_connect();

            // Charger la carte sans jointure : les champs optionnels et la table division
            // ne doivent pas empêcher le partage d'une carte appartenant bien à l'utilisateur.
            $itemQuery = $db->table('item')
                ->where('id', $itemId)
                ->where('id_user', $this->currentUserId())
                ->where('deleted_at IS NULL', null, false)
                ->where('id_division !=', 12)
                ->get();

            if ($itemQuery === false) {
                $error = $db->error();
                log_message('error', '[Messaging] Échec du chargement de la carte {id} : {message}', [
                    'id' => $itemId,
                    'message' => $error['message'] ?? 'Erreur SQL inconnue',
                ]);

                return redirect()->back()->withInput()->with('error', 'Impossible de charger cette carte. Vérifie les journaux de l’application.');
            }

            $item = $itemQuery->getRowArray();

            if (!$item) {
                return redirect()->back()->withInput()->with('error', 'Cette carte ne peut pas être partagée.');
            }

            $division = $db->table('division')
                ->select('nom')
                ->where('id', (int) ($item['id_division'] ?? 0))
                ->get();

            $divisionRow = $division !== false ? $division->getRow() : null;
            $divisionName = (string) ($divisionRow->nom ?? 'Collection');

            // Snapshot : la carte partagée reste consultable même si l’original est ensuite modifié.
            $snapshot = [
                'id' => (int) ($item['id'] ?? 0),
                'titre' => (string) ($item['titre'] ?? ''),
                'titre_original' => (string) ($item['titre_original'] ?? ''),
                'image' => (string) ($item['image'] ?? ''),
                'description' => (string) ($item['description'] ?? ''),
                'status' => (string) ($item['status'] ?? ''),
                'saison' => $item['saison'] ?? null,
                'total_saisons' => $item['total_saisons'] ?? null,
                'episode' => $item['episode'] ?? null,
                'total_episodes' => $item['total_episodes'] ?? null,
                'episode_global' => $item['episode_global'] ?? null,
                'total_episodes_global' => $item['total_episodes_global'] ?? null,
                'sous_categorie' => (string) ($item['sous_categorie'] ?? ''),
                'date_sortie' => $item['date_sortie'] ?? null,
                'lien' => (string) ($item['lien'] ?? ''),
                'division_nom' => $divisionName,
                'shared_at' => date(DATE_ATOM),
            ];
            $snapshotJson = json_encode($snapshot, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

            if ($snapshotJson === false) {
                log_message('error', '[Messaging] Impossible d’encoder la carte {id} en JSON.', ['id' => $itemId]);
                return redirect()->back()->withInput()->with('error', 'La carte contient des données qui ne peuvent pas être partagées.');
            }
        }

        if ($body === '' && $snapshotJson === null) {
            return redirect()->back()->with('error', 'Écris un message ou sélectionne une carte à partager.');
        }

        $userId = $this->currentUserId();
        $otherId = (int) ((int) $conversation->user_one_id === $userId ? $conversation->user_two_id : $conversation->user_one_id);
        $adminUnlockAt = null;
        if ($this->isAdminUser($otherId)) {
            $db->transBegin();
            // Verrouille le compte expéditeur : le quota est global à tous les administrateurs.
            $db->query('SELECT id FROM users WHERE id = ? FOR UPDATE', [$userId]);
            $windowStart = date('Y-m-d H:i:s', time() - 86400);
            $adminIds = $this->adminUserIds();
            $adminMessages = $db->table('private_messages pm')
                ->select('pm.created_at')
                ->join('private_conversations pc', 'pc.id = pm.conversation_id')
                ->where('pm.sender_id', $userId)
                ->where('pm.created_at >=', $windowStart)
                ->groupStart()
                    ->groupStart()
                        ->where('pc.user_one_id', $userId)
                        ->whereIn('pc.user_two_id', $adminIds)
                    ->groupEnd()
                    ->orGroupStart()
                        ->where('pc.user_two_id', $userId)
                        ->whereIn('pc.user_one_id', $adminIds)
                    ->groupEnd()
                ->groupEnd()
                ->orderBy('pm.created_at', 'ASC')
                ->limit(3)
                ->get()
                ->getResultArray();

            if (count($adminMessages) >= 3) {
                $adminUnlockAt = strtotime((string) $adminMessages[0]['created_at']) + 86400;
                $remaining = max(1, $adminUnlockAt - time());
                $hours = intdiv($remaining, 3600);
                $minutes = intdiv($remaining % 3600, 60);
                $seconds = $remaining % 60;
                $db->transRollback();
                return redirect()->back()->with('error', sprintf(
                    'Limite atteinte : 3 messages maximum à l’administration sur 24 h. Réouverture dans %02dh %02dm %02ds.',
                    $hours,
                    $minutes,
                    $seconds
                ));
            }
        }

        $now = date('Y-m-d H:i:s');
        if (!$this->isAdminUser($otherId)) {
            $db->transBegin();
        }

        $db->table('private_messages')->insert([
            'conversation_id' => $conversationId,
            'sender_id' => $this->currentUserId(),
            'body' => \App\Libraries\MessageCipher::encrypt($body !== '' ? $body : null),
            'shared_item_snapshot' => \App\Libraries\MessageCipher::encrypt($snapshotJson),
            'created_at' => $now,
            'read_at' => null,
        ]);
        $db->table('private_conversations')
            ->where('id', $conversationId)
            ->update(['updated_at' => $now]);
        $db->transComplete();

        if (!$db->transStatus()) {
            return redirect()->back()->with('error', 'Le message n’a pas pu être envoyé.');
        }

        return redirect()->to('messages/' . $conversationId . '#messages-end');
    }

    /**
     * Copie dans la collection du destinataire une carte reçue dans la conversation.
     */
    public function duplicateSharedCard(string $messageId)
    {
        $messageId = (int) $messageId;
        $userId = $this->currentUserId();
        $db = db_connect();

        if (!$db->tableExists('private_message_item_copies')) {
            return redirect()->back()->with('error', 'La fonction de copie des cartes n’est pas encore initialisée. Exécute les migrations.');
        }

        $message = $db->table('private_messages pm')
            ->select('pm.*, pc.user_one_id, pc.user_two_id')
            ->join('private_conversations pc', 'pc.id = pm.conversation_id')
            ->where('pm.id', $messageId)
            ->groupStart()
                ->where('pc.user_one_id', $userId)
                ->orWhere('pc.user_two_id', $userId)
            ->groupEnd()
            ->get()
            ->getRow();

        if (!$message || (int) $message->sender_id === $userId || empty($message->shared_item_snapshot)) {
            throw PageNotFoundException::forPageNotFound('Carte partagée introuvable.');
        }

        $snapshotJson = \App\Libraries\MessageCipher::decrypt($message->shared_item_snapshot);
        $snapshot = json_decode((string) $snapshotJson, true);
        if (!is_array($snapshot) || trim((string) ($snapshot['titre'] ?? '')) === '') {
            return redirect()->back()->with('error', 'Les données de cette carte partagée sont invalides.');
        }

        $db->transBegin();
        // Verrouille le message afin d'éviter deux duplications simultanées du même partage.
        $db->query('SELECT id FROM private_messages WHERE id = ? FOR UPDATE', [$messageId]);
        $existingCopy = $db->table('private_message_item_copies')
            ->where('message_id', $messageId)
            ->where('recipient_id', $userId)
            ->get()
            ->getRow();

        $itemModel = new \App\Models\ItemModel();
        if ($existingCopy) {
            $copiedItem = $itemModel->withDeleted()->find((int) $existingCopy->item_id);
            if ($copiedItem && empty($copiedItem->deleted_at)) {
                $db->transRollback();
                return redirect()->to('messages/' . (int) $message->conversation_id . '#message-' . $messageId)
                    ->with('message', 'Cette carte est déjà présente dans votre collection.');
            }

            // Répare une ancienne référence orpheline avant de permettre une nouvelle copie.
            if (!$db->table('private_message_item_copies')
                ->where('message_id', $messageId)
                ->where('recipient_id', $userId)
                ->delete()) {
                $db->transRollback();
                return redirect()->back()->with('error', 'Impossible de réparer la référence de copie.');
            }
        }
        $maxPosition = $db->table('item')
            ->selectMax('position')
            ->where('id_user', $userId)
            ->where('id_division', \App\Models\ItemModel::PERSONAL_DIVISION_ID)
            ->get()
            ->getRow();
        $position = $maxPosition && $maxPosition->position !== null ? (int) $maxPosition->position + 1 : 0;

        $itemData = [
            'id_user' => $userId,
            'id_division' => \App\Models\ItemModel::PERSONAL_DIVISION_ID,
            'sous_categorie' => $snapshot['sous_categorie'] ?? null,
            'titre' => mb_substr((string) $snapshot['titre'], 0, 100),
            'titre_original' => $snapshot['titre_original'] ?? null,
            'status' => (($snapshot['status'] ?? '') === 'Public') ? 'Aucun' : ($snapshot['status'] ?? 'À voir'),
            'is_public' => 0,
            'description' => $snapshot['description'] ?? null,
            'date_sortie' => $snapshot['date_sortie'] ?? null,
            'image' => $snapshot['image'] ?? null,
            'lien' => $snapshot['lien'] ?? null,
            'saison' => $snapshot['saison'] ?? null,
            'total_saisons' => $snapshot['total_saisons'] ?? null,
            'episode' => $snapshot['episode'] ?? null,
            'total_episodes' => $snapshot['total_episodes'] ?? null,
            'episode_global' => $snapshot['episode_global'] ?? null,
            'total_episodes_global' => $snapshot['total_episodes_global'] ?? null,
            'position' => $position,
        ];

        if (!$itemModel->save($itemData)) {
            $db->transRollback();
            return redirect()->back()->with('error', 'Impossible d’ajouter cette carte à votre collection.');
        }

        $newItemId = (int) $itemModel->getInsertID();
        if (!$db->table('private_message_item_copies')->insert([
            'message_id' => $messageId,
            'recipient_id' => $userId,
            'item_id' => $newItemId,
            'created_at' => date('Y-m-d H:i:s'),
        ])) {
            $db->transRollback();
            return redirect()->back()->with('error', 'Impossible d’enregistrer la référence de copie.');
        }

        if (!$db->transStatus()) {
            $db->transRollback();
            return redirect()->back()->with('error', 'La copie de la carte n’a pas pu être enregistrée.');
        }

        $db->transCommit();

        return redirect()->to('messages/' . (int) $message->conversation_id . '#message-' . $messageId)
            ->with('success', 'Carte ajoutée à votre collection personnelle.');
    }

    public function updates(string $conversationId): ResponseInterface
    {
        // Le polling est appelé toutes les 5 secondes. S'il reste ouvert après
        // expiration de session, il ne doit jamais alimenter la redirection Shield
        // destinée aux pages consultées manuellement avant authentification.
        if (! auth()->loggedIn()) {
            session()->remove('redirect_url');

            return $this->response->setStatusCode(401)->setJSON([
                'error' => 'Session expirée. Veuillez vous reconnecter.',
            ]);
        }

        $conversationId = (int) $conversationId;

        if (!$this->messagingTablesAvailable()) {
            return $this->response->setStatusCode(503)->setJSON(['error' => 'Messagerie non initialisée.']);
        }

        if (!$this->findConversation($conversationId)) {
            return $this->response->setStatusCode(404)->setJSON(['error' => 'Conversation introuvable.']);
        }

        $afterId = max(0, (int) $this->request->getGet('after'));
        $userId = $this->currentUserId();
        $db = db_connect();

        $rows = $db->table('private_messages pm')
            ->select('pm.id, pm.sender_id, pm.body, pm.shared_item_snapshot, pm.created_at, u.username AS sender_username')
            ->join('users u', 'u.id = pm.sender_id')
            ->where('pm.conversation_id', $conversationId)
            ->where('pm.id >', $afterId)
            ->orderBy('pm.id', 'ASC')
            ->limit(50)
            ->get()
            ->getResultArray();

        $db->table('private_messages')
            ->where('conversation_id', $conversationId)
            ->where('sender_id !=', $userId)
            ->where('read_at IS NULL', null, false)
            ->where('id <=', !empty($rows) ? (int) end($rows)['id'] : $afterId)
            ->update(['read_at' => date('Y-m-d H:i:s')]);

        foreach ($rows as &$row) {
            $row['body'] = \App\Libraries\MessageCipher::decrypt($row['body']);
            $row['shared_item_snapshot'] = \App\Libraries\MessageCipher::decrypt($row['shared_item_snapshot']);
        }
        unset($row);

        return $this->response->setJSON(['messages' => $rows]);
    }
}
