<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Libraries\AvatarCatalog;
use App\Libraries\CsvFormulaSanitizer;
use App\Models\AuditLogModel;
use App\Models\ItemModel;
use App\Models\ItemRevisionModel;

class ProfileController extends BaseController
{
    private const ALLOWED_TABS = ['profile', 'contributions', 'display', 'data', 'security', 'danger'];
    private const ALLOWED_PALETTES = ['gold', 'obsidian', 'midnight', 'emerald', 'ruby', 'rose', 'lime'];
    private const ALLOWED_MODES = ['light', 'dark'];

    public function index()
    {
        $user = auth()->user();
        $userId = (int) $user->id;
        $itemModel = new ItemModel();
        $isAjax = $this->request->isAJAX();

        $requestedTab = (string) ($this->request->getGet('tab') ?? 'profile');
        $activeTab = in_array($requestedTab, self::ALLOWED_TABS, true) ? $requestedTab : 'profile';

        $roleLabel = 'Membre';
        if ($user->inGroup('superadmin')) {
            $roleLabel = 'Super Administrateur';
        } elseif ($user->inGroup('admin')) {
            $roleLabel = 'Administrateur';
        }

        $data = [
            'isAjax' => $isAjax,
            'user' => $user,
            'activeTab' => $activeTab,
            'roleLabel' => $roleLabel,
            'memberSince' => $this->formatMemberSince($user->created_at ?? null),
            'avatarCatalog' => [],
            'avatarTotalCount' => 0,
            'currentAvatarId' => !empty($user->avatar) ? (string) $user->avatar : '',
            'totalItems' => 0,
            'publicItems' => 0,
            'statusAVoir' => 0,
            'statusEnCours' => 0,
            'statusEnPause' => 0,
            'statusTermine' => 0,
            'statusAucun' => 0,
            'totalSeriesEnCours' => 0,
            'totalEpisodesEnCours' => 0,
            'inProgressEnCoursSeries' => [],
            'totalSeriesEnPause' => 0,
            'totalEpisodesEnPause' => 0,
            'inProgressEnPauseSeries' => [],
            'userPublicItems' => [],
            'userRevisions' => [],
            'userReports' => [],
            'deletedItemsCount' => 0,
            'recentLogs' => [],
        ];

        if ('profile' === $activeTab) {
            $stats = $itemModel->getUserProfileStats($userId);
            $series = $itemModel->getUserProfileSeries($userId);

            $data['avatarCatalog'] = AvatarCatalog::getGroupedCatalog();
            $data['avatarTotalCount'] = AvatarCatalog::getTotalCount();
            $data['totalItems'] = $stats['total_items'];
            $data['publicItems'] = $stats['public_items'];
            $data['statusAVoir'] = $stats['status_a_voir'];
            $data['statusEnCours'] = $stats['status_en_cours'];
            $data['statusEnPause'] = $stats['status_en_pause'];
            $data['statusTermine'] = $stats['status_termine'];
            $data['statusAucun'] = $stats['status_aucun'];
            $data['totalSeriesEnCours'] = $stats['total_series_en_cours'];
            $data['totalEpisodesEnCours'] = $stats['total_episodes_en_cours'];
            $data['inProgressEnCoursSeries'] = $series['en_cours'];
            $data['totalSeriesEnPause'] = $stats['total_series_en_pause'];
            $data['totalEpisodesEnPause'] = $stats['total_episodes_en_pause'];
            $data['inProgressEnPauseSeries'] = $series['en_pause'];
        } elseif ('contributions' === $activeTab) {
            $data['userPublicItems'] = $itemModel
                ->where('id_user', $userId)
                ->whereIn('is_public', [1, 2])
                ->orderBy('updated_at', 'DESC')
                ->findAll()
            ;

            $data['userRevisions'] = db_connect()->table('item_revisions ir')
                ->select('ir.id, ir.original_item_id, ir.titre, ir.revision_status, i.titre AS original_titre')
                ->join('item i', 'ir.original_item_id = i.id', 'left')
                ->where('ir.id_user', $userId)
                ->orderBy('ir.id', 'DESC')
                ->limit(25)
                ->get()
                ->getResultArray()
            ;

            $data['userReports'] = (new AuditLogModel())
                ->where('user_id', $userId)
                ->where('action', 'Signalement Utilisateur')
                ->orderBy('created_at', 'DESC')
                ->findAll(20)
            ;
        } elseif ('data' === $activeTab) {
            $data['totalItems'] = $itemModel
                ->where('id_user', $userId)
                ->countAllResults()
            ;

            $data['deletedItemsCount'] = (new ItemModel())
                ->onlyDeleted()
                ->where('id_user', $userId)
                ->countAllResults()
            ;
        } elseif ('security' === $activeTab) {
            $data['recentLogs'] = (new AuditLogModel())
                ->where('user_id', $userId)
                ->orderBy('created_at', 'DESC')
                ->findAll(15)
            ;
        }

        return view('profile/index', $data);
    }

    public function updateTheme()
    {
        $user = auth()->user();
        $userId = (int) $user->id;

        if (str_contains((string) $this->request->getHeaderLine('Content-Type'), 'application/json')) {
            $payload = $this->request->getJSON(true);
            $palette = is_array($payload) ? trim((string) ($payload['palette'] ?? '')) : '';
            $mode = is_array($payload) ? trim((string) ($payload['mode'] ?? '')) : '';
        } else {
            $palette = trim((string) ($this->request->getPost('palette') ?? ''));
            $mode = trim((string) ($this->request->getPost('mode') ?? ''));
        }

        if (!in_array($palette, self::ALLOWED_PALETTES, true) || !in_array($mode, self::ALLOWED_MODES, true)) {
            return $this->response->setStatusCode(400)->setJSON([
                'success' => false,
                'message' => 'Thème invalide.',
                'csrf_token' => csrf_hash(),
            ]);
        }

        $db = db_connect();

        try {
            $updated = $db->table('users')
                ->where('id', $userId)
                ->update([
                    'theme_palette' => $palette,
                    'theme_mode' => $mode,
                ])
            ;

            if (false === $updated) {
                $dbError = $db->error();

                throw new \RuntimeException($dbError['message'] ?? 'Échec de la requête UPDATE.');
            }
        } catch (\Throwable $e) {
            log_message('error', '[Theme] Erreur sauvegarde thème utilisateur {id}: {message}', [
                'id' => $userId,
                'message' => $e->getMessage(),
            ]);

            return $this->response->setStatusCode(500)->setJSON([
                'success' => false,
                'message' => 'Impossible d\'enregistrer le thème en base.',
                'csrf_token' => csrf_hash(),
            ]);
        }

        return $this->response->setJSON([
            'success' => true,
            'palette' => $palette,
            'mode' => $mode,
            'csrf_token' => csrf_hash(),
        ]);
    }

    public function updateAvatar()
    {
        $user = auth()->user();
        $userId = (int) $user->id;
        $isAjax = $this->request->isAJAX();

        $rawAvatar = null;
        if (str_contains((string) $this->request->getHeaderLine('Content-Type'), 'application/json')) {
            $json = $this->request->getJSON(true);
            $rawAvatar = is_array($json) ? ($json['avatar'] ?? '') : '';
        } else {
            $rawAvatar = $this->request->getPost('avatar') ?? '';
        }

        $avatarStr = trim((string) $rawAvatar);

        if ('' !== $avatarStr && !AvatarCatalog::isValid($avatarStr)) {
            if ($isAjax) {
                return $this->response->setStatusCode(400)->setJSON([
                    'success' => false,
                    'message' => 'Avatar invalide.',
                    'csrf_token' => csrf_hash(),
                ]);
            }

            return redirect()->to('p')->with('error', 'Avatar sélectionné invalide.');
        }

        $db = db_connect();
        $finalAvatarId = '' === $avatarStr ? null : (int) $avatarStr;

        try {
            $updated = $db->table('users')
                ->where('id', $userId)
                ->update(['avatar' => $finalAvatarId])
            ;

            if (false === $updated) {
                $dbError = $db->error();

                throw new \RuntimeException($dbError['message'] ?? 'Échec de la requête UPDATE.');
            }

            $label = null !== $finalAvatarId ? "avatar #{$finalAvatarId}" : 'initiale par défaut';
            (new AuditLogModel())->logAction('Modification Avatar', "L'utilisateur ID {$userId} a changé son avatar ({$label}).");
        } catch (\Throwable $e) {
            log_message('error', '[Avatar] Erreur mise à jour avatar utilisateur {id}: {message}', [
                'id' => $userId,
                'message' => $e->getMessage(),
            ]);

            if ($isAjax) {
                return $this->response->setStatusCode(500)->setJSON([
                    'success' => false,
                    'message' => 'Impossible de mettre à jour votre avatar.',
                    'csrf_token' => csrf_hash(),
                ]);
            }

            return redirect()->to('p')->with('error', 'Impossible de mettre à jour votre avatar.');
        }

        $message = null !== $finalAvatarId
            ? 'Avatar mis à jour avec succès.'
            : 'Avatar réinitialisé.';

        if ($isAjax) {
            return $this->response->setJSON([
                'success' => true,
                'avatar' => null !== $finalAvatarId ? (string) $finalAvatarId : '',
                'avatar_url' => AvatarCatalog::getUrlById($finalAvatarId),
                'initial' => mb_strtoupper(mb_substr((string) ($user->username ?? 'U'), 0, 1)),
                'message' => $message,
                'csrf_token' => csrf_hash(),
            ]);
        }

        return redirect()->to('p')->with('message', $message);
    }

    public function exportData(string $format)
    {
        $format = strtolower(trim($format));
        if (!in_array($format, ['json', 'csv'], true)) {
            return redirect()->to('p?tab=data')->with('error', "Format d'export non pris en charge.");
        }

        $userId = (int) auth()->id();
        $rows = db_connect()->table('item i')
            ->select('i.id, d.nom AS division, i.sous_categorie, i.titre, i.status, i.is_public, i.saison, i.total_saisons, i.episode, i.total_episodes, i.date_sortie, i.lien, i.image, i.description, i.created_at, i.updated_at')
            ->join('division d', 'i.id_division = d.id', 'left')
            ->where('i.id_user', $userId)
            ->where('i.deleted_at IS NULL', null, false)
            ->orderBy('i.id_division', 'ASC')
            ->orderBy('i.position', 'ASC')
            ->get()
            ->getResultArray()
        ;

        (new AuditLogModel())->logAction('Export Données', 'Export de la collection au format '.strtoupper($format).' ('.count($rows).' carte(s)).');

        $dateSuffix = date('Y-m-d');

        if ('json' === $format) {
            $payload = json_encode([
                'exported_at' => date('c'),
                'username' => auth()->user()->username,
                'count' => count($rows),
                'items' => $rows,
            ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

            return $this->response
                ->setHeader('Content-Type', 'application/json; charset=UTF-8')
                ->setHeader('Content-Disposition', "attachment; filename=\"collection-{$dateSuffix}.json\"")
                ->setBody((string) $payload)
            ;
        }

        $stream = fopen('php://temp', 'r+');
        fwrite($stream, "\xEF\xBB\xBF");

        $headers = [
            'ID',
            'Division',
            'Sous-catégorie',
            'Titre',
            'Statut',
            'Visibilité',
            'Saison',
            'Total saisons',
            'Épisode',
            'Total épisodes',
            'Date de sortie',
            'Lien',
            'Image',
            'Description',
            'Créée le',
            'Modifiée le',
        ];
        fputcsv($stream, $headers, ';');

        foreach ($rows as $row) {
            $visibility = match ((int) ($row['is_public'] ?? 0)) {
                1 => 'Publique',
                2 => 'En attente',
                default => 'Privée',
            };

            $csvValues = [
                $row['id'] ?? '',
                $row['division'] ?? '',
                $row['sous_categorie'] ?? '',
                $row['titre'] ?? '',
                $row['status'] ?? '',
                $visibility,
                $row['saison'] ?? '',
                $row['total_saisons'] ?? '',
                $row['episode'] ?? '',
                $row['total_episodes'] ?? '',
                $row['date_sortie'] ?? '',
                $row['lien'] ?? '',
                $row['image'] ?? '',
                $row['description'] ?? '',
                $row['created_at'] ?? '',
                $row['updated_at'] ?? '',
            ];
            $csvValues = array_map([CsvFormulaSanitizer::class, 'sanitizeCell'], $csvValues);
            fputcsv($stream, $csvValues, ';');
        }

        rewind($stream);
        $csvContent = stream_get_contents($stream);
        fclose($stream);

        return $this->response
            ->setHeader('Content-Type', 'text/csv; charset=UTF-8')
            ->setHeader('Content-Disposition', "attachment; filename=\"collection-{$dateSuffix}.csv\"")
            ->setBody((string) $csvContent)
        ;
    }

    public function updatePassword()
    {
        $rules = [
            'current_password' => 'required',
            'new_password' => 'required|min_length[12]',
            'confirm_password' => 'required|matches[new_password]',
        ];

        if (!$this->validate($rules)) {
            return redirect()->to('p?tab=security')->with('errors', $this->validator->getErrors());
        }

        $users = auth()->getProvider();
        $user = auth()->user();

        $credentials = [
            'email' => $user->email,
            'password' => $this->request->getPost('current_password'),
        ];
        $authenticator = auth('session')->getAuthenticator();
        $result = $authenticator->check($credentials);

        if (!$result->isOK()) {
            return redirect()->to('p?tab=security')->with('error', 'Le mot de passe actuel est incorrect.');
        }

        $user->password = $this->request->getPost('new_password');
        if (!$users->save($user)) {
            return redirect()->to('p?tab=security')->with('error', "Impossible d'enregistrer le nouveau mot de passe. Réessayez.");
        }

        $audit = new AuditLogModel();
        $audit->logAction('Modification Profil', "L'utilisateur ID {$user->id} a modifié son mot de passe.");

        return redirect()->to('p?tab=security')->with('message', 'Votre mot de passe a été mis à jour avec succès.');
    }

    public function updateEmail()
    {
        $user = auth()->user();
        $newEmail = $this->request->getPost('new_email');

        if ($newEmail === $user->email) {
            return redirect()->to('p?tab=security')->with('message', 'Cette adresse e-mail est déjà la vôtre.');
        }

        $rules = [
            'new_email' => 'required|valid_email|is_unique[auth_identities.secret]',
            'password_for_email' => 'required',
        ];

        if (!$this->validate($rules)) {
            return redirect()->to('p?tab=security')->with('errors', $this->validator->getErrors());
        }

        $users = auth()->getProvider();
        $credentials = [
            'email' => $user->email,
            'password' => $this->request->getPost('password_for_email'),
        ];
        $authenticator = auth('session')->getAuthenticator();
        $result = $authenticator->check($credentials);

        if (!$result->isOK()) {
            return redirect()->to('p?tab=security')->with('error', 'Le mot de passe actuel est incorrect.');
        }

        $oldEmail = $user->email;
        $user->fill(['email' => $newEmail]);
        if (!$users->save($user)) {
            return redirect()->to('p?tab=security')->with('error', "Impossible d'enregistrer la nouvelle adresse e-mail. Réessayez.");
        }

        $audit = new AuditLogModel();
        $audit->logAction('Modification Profil', "L'utilisateur ID {$user->id} a modifié son adresse e-mail ('{$oldEmail}' -> '{$newEmail}').");

        return redirect()->to('p?tab=security')->with('message', 'Votre adresse e-mail a été mise à jour avec succès.');
    }

    public function deleteAccount()
    {
        $user = auth()->user();
        $userId = (int) $user->id;

        // L'identifiant 1 est réservé au compte propriétaire des contenus transférés à l'administration.
        if (1 === $userId) {
            return redirect()->to('p?tab=danger')->with('error', 'Le compte administrateur principal ne peut pas être supprimé.');
        }

        $rules = [
            'password_for_deletion' => 'required',
        ];

        if (!$this->validate($rules)) {
            return redirect()->to('p?tab=danger')->with('error', 'Le mot de passe est requis pour supprimer le compte.');
        }

        $credentials = [
            'email' => $user->email,
            'password' => $this->request->getPost('password_for_deletion'),
        ];
        $authenticator = auth('session')->getAuthenticator();
        $result = $authenticator->check($credentials);

        if (!$result->isOK()) {
            return redirect()->to('p?tab=danger')->with('error', 'Mot de passe incorrect. Suppression annulée.');
        }

        $db = db_connect();
        $db->transBegin();

        try {
            $itemModel = new ItemModel();

            if (!$itemModel->builder()
                ->where('id_user', $userId)
                ->where('is_public', 1)
                ->update(['id_user' => 1])) {
                throw new \RuntimeException('Échec du transfert des cartes publiques.');
            }

            $ownedItemRows = $db->table('item')
                ->select('id')
                ->where('id_user', $userId)
                ->get()
                ->getResultArray()
            ;
            $ownedItemIds = array_map(
                static fn (array $row): int => (int) $row['id'],
                $ownedItemRows
            );

            if ($db->tableExists('private_message_item_copies')) {
                $copyMappings = $db->table('private_message_item_copies')
                    ->groupStart()
                    ->where('recipient_id', $userId)
                ;
                if ([] !== $ownedItemIds) {
                    $copyMappings->orWhereIn('item_id', $ownedItemIds);
                }
                if (!$copyMappings->groupEnd()->delete()) {
                    throw new \RuntimeException('Échec de la suppression des références de cartes partagées.');
                }
            }

            if (!$itemModel->builder()
                ->where('id_user', $userId)
                ->delete()) {
                throw new \RuntimeException('Échec de la suppression des cartes privées.');
            }

            $revisionModel = new ItemRevisionModel();
            if (!$revisionModel->where('id_user', $userId)->delete()) {
                throw new \RuntimeException('Échec de la suppression des révisions.');
            }

            // Les favoris du compte et ceux qui pointent vers ses cartes privées sont supprimés.
            if ($db->tableExists('user_favorites')) {
                $favoriteRows = $db->table('user_favorites')
                    ->groupStart()
                    ->where('user_id', $userId)
                ;
                if ([] !== $ownedItemIds) {
                    $favoriteRows->orWhereIn('item_id', $ownedItemIds);
                }
                if (!$favoriteRows->groupEnd()->delete()) {
                    throw new \RuntimeException('Échec de la suppression des favoris du compte.');
                }
            }

            // Nettoie les abonnements si le système communautaire est installé.
            if ($db->tableExists('community_follows')) {
                if (!$db->table('community_follows')
                    ->groupStart()
                    ->where('follower_id', $userId)
                    ->orWhere('followed_id', $userId)
                    ->groupEnd()
                    ->delete()) {
                    throw new \RuntimeException('Échec de la suppression des abonnements.');
                }
            }

            // Supprime les conversations et leurs messages si la messagerie est installée.
            if ($db->tableExists('private_conversations') && $db->tableExists('private_messages')) {
                $conversationRows = $db->table('private_conversations')
                    ->select('id')
                    ->groupStart()
                    ->where('user_one_id', $userId)
                    ->orWhere('user_two_id', $userId)
                    ->groupEnd()
                    ->get()
                    ->getResultArray()
                ;

                $conversationIds = array_map(
                    static fn (array $row): int => (int) $row['id'],
                    $conversationRows
                );

                if ([] !== $conversationIds) {
                    if ($db->tableExists('private_message_item_copies')) {
                        $messageRows = $db->table('private_messages')
                            ->select('id')
                            ->whereIn('conversation_id', $conversationIds)
                            ->get()
                            ->getResultArray()
                        ;

                        $messageIds = array_map(
                            static fn (array $row): int => (int) $row['id'],
                            $messageRows
                        );

                        if ([] !== $messageIds && !$db->table('private_message_item_copies')
                            ->whereIn('message_id', $messageIds)
                            ->delete()) {
                            throw new \RuntimeException('Échec de la suppression des copies de cartes des messages.');
                        }
                    }

                    if (!$db->table('private_messages')->whereIn('conversation_id', $conversationIds)->delete()) {
                        throw new \RuntimeException('Échec de la suppression des messages privés.');
                    }
                    if (!$db->table('private_conversations')->whereIn('id', $conversationIds)->delete()) {
                        throw new \RuntimeException('Échec de la suppression des conversations.');
                    }
                }
            }

            $audit = new AuditLogModel();
            $audit->logAction('Suppression Compte', "L'utilisateur ID {$userId} ({$user->username}) a supprimé son compte définitivement. Ses cartes publiques ont été transférées à l'administration.");

            // Shield stocke les e-mails et les méthodes d'authentification dans
            // auth_identities, séparément de la ligne users. La suppression du
            // User ne supprime pas systématiquement ces identités : elles
            // continueraient donc à réserver l'adresse e-mail (et les tokens).
            if (!$db->tableExists('auth_identities')) {
                throw new \RuntimeException('La table des identités Shield est introuvable.');
            }

            if (!$db->table('auth_identities')->where('user_id', $userId)->delete()) {
                throw new \RuntimeException('Échec de la suppression des identifiants d’authentification.');
            }

            $users = auth()->getProvider();
            if (!$users->delete($userId, true)) {
                throw new \RuntimeException('Échec de la suppression du compte utilisateur.');
            }

            if (false === $db->transStatus()) {
                throw new \RuntimeException('La transaction de suppression du compte a échoué.');
            }

            $db->transCommit();
        } catch (\Throwable $e) {
            $db->transRollback();
            log_message('error', '[Profile] Suppression compte {id} annulée : {message}', [
                'id' => $userId,
                'message' => $e->getMessage(),
            ]);

            return redirect()->to('p?tab=danger')->with('error', 'Impossible de supprimer le compte. Aucune suppression partielle n’a été conservée.');
        }

        auth()->logout();

        return redirect()->to('/')->with('message', 'Votre compte a été définitivement supprimé. Vos cartes publiques ont été conservées et anonymisées.');
    }

    private function formatMemberSince(mixed $createdAt): string
    {
        if (empty($createdAt)) {
            return 'Membre vérifié';
        }

        $timestamp = is_object($createdAt) && method_exists($createdAt, 'getTimestamp')
            ? $createdAt->getTimestamp()
            : strtotime((string) $createdAt);

        if (false === $timestamp) {
            return 'Membre vérifié';
        }

        $months = [
            1 => 'janvier',
            2 => 'février',
            3 => 'mars',
            4 => 'avril',
            5 => 'mai',
            6 => 'juin',
            7 => 'juillet',
            8 => 'août',
            9 => 'septembre',
            10 => 'octobre',
            11 => 'novembre',
            12 => 'décembre',
        ];

        $monthName = $months[(int) date('n', $timestamp)] ?? '';

        return 'Depuis '.$monthName.' '.date('Y', $timestamp);
    }
}
