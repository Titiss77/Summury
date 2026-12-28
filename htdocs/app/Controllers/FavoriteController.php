<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Libraries\FavoriteStore;
use CodeIgniter\HTTP\ResponseInterface;

class FavoriteController extends BaseController
{
    private FavoriteStore $favorites;

    public function __construct()
    {
        $this->favorites = new FavoriteStore();
    }

    /**
     * Retourne uniquement les favoris du compte authentifié.
     */
    public function index(): ResponseInterface
    {
        $userId = $this->currentUserId();
        if (null === $userId) {
            return $this->response->setStatusCode(401)->setJSON([
                'success' => false,
                'error' => 'Connexion requise.',
            ]);
        }

        if (!db_connect()->tableExists('user_favorites')) {
            return $this->response->setStatusCode(503)->setJSON([
                'success' => false,
                'error' => 'Les favoris ne sont pas encore initialisés. Exécutez les migrations.',
            ]);
        }

        return $this->response->setHeader('Cache-Control', 'no-store, no-cache, must-revalidate')
            ->setJSON([
                'success' => true,
                'favorites' => $this->favorites->getForUser($userId),
            ])
        ;
    }

    /**
     * Définit explicitement l'état favori d'une carte (opération idempotente).
     */
    public function set(string $itemId): ResponseInterface
    {
        $userId = $this->currentUserId();
        if (null === $userId) {
            return $this->response->setStatusCode(401)->setJSON([
                'success' => false,
                'error' => 'Session expirée. Veuillez vous reconnecter.',
            ]);
        }

        if (!db_connect()->tableExists('user_favorites')) {
            return $this->response->setStatusCode(503)->setJSON([
                'success' => false,
                'error' => 'Les favoris ne sont pas encore initialisés. Exécutez les migrations.',
            ]);
        }

        $itemId = (int) $itemId;
        if ($itemId < 1) {
            return $this->response->setStatusCode(400)->setJSON([
                'success' => false,
                'error' => 'Carte invalide.',
                'csrf_token' => csrf_hash(),
            ]);
        }

        $payload = $this->request->getJSON(true);
        if (!is_array($payload) || !array_key_exists('favorite', $payload) || !is_bool($payload['favorite'])) {
            return $this->response->setStatusCode(400)->setJSON([
                'success' => false,
                'error' => 'État du favori invalide.',
                'csrf_token' => csrf_hash(),
            ]);
        }

        // Une carte privée ne peut être mise en favori que par son propriétaire.
        // Les cartes publiques restent accessibles aux utilisateurs connectés.
        $item = db_connect()->table('item')
            ->select('id')
            ->where('id', $itemId)
            ->where('deleted_at IS NULL', null, false)
            ->where('id_user !=', 0)
            ->groupStart()
            ->where('id_user', $userId)
            ->orGroupStart()
            ->where('is_public', 1)
            ->where('id_division !=', 12)
            ->groupEnd()
            ->groupEnd()
            ->get()
            ->getRowArray()
        ;

        if (!$item) {
            return $this->response->setStatusCode(404)->setJSON([
                'success' => false,
                'error' => 'Carte introuvable ou non accessible.',
                'csrf_token' => csrf_hash(),
            ]);
        }

        $favorite = $payload['favorite'];
        if (!$this->favorites->setForUser($userId, $itemId, $favorite)) {
            log_message('error', '[Favorites] Échec de mise à jour du favori user={user} item={item}', [
                'user' => $userId,
                'item' => $itemId,
            ]);

            return $this->response->setStatusCode(500)->setJSON([
                'success' => false,
                'error' => 'Impossible d’enregistrer ce favori. Réessayez.',
                'csrf_token' => csrf_hash(),
            ]);
        }

        return $this->response->setJSON([
            'success' => true,
            'item_id' => $itemId,
            'favorite' => $favorite,
            'csrf_token' => csrf_hash(),
        ]);
    }

    private function currentUserId(): ?int
    {
        if (!auth()->loggedIn()) {
            return null;
        }

        $userId = (int) auth()->id();

        return $userId > 0 ? $userId : null;
    }
}
