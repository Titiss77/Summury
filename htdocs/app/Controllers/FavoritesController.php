<?php

declare(strict_types=1);

namespace App\Controllers;

class FavoritesController extends BaseController
{
    private const PERSONAL_DIVISION_ID = 12;

    /**
     * Retourne uniquement les favoris du compte connecté et encore accessibles.
     */
    public function index()
    {
        $this->response->noCache();
        if (!auth()->loggedIn()) {
            return $this->jsonError(401, 'Connexion requise.');
        }

        if (!db_connect()->tableExists('user_favorites')) {
            return $this->jsonError(503, 'Les favoris ne sont pas encore initialisés. Exécutez les migrations.');
        }

        $userId = (int) auth()->id();
        $rows = db_connect()->table('user_favorites uf')
            ->select('uf.item_id')
            ->join('item i', 'i.id = uf.item_id')
            ->where('uf.user_id', $userId)
            ->where('i.deleted_at IS NULL', null, false)
            ->groupStart()
            ->where('i.id_user', $userId)
            ->orGroupStart()
            ->where('i.id_user !=', 0)
            ->where('i.is_public', 1)
            ->where('i.id_division !=', self::PERSONAL_DIVISION_ID)
            ->groupEnd()
            ->groupEnd()
            ->get()
            ->getResultArray();

        return $this->response->setJSON([
            'success' => true,
            'favorites' => array_map(
                static fn(array $row): int => (int) $row['item_id'],
                $rows
            ),
            'csrf_token' => csrf_hash(),
        ]);
    }

    /**
     * Ajoute ou retire un favori. L'identifiant utilisateur vient exclusivement de la session.
     */
    public function toggle()
    {
        $this->response->noCache();
        if (!auth()->loggedIn()) {
            return $this->jsonError(401, 'Connexion requise.');
        }

        $payload = $this->request->getJSON(true);
        if (!is_array($payload)) {
            return $this->jsonError(400, 'Requête invalide.');
        }

        $itemId = filter_var($payload['item_id'] ?? null, FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 1],
        ]);
        $favorite = $payload['favorite'] ?? null;

        if (false === $itemId || !is_bool($favorite)) {
            return $this->jsonError(400, 'Identifiant ou état du favori invalide.');
        }

        $userId = (int) auth()->id();
        $db = db_connect();

        if ($favorite) {
            $itemIsVisible = $db->table('item')
                ->where('id', $itemId)
                ->where('deleted_at IS NULL', null, false)
                ->groupStart()
                ->where('id_user', $userId)
                ->orGroupStart()
                ->where('id_user !=', 0)
                ->where('is_public', 1)
                ->where('id_division !=', self::PERSONAL_DIVISION_ID)
                ->groupEnd()
                ->groupEnd()
                ->countAllResults() > 0;

            if (!$itemIsVisible) {
                return $this->jsonError(404, 'Cette carte est introuvable ou inaccessible.');
            }

            $exists = $db->table('user_favorites')
                ->where('user_id', $userId)
                ->where('item_id', $itemId)
                ->countAllResults() > 0;

            if (!$exists) {
                $inserted = false;
                try {
                    $inserted = $db->table('user_favorites')->insert([
                        'user_id' => $userId,
                        'item_id' => $itemId,
                        'created_at' => date('Y-m-d H:i:s'),
                    ]);
                } catch (\Throwable $e) {
                    // Une contrainte unique peut rejeter une requête concurrente.
                    log_message('debug', '[Favorites] Insertion concurrente ou refusée: {message}', [
                        'message' => $e->getMessage(),
                    ]);
                }

                if (!$inserted) {
                    $exists = $db->table('user_favorites')
                        ->where('user_id', $userId)
                        ->where('item_id', $itemId)
                        ->countAllResults() > 0;

                    if (!$exists) {
                        $error = $db->error();
                        log_message('error', '[Favorites] Échec ajout favori user={user}, item={item}: {message}', [
                            'user' => $userId,
                            'item' => $itemId,
                            'message' => $error['message'] ?? 'Erreur SQL inconnue',
                        ]);

                        return $this->jsonError(500, 'Impossible d’enregistrer ce favori.');
                    }
                }
            }
        } else {
            $deleted = $db->table('user_favorites')
                ->where('user_id', $userId)
                ->where('item_id', $itemId)
                ->delete();

            if (false === $deleted) {
                $error = $db->error();
                log_message('error', '[Favorites] Échec retrait favori user={user}, item={item}: {message}', [
                    'user' => $userId,
                    'item' => $itemId,
                    'message' => $error['message'] ?? 'Erreur SQL inconnue',
                ]);

                return $this->jsonError(500, 'Impossible de retirer ce favori.');
            }
        }

        return $this->response->setJSON([
            'success' => true,
            'item_id' => (int) $itemId,
            'favorite' => $favorite,
            'csrf_token' => csrf_hash(),
        ]);
    }

    private function jsonError(int $status, string $message)
    {
        return $this->response->setStatusCode($status)->setJSON([
            'success' => false,
            'message' => $message,
            'csrf_token' => csrf_hash(),
        ]);
    }
}
