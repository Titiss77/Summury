<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Entities\Item;
use App\Libraries\AtomicRateLimiter;
use App\Libraries\ExternalUrlGuard;
use App\Models\AuditLogModel;
use App\Models\CronLogModel;
use App\Models\ItemModel;
use App\Models\ItemRevisionModel;
use App\Models\SiteConfigModel;
use App\Models\StatutModel;
use App\Models\WhitelistModel;
use CodeIgniter\Exceptions\PageNotFoundException;
use Config\Services;

class ItemController extends BaseController
{
    private const USER_REPORT_LIMIT_PER_HOUR = 3;
    private const USER_REPORT_LIMIT_PER_DAY = 21;
    private const IP_REPORT_LIMIT_PER_HOUR = 7;
    private const IP_REPORT_LIMIT_PER_DAY = 49;

    private ItemModel $model;
    private StatutModel $statutModel;

    public function __construct()
    {
        $this->model = new ItemModel();
        $this->statutModel = new StatutModel();
    }

    /**
     * Affiche le formulaire d'ajout ou de modification d'une carte.
     *
     * @param null|mixed $id
     */
    public function form($id = null)
    {
        $item = null;
        if (null !== $id) {
            $item = $this->model->find($id);
            if (!$this->canManageItem($item)) {
                throw PageNotFoundException::forPageNotFound();
            }
        }

        $userId = auth()->loggedIn() ? auth()->id() : null;
        $subCategoriesByDivision = [];

        if ($userId) {
            $rows = $this->model->builder()
                ->select('id_division, sous_categorie')
                ->where('id_user', $userId)
                ->where('deleted_at IS NULL', null, false)
                ->where('sous_categorie IS NOT NULL', null, false)
                ->where('sous_categorie !=', '')
                ->groupBy('id_division, sous_categorie')
                ->orderBy('sous_categorie', 'ASC')
                ->get()
                ->getResultArray()
            ;

            foreach ($rows as $row) {
                $divId = (int) $row['id_division'];
                $subName = trim((string) $row['sous_categorie']);
                if ('' !== $subName) {
                    $subCategoriesByDivision[$divId][] = $subName;
                }
            }
        }

        $data = [
            'headers' => [],
            'divisions' => $this->model->getDivisions(),
            'subCategoriesByDivision' => $subCategoriesByDivision,
            'statuts' => $this->statutModel->where('nom !=', 'Public')->orderBy('ordre', 'ASC')->findAll(),
            'item' => $item,
            'view' => 'items/item_form',
            'redirect_url' => old('redirect_url') ?: ($this->request->getUserAgent()->getReferrer() ?? site_url('/')),
        ];

        return view('items/item_form', $data);
    }

    /**
     * Gère la sauvegarde (création ou mise à jour) d'une carte.
     */
    public function save()
    {
        if ($this->request->is('post')) {
            if (!auth()->loggedIn()) {
                return redirect()->to('z');
            }

            $rules = [
                'titre' => 'required|max_length[100]',
                'id' => 'permit_empty|is_natural_no_zero|is_not_unique[item.id]',
                'id_division' => 'required|is_natural_no_zero|is_not_unique[division.id]',
                'status' => 'required|is_not_unique[statuts.nom]',
                'saison' => 'permit_empty|is_natural|less_than_equal_to[1000000]',
                'total_saisons' => 'permit_empty|is_natural|less_than_equal_to[1000000]',
                'episode' => 'permit_empty|is_natural|less_than_equal_to[1000000]',
                'total_episodes' => 'permit_empty|is_natural|less_than_equal_to[1000000]',
                'sous_categorie_select' => 'permit_empty|max_length[255]',
                'sous_categorie_new' => 'permit_empty|max_length[255]',
                'description' => 'permit_empty|max_length[10000]',
                'image' => 'permit_empty|max_length[255]',
                'lien' => 'permit_empty|max_length[2048]',
                'date_sortie' => 'permit_empty|valid_date[Y-m-d\TH:i]',
            ];

            if (!$this->validate($rules)) {
                return redirect()->back()->withInput()->with('error', 'Erreur dans le formulaire.');
            }

            $data = $this->request->getPost();

            // Normalise et valide le lien avant toute écriture. Les marqueurs
            // de saison/épisode sont remplacés temporairement pour valider l'URL.
            $rawLink = $data['lien'] ?? '';
            if (!is_string($rawLink)) {
                return redirect()->back()->withInput()->with('error', 'Le lien doit être une URL valide.');
            }
            $rawLink = trim($rawLink);
            if ('' !== $rawLink) {
                $validationLink = str_replace(
                    ['{ep4}', '{ep3}', '{ep2}', '{ep}', '{s}'],
                    ['0001', '001', '01', '1', '1'],
                    $rawLink
                );
                if (preg_match('/[{}]/', $validationLink)
                    || (!ExternalUrlGuard::isPublicHttpUrl($validationLink)
                        && !ExternalUrlGuard::isLocalHttpUrl($validationLink))) {
                    return redirect()->back()->withInput()->with('error', 'Le lien doit être une URL HTTP(S) publique ou locale valide. Vérifie aussi les marqueurs {s}, {ep}, {ep2}, {ep3} ou {ep4}.');
                }
                $data['lien'] = $rawLink;
            } else {
                $data['lien'] = null;
            }

            $hasLocalUrl = '' !== $rawLink && ExternalUrlGuard::isLocalHttpUrl(
                str_replace(
                    ['{ep4}', '{ep3}', '{ep2}', '{ep}', '{s}'],
                    ['0001', '001', '01', '1', '1'],
                    $rawLink
                )
            );

            $rawImage = $data['image'] ?? '';
            if (!is_string($rawImage)) {
                return redirect()->back()->withInput()->with('error', 'L’image doit être une URL HTTP(S) valide.');
            }
            if ('' !== trim($rawImage)) {
                $rawImage = trim($rawImage);
                $isLocalImage = ExternalUrlGuard::isLocalHttpUrl($rawImage);
                if (!$isLocalImage
                    && (!ExternalUrlGuard::isPublicHttpUrl($rawImage)
                        || null === ExternalUrlGuard::pinnedPublicRequestOptions($rawImage))) {
                    return redirect()->back()->withInput()->with('error', 'L’image doit être une URL HTTP(S) publique ou locale valide.');
                }
                $hasLocalUrl = $hasLocalUrl || $isLocalImage;
                $data['image'] = $rawImage;
            } elseif ('' === trim((string) $rawImage)) {
                $data['image'] = null;
            }

            $id = $this->request->getPost('id');
            $suggestionSelected = '1' === $this->request->getPost('api_suggestion_selected');
            unset($data['api_suggestion_selected']);
            $isAdmin = auth()->user()->inGroup('admin', 'superadmin');
            $isSuperAdmin = auth()->user()->inGroup('superadmin');
            $audit = new AuditLogModel();

            $wantsPublic = $this->request->getPost('is_public');
            $data['is_public'] = $wantsPublic ? ($isSuperAdmin ? 1 : 2) : 0;
            if (ItemModel::PERSONAL_DIVISION_ID === (int) ($data['id_division'] ?? 0) || $hasLocalUrl) {
                // Une carte qui dépend d'un serveur local ne peut pas être partagée.
                // Cette règle est appliquée côté serveur, même si le POST force is_public.
                $data['is_public'] = 0;
            }

            $releaseDate = $this->request->getPost('date_sortie');
            $data['date_sortie'] = empty($releaseDate) ? null : str_replace('T', ' ', (string) $releaseDate).':00';

            $data['saison'] = ('' === $this->request->getPost('saison')) ? null : $this->request->getPost('saison');
            $data['total_saisons'] = ('' === $this->request->getPost('total_saisons')) ? null : $this->request->getPost('total_saisons');
            $data['episode'] = ('' === $this->request->getPost('episode')) ? null : $this->request->getPost('episode');
            $data['total_episodes'] = ('' === $this->request->getPost('total_episodes')) ? null : $this->request->getPost('total_episodes');

            $sousCatSelect = $this->request->getPost('sous_categorie_select');
            $sousCatNew = $this->request->getPost('sous_categorie_new');

            if ('__NEW__' === $sousCatSelect) {
                $data['sous_categorie'] = empty($sousCatNew) ? null : trim((string) $sousCatNew);
            } else {
                $data['sous_categorie'] = empty($sousCatSelect) ? null : trim((string) $sousCatSelect);
            }

            if (1 == $data['is_public']) {
                $data['status'] = 'Public';
            } elseif (0 == $data['is_public']) {
                if (empty($data['status']) || 'Public' === $data['status']) {
                    $data['status'] = 'Aucun';
                }
            }

            $existing = null;
            $adminDeadLinkUpdate = false;
            if ($id) {
                $existing = $this->model->find($id);
                if ($existing) {
                    $data['id_user'] = $existing->id_user;
                    $adminDeadLinkUpdate = $isAdmin
                        && in_array((string) ($existing->link_status ?? 'ok'), ['dead', 'reported'], true)
                        && (string) ($existing->lien ?? '') !== (string) ($data['lien'] ?? '');

                    if ($adminDeadLinkUpdate) {
                        $data['link_status'] = 'ok';
                    }
                }
            } else {
                $data['id_user'] = auth()->id();
            }

            $backUrl = $this->getSafeReturnUrl($this->request->getPost('redirect_url'));

            if ($id) {
                $canEdit = $existing && ((int) $existing->id_user === (int) auth()->id() || $isAdmin);

                if (!$canEdit) {
                    $audit->logAction('Violation Accès', "Tentative non autorisée de modification sur la carte ID {$id}.");

                    return redirect()->back()->with('error', "Vous n'avez pas les droits pour modifier cette carte.");
                }

                if (1 == $existing->is_public && 0 != $data['is_public'] && !$isSuperAdmin) {
                    // Le schéma item_revisions ne stocke pas id_division :
                    // refuser le changement plutôt que de l'ignorer silencieusement.
                    if ((int) $data['id_division'] !== (int) $existing->id_division) {
                        return redirect()->back()->withInput()->with('error', 'Le déplacement d’une carte publique vers une autre division doit être effectué directement par un SuperAdmin.');
                    }

                    $revisionModel = new ItemRevisionModel();
                    $existingRevision = $revisionModel->where('original_item_id', $id)->where('revision_status', 'pending')->first();

                    $revisionData = [
                        'original_item_id' => $id,
                        'id_user' => auth()->id(),
                        'titre' => $data['titre'],
                        'sous_categorie' => $data['sous_categorie'],
                        'status' => $data['status'],
                        'image' => $data['image'],
                        'lien' => $data['lien'] ?? null,
                        'description' => $data['description'] ?? null,
                        'episode' => $data['episode'] ?? null,
                        'total_episodes' => $data['total_episodes'] ?? null,
                        'saison' => $data['saison'] ?? null,
                        'total_saisons' => $data['total_saisons'] ?? null,
                        'position' => $existing->position,
                        'date_sortie' => $data['date_sortie'],
                        'revision_status' => 'pending',
                    ];

                    if ($existingRevision) {
                        $revisionData['id'] = $existingRevision['id'];
                    }

                    if (!$revisionModel->save($revisionData)) {
                        log_message('error', '[Item] Échec enregistrement révision carte {id}: {errors}', [
                            'id' => $id,
                            'errors' => json_encode($revisionModel->errors(), JSON_UNESCAPED_UNICODE),
                        ]);

                        return redirect()->back()->withInput()->with('error', 'Impossible d’enregistrer votre proposition. Aucune modification n’a été confirmée.');
                    }
                    $actionLog = $existingRevision ? 'Mise à jour Draft' : 'Soumission Draft';
                    $audit->logAction($actionLog, "L'utilisateur a proposé une modification pour la carte publique ID {$id} ('{$existing->titre}').");

                    return redirect()->to($this->appendReturnContext($backUrl, (int) $existing->id_division, null, 'card-'.$id))->with('message', 'Votre modification a été soumise au SuperAdmin pour validation.');
                }

                $item = new Item($data);
                $progressChanged = !$existing;

                if ($existing) {
                    foreach (['titre', 'saison', 'episode', 'total_episodes', 'total_saisons'] as $field) {
                        if ((string) ($data[$field] ?? '') !== (string) ($existing->{$field} ?? '')) {
                            $progressChanged = true;

                            break;
                        }
                    }
                }

                if (($suggestionSelected || $existing) && $progressChanged && null !== $data['saison'] && null !== $data['episode']) {
                    // En édition, préserver les compteurs si TMDB/Jikan est indisponible.
                    if ($existing) {
                        $item->episode_global = $existing->episode_global;
                        $item->total_episodes_global = $existing->total_episodes_global;
                    }
                    $globalData = $this->syncGlobalEpisodesWithTMDB($item, false);
                    $item->episode_global = $globalData['episode_global'];
                    $item->total_episodes_global = $globalData['total_episodes_global'];
                    if (isset($globalData['total_episodes'])) {
                        $item->total_episodes = $globalData['total_episodes'];
                    }
                }

                if (!$this->model->save($item)) {
                    log_message('error', '[Item] Échec mise à jour carte {id}: {errors}', [
                        'id' => $id,
                        'errors' => json_encode($this->model->errors(), JSON_UNESCAPED_UNICODE),
                    ]);

                    return redirect()->back()->withInput()->with('error', 'Impossible d’enregistrer les modifications de cette carte.');
                }

                if ($adminDeadLinkUpdate && $existing) {
                    $this->handleAdminDeadLinkUpdate(
                        (string) ($existing->lien ?? ''),
                        (string) ($data['lien'] ?? '')
                    );
                }

                $statutVisibility = 1 == $data['is_public'] ? 'Publique' : 'Privée';
                $audit->logAction('Mise à jour Carte', "Modification de la carte ID {$id} ('{$data['titre']}'). Visibilité : {$statutVisibility}.");

                if (1 == $existing->is_public && 0 == $data['is_public']) {
                    (new ItemRevisionModel())->where('original_item_id', $id)->where('revision_status', 'pending')->delete();
                    $audit->logAction('Nettoyage Draft', "Passage en privée de la carte ID {$id} : Suppression automatique des drafts en attente.");
                }
            } else {
                $maxPosition = $this->model->where('id_division', $data['id_division'])->where('id_user', $data['id_user'])->selectMax('position')->get()->getRow()->position;
                $data['position'] = (null !== $maxPosition) ? ((int) $maxPosition + 1) : 0;

                $item = new Item($data);
                // Ne récupère les totaux globaux que si l'utilisateur a choisi une suggestion.
                if ($suggestionSelected && null !== $data['saison'] && null !== $data['episode']) {
                    $globalData = $this->syncGlobalEpisodesWithTMDB($item, true);
                    $item->episode_global = $globalData['episode_global'];
                    $item->total_episodes_global = $globalData['total_episodes_global'];
                    if (isset($globalData['total_episodes'])) {
                        $item->total_episodes = $globalData['total_episodes'];
                    }
                }

                if (!$this->model->save($item)) {
                    log_message('error', '[Item] Échec création carte: {errors}', [
                        'errors' => json_encode($this->model->errors(), JSON_UNESCAPED_UNICODE),
                    ]);

                    return redirect()->back()->withInput()->with('error', 'Impossible d’enregistrer cette carte. Vérifie les informations saisies.');
                }
                $newId = (int) $this->model->getInsertID();
                if ($newId <= 0) {
                    log_message('error', '[Item] Création carte sans identifiant retourné.');

                    return redirect()->back()->withInput()->with('error', 'La carte n’a pas pu être créée.');
                }

                $statutVisibility = 2 == $data['is_public'] ? 'En attente' : (1 == $data['is_public'] ? 'Publique' : 'Privée');
                $audit->logAction('Création Carte', "Création de la carte ID {$newId} ('{$data['titre']}'). Visibilité initiale: {$statutVisibility}.");
            }

            if ($this->request->getPost('save_add_another')) {
                return redirect()->to('m')->with('success', 'Carte enregistrée. Vous pouvez en ajouter une autre.');
            }

            $targetId = $id ?: ($newId ?? '');

            return redirect()->to($this->appendReturnContext(
                $backUrl,
                (int) $data['id_division'],
                !empty($data['sous_categorie']) ? (string) $data['sous_categorie'] : null,
                'card-'.$targetId,
            ))->with('success', 'Carte enregistrée.');
        }
    }

    /**
     * Place une carte dans la corbeille.
     *
     * @param null|mixed $id
     */
    public function delete($id = null)
    {
        if (null !== $id) {
            $item = $this->model->find($id);
            $isAdmin = auth()->user()->inGroup('admin', 'superadmin');

            if ($item && ((int) $item->id_user === (int) auth()->id() || $isAdmin)) {
                $id_div = $item->id_division;
                $titre = $item->titre;

                if (!$this->model->delete($id)) {
                    log_message('error', '[Item] Échec suppression carte {id}: {errors}', [
                        'id' => $id,
                        'errors' => json_encode($this->model->errors(), JSON_UNESCAPED_UNICODE),
                    ]);
                    if ($this->request->isAJAX()) {
                        return $this->response->setStatusCode(500)->setJSON([
                            'success' => false,
                            'error' => 'Impossible de supprimer cette carte.',
                            'csrf_token' => csrf_hash(),
                        ]);
                    }

                    return redirect()->back()->with('error', 'Impossible de supprimer cette carte.');
                }
                (new AuditLogModel())->logAction('Suppression Carte', "Suppression de la carte ID {$id} ('{$titre}').");

                if ($this->request->isAJAX()) {
                    return $this->response->setJSON([
                        'success' => true,
                        'id' => (int) $id,
                        'csrf_token' => csrf_hash(),
                    ]);
                }

                $backUrl = $this->getSafeReturnUrl($this->request->getUserAgent()->getReferrer());

                return redirect()->to($this->appendReturnContext($backUrl, (int) $id_div, null, 'div-'.$id_div));
            }
        }
        if ($this->request->isAJAX()) {
            return $this->response->setStatusCode(404)->setJSON([
                'success' => false,
                'error' => 'Carte introuvable ou accès refusé.',
                'csrf_token' => csrf_hash(),
            ]);
        }

        return redirect()->back();
    }

    /** Bascule rapidement entre En cours et En pause depuis une carte. */
    public function toggleStatus($id)
    {
        $item = $this->model->find($id);
        if (!$this->canManageItem($item)) {
            return $this->response->setStatusCode(403)->setJSON([
                'success' => false,
                'error' => 'Vous ne pouvez pas modifier cette carte.',
                'csrf_token' => csrf_hash(),
            ]);
        }

        $nextStatus = match ((string) $item->status) {
            'En cours' => 'En pause',
            'En pause', 'À voir' => 'En cours',
            default => null,
        };

        if (null === $nextStatus) {
            return $this->response->setStatusCode(422)->setJSON([
                'success' => false,
                'error' => 'Ce statut ne peut pas être modifié depuis la carte.',
                'csrf_token' => csrf_hash(),
            ]);
        }

        if (!$this->model->update($id, ['status' => $nextStatus])) {
            log_message('error', '[Item] Échec changement statut carte {id}: {errors}', [
                'id' => $id,
                'errors' => json_encode($this->model->errors(), JSON_UNESCAPED_UNICODE),
            ]);

            return $this->response->setStatusCode(500)->setJSON([
                'success' => false,
                'error' => 'Impossible d’enregistrer le changement de statut.',
                'csrf_token' => csrf_hash(),
            ]);
        }
        (new AuditLogModel())->logAction(
            'Changement de statut',
            "Carte ID {$id} ('{$item->titre}') : statut passé à {$nextStatus}."
        );

        return $this->response->setJSON([
            'success' => true,
            'status' => $nextStatus,
            'csrf_token' => csrf_hash(),
        ]);
    }

    /**
     * Fournit un jeton CSRF à jour aux pages restées ouvertes longtemps.
     * La route est protégée par le filtre de session.
     */
    public function refreshCsrfToken()
    {
        return $this->response->setHeader('Cache-Control', 'no-store, no-cache, must-revalidate')
            ->setJSON([
                'success' => true,
                'csrf_token' => csrf_hash(),
            ])
        ;
    }

    /**
     * Incrémente rapidement l'épisode depuis le dashboard.
     *
     * @param mixed $id
     */
    public function incrementEpisode($id)
    {
        $item = $this->model->find($id);

        if (!$item) {
            return redirect()->back()->with('error', 'Carte introuvable.');
        }

        if (!$this->canManageItem($item)) {
            if ($this->request->isAJAX()) {
                return $this->response->setStatusCode(403)->setJSON([
                    'success' => false,
                    'error' => 'Vous ne pouvez pas modifier cette carte.',
                    'csrf_token' => csrf_hash(),
                ]);
            }

            return redirect()->back()->with('error', 'Vous ne pouvez pas modifier cette carte.');
        }

        $newEpisode = (int) $item->episode + 1;
        $newSaison = (int) $item->saison;
        $totalEpisodes = (int) $item->total_episodes;
        $totalSaisons = (int) $item->total_saisons;
        $newTotalEpisodes = $totalEpisodes > 0 ? $totalEpisodes : null;
        $updateData = [];

        if ($totalEpisodes > 0 && $newEpisode > $totalEpisodes) {
            if ($totalSaisons > 0 && $newSaison >= $totalSaisons) {
                $updateData['status'] = 'Terminé';
                $newEpisode = $totalEpisodes;
                $updateData['episode'] = $newEpisode;
                $logMessage = "Mise à jour de la carte ID {$id} ('{$item->titre}') : Statut passé à Terminé.";
            } else {
                $newEpisode = 1;
                ++$newSaison;
                $newTotalEpisodes = null;
                $updateData['saison'] = $newSaison;
                $updateData['episode'] = $newEpisode;
                $updateData['total_episodes'] = null;
                $logMessage = "Mise à jour de la carte ID {$id} ('{$item->titre}') : Épisode passé à {$newEpisode} (Saison {$newSaison})";
            }
        } else {
            $updateData['episode'] = $newEpisode;
            $logMessage = "Mise à jour de la carte ID {$id} ('{$item->titre}') : Épisode passé à {$newEpisode}";
        }

        if ('À voir' === $item->status && !isset($updateData['status'])) {
            $updateData['status'] = 'En cours';
        }

        $wasComplete = 'Terminé' === $item->status;
        $justCompleted = ($updateData['status'] ?? null) === 'Terminé';
        $db = db_connect();
        $db->transBegin();

        try {
            if (!$this->model->update($id, $updateData)) {
                throw new \RuntimeException('Échec de mise à jour de la progression : '.json_encode($this->model->errors(), JSON_UNESCAPED_UNICODE));
            }

            if (array_key_exists('saison', $updateData)) {
                $updatedItem = $this->model->find($id);
                if (!$updatedItem) {
                    throw new \RuntimeException('Carte introuvable après mise à jour de la saison.');
                }

                // Conserver l’index global si les API externes sont indisponibles.
                $updatedItem->episode_global = (int) ($item->episode_global ?? $item->episode ?? 0) + 1;
                $updatedItem->total_episodes_global = $item->total_episodes_global;
                $syncData = $this->syncGlobalEpisodesWithTMDB($updatedItem, true);

                if (empty($syncData['total_episodes'])) {
                    $jikanTotal = $this->fetchSeasonEpisodesFromJikan((string) $updatedItem->titre, $newSaison);
                    if (null !== $jikanTotal) {
                        $syncData['total_episodes'] = $jikanTotal;
                    }
                }

                if (!empty($syncData['total_episodes'])) {
                    $newTotalEpisodes = (int) $syncData['total_episodes'];
                }

                if (!$this->model->update($id, $syncData)) {
                    throw new \RuntimeException('Échec de synchronisation de la progression globale : '.json_encode($this->model->errors(), JSON_UNESCAPED_UNICODE));
                }
            } else {
                $newEpisodeGlobal = (int) ($item->episode_global ?? $item->episode ?? 0) + (($wasComplete || $justCompleted) ? 0 : 1);
                $totalGlobal = $item->total_episodes_global ?? $item->total_episodes;
                if (null !== $totalGlobal && (int) $totalGlobal > 0 && $newEpisodeGlobal > (int) $totalGlobal) {
                    $newEpisodeGlobal = (int) $totalGlobal;
                }

                if (!$this->model->update($id, [
                    'episode_global' => $newEpisodeGlobal,
                    'total_episodes_global' => $totalGlobal,
                ])) {
                    throw new \RuntimeException('Échec de mise à jour de la progression globale : '.json_encode($this->model->errors(), JSON_UNESCAPED_UNICODE));
                }
            }

            if (false === $db->transStatus()) {
                throw new \RuntimeException('La transaction de progression a échoué.');
            }

            $db->transCommit();
        } catch (\Throwable $e) {
            $db->transRollback();
            log_message('error', '[Item] Incrémentation carte {id} annulée : {message}', [
                'id' => $id,
                'message' => $e->getMessage(),
            ]);

            if ($this->request->isAJAX()) {
                return $this->response->setStatusCode(500)->setJSON([
                    'success' => false,
                    'error' => 'Impossible d’enregistrer la progression. Aucune modification partielle n’a été conservée.',
                    'csrf_token' => csrf_hash(),
                ]);
            }

            return redirect()->back()->with('error', 'Impossible d’enregistrer la progression.');
        }

        (new AuditLogModel())->logAction('Incrémentation Rapide', $logMessage);

        if ($this->request->isAJAX()) {
            $finalItem = $this->model->find($id);

            return $this->response->setJSON([
                'success' => true,
                'new_episode' => $newEpisode,
                'new_saison' => $newSaison,
                'new_total_episodes' => $newTotalEpisodes,
                'status' => $updateData['status'] ?? $item->status,
                'new_link' => $finalItem ? $finalItem->getFinalLink() : null,
                'csrf_token' => csrf_hash(),
            ]);
        }

        return redirect()->back();
    }

    /**
     * Liste des cartes publiques pouvant être transférées.
     */
    public function checkToGlobal()
    {
        $revisionModel = new ItemRevisionModel();
        $pendingRevisionIds = [];

        if (auth()->loggedIn()) {
            $pendingRevisionIds = array_fill_keys(
                array_map('intval', $revisionModel->where('revision_status', 'pending')->findColumn('original_item_id') ?? []),
                true,
            );
        }

        $supportedDomains = (new SiteConfigModel())->getActiveDomainsCached();

        return view('items/global_items', [
            'items' => $this->model->checkToGlobal(),
            'transferredItems' => auth()->user()->inGroup('admin', 'superadmin')
                ? $this->model->getItemsTransferredToAdmin()
                : [],
            'ignoredItems' => auth()->user()->inGroup('admin', 'superadmin')
                ? $this->model->getIgnoredTransferItems()
                : [],
            'canManageTransfers' => auth()->user()->inGroup('admin', 'superadmin'),
            'pendingRevisionIds' => $pendingRevisionIds,
            'supportedDomains' => $supportedDomains,
        ]);
    }

    /**
     * Transfère la propriété d'une carte au profil d'administration.
     *
     * @param mixed $id
     */
    public function turnToAdmin($id)
    {
        $item = $this->model->find($id);
        $isAdmin = auth()->user()->inGroup('admin', 'superadmin');

        if ($item && 1 !== (int) $item->id_user && ((int) $item->id_user === (int) auth()->id() || $isAdmin)) {
            if (!$this->model->update($id, [
                'id_user' => 1,
                'transfer_original_owner_id' => (int) $item->id_user,
            ])) {
                log_message('error', '[Item] Échec transfert carte {id}: {errors}', [
                    'id' => $id,
                    'errors' => json_encode($this->model->errors(), JSON_UNESCAPED_UNICODE),
                ]);

                return redirect()->back()->with('error', 'Impossible de transférer cette carte à l’administration.');
            }
            (new AuditLogModel())->logAction('Transfert Carte', "La carte ID {$id} ('{$item->titre}') a été transférée à l'admin.");

            return redirect()->back()->with('message', "La carte a été transférée à l'admin avec succès.");
        }

        return redirect()->back()->with('error', "Vous n'avez pas les droits pour effectuer cette action.");
    }

    /**
     * Retire une carte des propositions de transfert sans en modifier le propriétaire.
     *
     * @param mixed $id
     */
    public function leaveForAdmin($id)
    {
        $item = $this->model->find($id);
        $isAdmin = auth()->user()->inGroup('admin', 'superadmin');

        if (
            $isAdmin
            && $item
            && 1 !== (int) $item->id_user
            && 1 === (int) $item->is_public
            && (int) $item->id_division <= 11
        ) {
            if (!$this->model->update($id, ['transfer_ignored' => 1])) {
                log_message('error', '[Item] Échec exclusion transfert carte {id}.', ['id' => $id]);

                return redirect()->back()->with('error', 'Impossible de modifier cette carte.');
            }
            (new AuditLogModel())->logAction('Carte laissée', "La carte ID {$id} ('{$item->titre}') a été retirée des propositions de transfert.");

            return redirect()->back()->with('message', 'La carte a été retirée des propositions de transfert.');
        }

        return redirect()->back()->with('error', "Vous n'avez pas les droits pour effectuer cette action.");
    }

    /**
     * Réintègre une carte ignorée aux propositions de transfert.
     *
     * @param mixed $id
     */
    public function reconsiderTransfer($id)
    {
        $item = $this->model->find($id);
        $isAdmin = auth()->user()->inGroup('admin', 'superadmin');

        if (
            $isAdmin
            && $item
            && 1 !== (int) $item->id_user
            && 1 === (int) $item->is_public
            && (int) $item->id_division <= 11
            && 1 === (int) $item->transfer_ignored
        ) {
            if (!$this->model->update($id, ['transfer_ignored' => 0])) {
                log_message('error', '[Item] Échec réintégration transfert carte {id}.', ['id' => $id]);

                return redirect()->back()->with('error', 'Impossible de modifier cette carte.');
            }
            (new AuditLogModel())->logAction('Carte reproposée', "La carte ID {$id} ('{$item->titre}') a été réintégrée aux propositions de transfert.");

            return redirect()->back()->with('message', 'La carte a été réintégrée aux propositions de transfert.');
        }

        return redirect()->back()->with('error', "Vous n'avez pas les droits pour effectuer cette action.");
    }

    /**
     * Rend une carte transférée à son propriétaire d'origine.
     *
     * @param mixed $id
     */
    public function returnToOriginalOwner($id)
    {
        $item = $this->model->find($id);
        $isAdmin = auth()->user()->inGroup('admin', 'superadmin');

        if (!$isAdmin || !$item || 1 !== (int) $item->id_user) {
            return redirect()->back()->with('error', "Cette carte ne peut pas être rendue à son propriétaire d'origine.");
        }

        $originalOwnerId = (int) ($item->transfer_original_owner_id ?? 0);
        $originalOwnerExists = $originalOwnerId > 0 && db_connect()
            ->table('users')
            ->where('id', $originalOwnerId)
            ->countAllResults() > 0
        ;

        if ($originalOwnerExists) {
            if (!$this->model->update($id, [
                'id_user' => $originalOwnerId,
                'transfer_ignored' => 1,
            ])) {
                log_message('error', '[Item] Échec retour carte {id} au propriétaire {owner}.', [
                    'id' => $id,
                    'owner' => $originalOwnerId,
                ]);

                return redirect()->back()->with('error', 'Impossible de rendre cette carte à son propriétaire.');
            }
            (new AuditLogModel())->logAction('Retour Carte', "La carte ID {$id} ('{$item->titre}') a été rendue à son propriétaire d'origine (ID {$originalOwnerId}).");

            return redirect()->back()->with('message', 'La carte a été rendue à son propriétaire d’origine.');
        }

        return redirect()->back()->with('error', "Cette carte ne peut pas être rendue à son propriétaire d'origine.");
    }

    /**
     * Met à jour l'ordre d'affichage des cartes via un appel AJAX (en 2 requêtes SQL max).
     */
    public function updateOrder()
    {
        if ($this->request->is('ajax')) {
            $json = $this->request->getJSON();
            if (isset($json->order) && is_array($json->order)) {
                if (!auth()->loggedIn()) {
                    return $this->response->setJSON(['success' => false, 'error' => 'Session expirée.']);
                }

                $userId = (int) auth()->id();
                $isSuperAdmin = auth()->user()->inGroup('superadmin');

                $orderedIds = array_values(array_unique(array_filter(
                    array_map('intval', $json->order),
                    static fn (int $id): bool => $id > 0
                )));

                if ([] === $orderedIds) {
                    return $this->response->setJSON(['success' => true, 'message' => 'Aucun changement.', 'csrf_token' => csrf_hash()]);
                }

                $builder = $this->model->builder()
                    ->select('id')
                    ->whereIn('id', $orderedIds)
                    ->where('deleted_at', null)
                ;

                if (!$isSuperAdmin) {
                    $builder->where('id_user', $userId);
                }

                $allowedIds = array_flip(array_map('intval', array_column($builder->get()->getResultArray(), 'id')));

                $batchData = [];
                foreach ($orderedIds as $index => $itemId) {
                    if (isset($allowedIds[$itemId])) {
                        $batchData[] = [
                            'id' => $itemId,
                            'position' => $index,
                        ];
                    }
                }

                $count = count($batchData);
                if ($count > 0) {
                    if (false === $this->model->builder()->updateBatch($batchData, 'id')) {
                        log_message('error', '[Item] Échec du réordonnancement des cartes.');

                        return $this->response->setStatusCode(500)->setJSON([
                            'success' => false,
                            'error' => 'Impossible d’enregistrer le nouvel ordre.',
                            'csrf_token' => csrf_hash(),
                        ]);
                    }
                    (new AuditLogModel())->logAction('Reorganisation', "Ordre d'affichage de {$count} carte(s) modifié.");
                }

                return $this->response->setJSON(['success' => true, 'message' => 'Ordre mis à jour.', 'csrf_token' => csrf_hash()]);
            }
        }

        return $this->response->setJSON(['success' => false, 'error' => 'Requête invalide.']);
    }

    /**
     * Vérifie en direct via AJAX la disponibilité d'une vidéo/lecteur sur une URL ciblée.
     */
    public function checkDispo()
    {
        $rateLimitKey = 'item-check-dispo-ip-'.hash('sha256', (string) $this->request->getIPAddress());
        if ((new AtomicRateLimiter())->isExceeded($rateLimitKey, 120, 60)) {
            return $this->response
                ->setStatusCode(429)
                ->setHeader('Retry-After', '60')
                ->setJSON(['success' => false, 'error' => 'Trop de vérifications. Réessaie dans une minute.'])
            ;
        }

        $urlCible = $this->request->getGet('urlCible');
        if (!is_string($urlCible) || !ExternalUrlGuard::isPublicHttpUrl($urlCible)) {
            return $this->response->setStatusCode(400)->setJSON(['success' => false, 'error' => 'URL invalide.']);
        }

        $urlParts = parse_url($urlCible);
        $host = strtolower(rtrim((string) ($urlParts['host'] ?? ''), '.'));

        $sites = (new SiteConfigModel())->getActiveConfigsCached();

        $currentConfig = null;
        foreach ($sites as $config) {
            $configuredHost = strtolower((string) parse_url(str_contains($config['domain'], '://') ? $config['domain'] : 'https://'.$config['domain'], PHP_URL_HOST));
            if ($host === $configuredHost || str_ends_with($host, '.'.$configuredHost)) {
                $currentConfig = $config;

                break;
            }
        }

        if (!$currentConfig) {
            return $this->response->setStatusCode(404)->setJSON(['success' => false, 'error' => 'Domaine non supporté.']);
        }

        $response = ExternalUrlGuard::fetchPublicHttpUrl(
            $urlCible,
            3,
            [],
            'Mozilla/5.0 (Windows NT 10.0; Win64; x64) CodeIgniter4/Checker',
        );
        if (null === $response) {
            // L'indisponibilité du site tiers est un résultat de vérification,
            // pas une panne HTTP de Summury : éviter un 502 qui déclenche
            // inutilement le système de signalement automatique du navigateur.
            return $this->response->setJSON([
                'success' => false,
                'disponible' => false,
                'details' => ['erreur' => 'Domaine indisponible'],
            ]);
        }

        $matches = [];
        @preg_match($currentConfig['regex_episode'], $urlCible, $matches);
        $episodeExtrait = $matches[1] ?? null;

        try {
            if (404 === $response['status']) {
                return $this->response->setJSON(['success' => true, 'disponible' => false, 'details' => ['erreur' => 'Page 404']]);
            }

            $html = $response['body'];
            $estSurFicheAnime = false;
            $lecteurPresent = false;

            foreach ($currentConfig['ind_page'] as $indicator) {
                if (false !== stripos($html, $indicator)) {
                    $estSurFicheAnime = true;

                    break;
                }
            }

            if (!$estSurFicheAnime) {
                foreach ($currentConfig['ind_lect'] as $indicator) {
                    $indicatorFinal = $episodeExtrait ? str_replace('{ep}', (string) $episodeExtrait, $indicator) : $indicator;
                    if (false !== stripos($html, $indicatorFinal)) {
                        $lecteurPresent = true;

                        break;
                    }
                }
            }

            unset($html);

            return $this->response->setJSON([
                'success' => true,
                'disponible' => !$estSurFicheAnime && $lecteurPresent,
                'details' => ['estSurFicheAnime' => $estSurFicheAnime, 'lecteurPresent' => $lecteurPresent],
            ]);
        } catch (\Throwable $e) {
            log_message('warning', '[Item] Vérification de disponibilité échouée : {message}', ['message' => $e->getMessage()]);

            return $this->response->setStatusCode(502)->setJSON(['success' => false, 'error' => 'Service externe indisponible.']);
        }
    }

    public function viewDeleted()
    {
        $userId = auth()->id();
        $isSuperAdmin = auth()->user()->inGroup('superadmin');
        $deletedItems = $this->model->getDeletedItems($isSuperAdmin ? null : $userId);

        return view('items/deleted_items', ['deletedItems' => $deletedItems]);
    }

    public function restore($id)
    {
        $isSuperAdmin = auth()->user()->inGroup('superadmin');
        $item = $this->model->withDeleted()->find($id);

        if ($item && ((int) $item->id_user === (int) auth()->id() || $isSuperAdmin)) {
            if (!$this->model->builder()->where('id', $id)->update(['deleted_at' => null])) {
                log_message('error', '[Item] Échec restauration carte {id}.', ['id' => $id]);
                if ($this->request->isAJAX()) {
                    return $this->response->setStatusCode(500)->setJSON([
                        'success' => false,
                        'error' => 'Impossible de restaurer cette carte.',
                        'csrf_token' => csrf_hash(),
                    ]);
                }

                return redirect()->back()->with('error', 'Impossible de restaurer cette carte.');
            }
            (new AuditLogModel())->logAction('Restauration', "La carte ID {$id} ('{$item->titre}') a été restaurée de la corbeille.");

            if ($this->request->isAJAX()) {
                return $this->response->setJSON([
                    'success' => true,
                    'id' => (int) $id,
                    'csrf_token' => csrf_hash(),
                ]);
            }

            return redirect()->back()->with('message', "La carte '{$item->titre}' a été restaurée avec succès.");
        }
        if ($this->request->isAJAX()) {
            return $this->response->setStatusCode(403)->setJSON([
                'success' => false,
                'error' => 'Vous n’avez pas l’autorisation de restaurer cette carte.',
                'csrf_token' => csrf_hash(),
            ]);
        }

        return redirect()->back()->with('error', "Vous n'avez pas l'autorisation de restaurer cette carte.");
    }

    public function permanentDelete($id)
    {
        $isSuperAdmin = auth()->user()->inGroup('superadmin');
        $item = $this->model->withDeleted()->find($id);

        if ($item && ((int) $item->id_user === (int) auth()->id() || $isSuperAdmin)) {
            $titre = $item->titre;
            $db = db_connect();
            $db->transBegin();

            try {
                if (!(new CronLogModel())->where('item_id', $id)->delete()) {
                    throw new \RuntimeException('Échec de la suppression des signalements associés.');
                }
                if ($db->tableExists('private_message_item_copies')
                    && !$db->table('private_message_item_copies')->where('item_id', $id)->delete()) {
                    throw new \RuntimeException('Échec de la suppression des références de cartes partagées.');
                }
                if (!(new ItemRevisionModel())->where('original_item_id', $id)->delete()) {
                    throw new \RuntimeException('Échec de la suppression des révisions associées.');
                }
                if ($db->tableExists('user_favorites')
                    && !$db->table('user_favorites')->where('item_id', $id)->delete()) {
                    throw new \RuntimeException('Échec de la suppression des favoris associés.');
                }
                if (!$this->model->delete($id, true)) {
                    throw new \RuntimeException('Échec de la suppression définitive de la carte.');
                }
                if (false === $db->transStatus()) {
                    throw new \RuntimeException('La transaction de suppression définitive a échoué.');
                }
                $db->transCommit();
            } catch (\Throwable $e) {
                $db->transRollback();
                log_message('error', '[Item] Suppression définitive carte {id} annulée : {message}', [
                    'id' => $id,
                    'message' => $e->getMessage(),
                ]);

                return redirect()->back()->with('error', 'Impossible de supprimer définitivement cette carte.');
            }

            (new AuditLogModel())->logAction('Suppression Définitive', "La carte ID {$id} ('{$titre}') a été détruite définitivement.");

            return redirect()->back()->with('message', "La carte '{$titre}' a été définitivement supprimée de la base de données.");
        }

        return redirect()->back()->with('error', "Vous n'avez pas l'autorisation de supprimer définitivement cette carte.");
    }

    public function restoreAll()
    {
        $isSuperAdmin = auth()->user()->inGroup('superadmin');
        $userId = auth()->id();

        $builder = $this->model->builder()->where('deleted_at IS NOT NULL');
        if (!$isSuperAdmin) {
            $builder->where('id_user', $userId);
        }
        if (false === $builder->update(['deleted_at' => null])) {
            log_message('error', '[Item] Échec de la restauration globale de la corbeille.');

            return redirect()->back()->with('error', 'Impossible de restaurer les cartes de la corbeille.');
        }

        (new AuditLogModel())->logAction('Restauration Globale', 'Toutes les cartes de la corbeille ont été restaurées.');

        return redirect()->back()->with('message', 'Vos cartes ont été restaurées avec succès.');
    }

    public function emptyTrash()
    {
        $isSuperAdmin = auth()->user()->inGroup('superadmin');
        $userId = auth()->id();

        $query = $this->model->onlyDeleted();
        if (!$isSuperAdmin) {
            $query->where('id_user', $userId);
        }

        $itemsToDelete = $query->findAll();
        if (!empty($itemsToDelete)) {
            $itemIds = array_map(static fn (Item $item): int => (int) $item->id, $itemsToDelete);
            $db = db_connect();
            $db->transBegin();

            try {
                if (!(new CronLogModel())->whereIn('item_id', $itemIds)->delete()) {
                    throw new \RuntimeException('Échec de suppression des signalements de la corbeille.');
                }
                if ($db->tableExists('private_message_item_copies')
                    && !$db->table('private_message_item_copies')->whereIn('item_id', $itemIds)->delete()) {
                    throw new \RuntimeException('Échec de suppression des références de cartes partagées.');
                }
                if (!(new ItemRevisionModel())->whereIn('original_item_id', $itemIds)->delete()) {
                    throw new \RuntimeException('Échec de suppression des révisions de la corbeille.');
                }
                if (!$this->model->builder()->whereIn('id', $itemIds)->delete()) {
                    throw new \RuntimeException('Échec de suppression des cartes de la corbeille.');
                }
                if (false === $db->transStatus()) {
                    throw new \RuntimeException('La transaction de vidage de la corbeille a échoué.');
                }
                $db->transCommit();
            } catch (\Throwable $e) {
                $db->transRollback();
                log_message('error', '[Item] Vidage corbeille annulé : {message}', ['message' => $e->getMessage()]);

                return redirect()->back()->with('error', 'Impossible de vider la corbeille. Aucune suppression partielle n’a été conservée.');
            }

            (new AuditLogModel())->logAction('Vidage Corbeille', 'La corbeille a été vidée définitivement ('.count($itemIds).' cartes détruites).');
        }

        return redirect()->back()->with('message', 'Vos cartes supprimées ont été vidées définitivement.');
    }

    public function reportLink()
    {
        if (!auth()->loggedIn()) {
            return $this->response->setStatusCode(401)->setJSON([
                'success' => false,
                'message' => 'Vous devez être connecté pour signaler un lien.',
                'csrf_token' => csrf_hash(),
            ]);
        }

        $json = $this->request->getJSON();
        $itemId = filter_var($json->id ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if (false === $itemId) {
            return $this->response->setStatusCode(400)->setJSON([
                'success' => false,
                'message' => 'ID de carte invalide.',
                'csrf_token' => csrf_hash(),
            ]);
        }

        $item = $this->model->find($itemId);
        if (!$item || empty($item->lien)) {
            return $this->response->setStatusCode(404)->setJSON([
                'success' => false,
                'message' => 'Carte introuvable ou lien vide.',
                'csrf_token' => csrf_hash(),
            ]);
        }
        if (ItemModel::PERSONAL_DIVISION_ID === (int) $item->id_division) {
            return $this->response->setStatusCode(403)->setJSON([
                'success' => false,
                'message' => 'Les cartes personnelles sont privées et ne peuvent pas être signalées.',
                'csrf_token' => csrf_hash(),
            ]);
        }

        $host = $this->reportedLinkHost((string) $item->lien);
        if (null === $host) {
            return $this->response->setStatusCode(400)->setJSON([
                'success' => false,
                'message' => 'Le lien de cette carte ne contient pas de domaine valide.',
                'csrf_token' => csrf_hash(),
            ]);
        }
        if ($rateLimitMessage = $this->reportRateLimitMessage()) {
            return $this->response->setStatusCode(429)->setJSON([
                'success' => false,
                'message' => $rateLimitMessage,
                'csrf_token' => csrf_hash(),
            ]);
        }
        if ($this->isWhitelistedReportHost($host)) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Ce domaine a été confirmé fonctionnel récemment. Il pourra être signalé à nouveau après '.WhitelistModel::PROTECTION_DAYS.' jours.',
                'csrf_token' => csrf_hash(),
            ]);
        }

        $db = db_connect();
        $lockName = 'deadlink_'.substr(hash('sha256', $host), 0, 48);
        $lockedHost = $host;
        $lock = $db->query('SELECT GET_LOCK(?, 8) AS acquired', [$lockName])->getRowArray();
        if (1 !== (int) ($lock['acquired'] ?? 0)) {
            return $this->response->setStatusCode(503)->setJSON([
                'success' => false,
                'message' => 'Le signalement est temporairement occupé. Réessayez.',
                'csrf_token' => csrf_hash(),
            ]);
        }

        try {
            $db->transBegin();
            $item = $this->model->find($itemId);
            if (!$item || empty($item->lien)) {
                $db->transRollback();

                return $this->response->setStatusCode(404)->setJSON([
                    'success' => false,
                    'message' => 'Carte introuvable ou lien vide.',
                    'csrf_token' => csrf_hash(),
                ]);
            }
            if (ItemModel::PERSONAL_DIVISION_ID === (int) $item->id_division) {
                $db->transRollback();

                return $this->response->setStatusCode(403)->setJSON([
                    'success' => false,
                    'message' => 'Les cartes personnelles sont privées et ne peuvent pas être signalées.',
                    'csrf_token' => csrf_hash(),
                ]);
            }
            $host = $this->reportedLinkHost((string) $item->lien);
            if (null === $host || $host !== $lockedHost) {
                $db->transRollback();

                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Le lien de cette carte a changé. Rechargez la page avant de le signaler.',
                    'csrf_token' => csrf_hash(),
                ]);
            }
            if ($this->isWhitelistedReportHost($host)) {
                $db->transRollback();

                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Ce domaine a été confirmé fonctionnel récemment. Il pourra être signalé à nouveau après '.WhitelistModel::PROTECTION_DAYS.' jours.',
                    'csrf_token' => csrf_hash(),
                ]);
            }
            if ($this->domainAlreadyReported($host)) {
                $db->transRollback();

                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Ce domaine a déjà un signalement en attente ou traité.',
                    'csrf_token' => csrf_hash(),
                ]);
            }

            $domainItems = $this->activeItemsForReportHost($host);
            if ([] === $domainItems) {
                throw new \RuntimeException('Aucune carte active ne correspond à ce domaine.');
            }

            $domainItemIds = array_map(static fn ($d): int => (int) $d->id, $domainItems);
            $db->table('item')
                ->whereIn('id', $domainItemIds)
                ->update(['link_status' => 'reported', 'updated_at' => date('Y-m-d H:i:s')])
            ;

            $now = date('Y-m-d H:i:s');
            $cronLogId = (new CronLogModel())->insert([
                'task_name' => CronLogModel::TASK_PENDING_USER_REPORT,
                'last_run' => $now,
                'item_id' => $itemId,
                'titre' => $item->titre,
                'url_testee' => 'https://'.$host.'/',
                'code_erreur' => 0,
            ]);
            if (!$cronLogId) {
                throw new \RuntimeException('Impossible d’enregistrer l’historique du signalement.');
            }

            $auditId = (new AuditLogModel())->logAction(
                'Signalement Utilisateur',
                auth()->user()->username." a signalé {$host} comme mort (carte ID {$itemId})."
            );
            if (!$auditId || !$db->transStatus()) {
                throw new \RuntimeException('Impossible d’enregistrer le journal d’audit.');
            }

            $db->transCommit();

            return $this->response->setJSON([
                'success' => true,
                'message' => 'Signalement enregistré. Merci pour votre aide !',
                'csrf_token' => csrf_hash(),
            ]);
        } catch (\Throwable $e) {
            $db->transRollback();
            log_message('error', '[ReportLink] Échec du signalement du domaine {host}: {message}', [
                'host' => $host,
                'message' => $e->getMessage(),
            ]);

            return $this->response->setStatusCode(500)->setJSON([
                'success' => false,
                'message' => 'Le signalement n’a pas pu être enregistré. Réessayez plus tard.',
                'csrf_token' => csrf_hash(),
            ]);
        } finally {
            $db->query('SELECT RELEASE_LOCK(?)', [$lockName]);
        }
    }

    /**
     * Protège le nouveau domaine après la correction administrative d'un lien mort.
     * L'alerte de l'ancien domaine n'est supprimée que si aucune autre carte active
     * ne référence encore ce domaine avec un statut signalé ou mort.
     */
    private function handleAdminDeadLinkUpdate(string $oldUrl, string $newUrl): void
    {
        $oldHost = $this->reportedLinkHost($oldUrl);
        $newHost = $this->reportedLinkHost($newUrl);

        if (null !== $newHost) {
            (new WhitelistModel())->upsertDomain($newHost);
        }

        if (null === $oldHost) {
            return;
        }

        $remainingItems = db_connect()->table('item')
            ->select('lien')
            ->where('deleted_at', null)
            ->whereIn('link_status', ['reported', 'dead'])
            ->get()->getResultArray()
        ;

        foreach ($remainingItems as $remainingItem) {
            if ($this->reportedLinkHost((string) ($remainingItem['lien'] ?? '')) === $oldHost) {
                return;
            }
        }

        $cronLogs = new CronLogModel();
        $logs = $cronLogs->whereIn('task_name', [
            CronLogModel::TASK_PENDING_USER_REPORT,
            CronLogModel::TASK_CONFIRMED_DEAD,
        ])->findAll();

        foreach ($logs as $log) {
            if ($this->reportedLinkHost((string) ($log['url_testee'] ?? '')) === $oldHost) {
                $cronLogs->delete((int) $log['id']);
            }
        }
    }

    /** Refuse les URL de retour fournies par le client si elles sortent de l'origine du site. */
    private function getSafeReturnUrl(mixed $candidate): string
    {
        $fallback = site_url('/');
        if (!is_string($candidate)) {
            return $fallback;
        }

        $candidate = trim($candidate);
        if ('' === $candidate || preg_match('/[\x00-\x20\x7f\\\]/', $candidate)) {
            return $fallback;
        }

        $parts = parse_url($candidate);
        $base = parse_url((string) config('App')->baseURL);
        if (!is_array($parts) || !is_array($base) || empty($parts['scheme']) || empty($parts['host'])) {
            return $fallback;
        }

        $scheme = strtolower((string) $parts['scheme']);
        $baseScheme = strtolower((string) ($base['scheme'] ?? ''));
        $port = (int) ($parts['port'] ?? ('https' === $scheme ? 443 : 80));
        $basePort = (int) ($base['port'] ?? ('https' === $baseScheme ? 443 : 80));
        $basePath = rtrim((string) ($base['path'] ?? '/'), '/') ?: '/';
        $candidatePath = (string) ($parts['path'] ?? '/');
        for ($decodePass = 0; $decodePass < 5; ++$decodePass) {
            $decodedPath = rawurldecode($candidatePath);
            if ($decodedPath === $candidatePath) {
                break;
            }
            $candidatePath = $decodedPath;
        }
        $appPathPrefix = '/' === $basePath ? '/' : $basePath.'/';

        if (!in_array($scheme, ['http', 'https'], true)
            || $scheme !== $baseScheme
            || strtolower((string) $parts['host']) !== strtolower((string) ($base['host'] ?? ''))
            || $port !== $basePort
            || preg_match('~(?:^|/)\.{1,2}(?:/|$)|[\\\\\x00-\x1f\x7f]~', $candidatePath)
            || ($candidatePath !== $basePath && !str_starts_with($candidatePath, $appPathPrefix))
            || isset($parts['user'])
            || isset($parts['pass'])) {
            return $fallback;
        }

        return $candidate;
    }

    /** Ajoute le panneau et l'ancre avant tout fragment présent dans l'URL. */
    private function appendReturnContext(string $url, int $divisionId, ?string $subCategory, string $anchor): string
    {
        $parts = parse_url($url);
        $query = [];
        parse_str((string) ($parts['query'] ?? ''), $query);
        unset($query['open'], $query['subopen']);
        $query['open'] = $divisionId;
        if (null !== $subCategory && '' !== $subCategory) {
            $query['subopen'] = $subCategory;
        }

        $baseUrl = $parts['scheme'].'://'.$parts['host'];
        if (isset($parts['port'])) {
            $baseUrl .= ':'.$parts['port'];
        }
        $baseUrl .= $parts['path'] ?? '/';
        $queryString = http_build_query($query, '', '&', PHP_QUERY_RFC3986);

        return $baseUrl.('' !== $queryString ? '?'.$queryString : '').'#'.$anchor;
    }

    private function syncGlobalEpisodesWithTMDB(Item $item, bool $updateSeasonTotal = false): array
    {
        $apiKey = trim((string) env('TMDB_API_KEY', ''));
        $accessToken = trim((string) env('TMDB_API_READ_ACCESS_TOKEN', ''));
        $currentEpisode = max(1, (int) $item->episode);
        $currentSeason = max(0, (int) $item->saison);

        // En cas d'indisponibilité des API, ne jamais remplacer l'index global
        // existant par le simple numéro local (notamment au passage S1 -> S2).
        $episodeGlobal = max(1, (int) ($item->episode_global ?? $currentEpisode));
        $totalEpisodesGlobal = isset($item->total_episodes_global) && (int) $item->total_episodes_global > 0
            ? (int) $item->total_episodes_global
            : null;
        $seasonTotalEpisodes = null;

        if ('' === $apiKey && '' === $accessToken) {
            return [
                'episode_global' => $episodeGlobal,
                'total_episodes_global' => $totalEpisodesGlobal,
            ];
        }

        $client = Services::curlrequest([
            'timeout' => 5,
            'http_errors' => false,
        ]);
        $options = [
            'headers' => ['Accept' => 'application/json'],
            'query' => ['language' => 'fr-FR'],
        ];

        // Même authentification que MediaSearchController : jeton v4 prioritaire.
        if ('' !== $accessToken) {
            $options['headers']['Authorization'] = 'Bearer '.$accessToken;
        } else {
            $options['query']['api_key'] = $apiKey;
        }

        try {
            $searchOptions = $options;
            $searchOptions['query']['query'] = (string) $item->titre;
            $searchResponse = $client->get('https://api.themoviedb.org/3/search/tv', $searchOptions);

            if (200 === $searchResponse->getStatusCode()) {
                $searchBody = json_decode((string) $searchResponse->getBody(), true);
                $tvId = (int) ($searchBody['results'][0]['id'] ?? 0);

                if ($tvId > 0) {
                    $tvResponse = $client->get('https://api.themoviedb.org/3/tv/'.$tvId, $options);

                    if (200 === $tvResponse->getStatusCode()) {
                        $tvBody = json_decode((string) $tvResponse->getBody(), true);
                        $totalEpisodesGlobal = isset($tvBody['number_of_episodes'])
                            ? (int) $tvBody['number_of_episodes']
                            : $totalEpisodesGlobal;

                        $previousEpisodes = 0;
                        $targetSeasonFound = false;

                        foreach ($tvBody['seasons'] ?? [] as $season) {
                            $seasonNumber = (int) ($season['season_number'] ?? -1);
                            $episodeCount = (int) ($season['episode_count'] ?? 0);

                            if ($seasonNumber > 0 && $seasonNumber < $currentSeason) {
                                $previousEpisodes += max(0, $episodeCount);
                            } elseif ($seasonNumber === $currentSeason && $episodeCount > 0) {
                                $seasonTotalEpisodes = $episodeCount;
                                $targetSeasonFound = true;
                            }
                        }

                        if (!$targetSeasonFound) {
                            $seasonTotalEpisodes = $this->fetchSeasonEpisodesFromJikan(
                                (string) $item->titre,
                                $currentSeason
                            );
                        }

                        if (null !== $seasonTotalEpisodes && $seasonTotalEpisodes > 0) {
                            $episodeGlobal = $previousEpisodes + min($currentEpisode, $seasonTotalEpisodes);
                        }

                        if ((int) $item->total_saisons < (int) ($tvBody['number_of_seasons'] ?? 0)) {
                            $item->total_saisons = (int) $tvBody['number_of_seasons'];
                        }
                    }
                }
            }
        } catch (\Throwable $e) {
            log_message('warning', 'Synchronisation des épisodes TMDB impossible : '.$e->getMessage());
        }

        $result = [
            'episode_global' => $episodeGlobal,
            'total_episodes_global' => $totalEpisodesGlobal,
        ];

        if ($updateSeasonTotal && null !== $seasonTotalEpisodes && $seasonTotalEpisodes > 0) {
            $result['total_episodes'] = $seasonTotalEpisodes;
        }

        return $result;
    }

    private function fetchSeasonEpisodesFromJikan(string $titre, int $saison): ?int
    {
        $client = Services::curlrequest([
            'timeout' => 5,
            'http_errors' => false,
        ]);

        try {
            $jikanUrl = 'https://api.jikan.moe/v4/anime?q='.urlencode($titre.' season '.$saison).'&limit=1';
            $response = $client->get($jikanUrl);

            if (200 === $response->getStatusCode()) {
                $body = json_decode((string) $response->getBody(), true);
                if (!empty($body['data']) && !empty($body['data'][0]['episodes'])) {
                    return (int) $body['data'][0]['episodes'];
                }
            }
        } catch (\Throwable $e) {
            // Silence
        }

        return null;
    }

    private function canManageItem(?Item $item): bool
    {
        if (!$item || !auth()->loggedIn()) {
            return false;
        }

        $user = auth()->user();

        return (int) $item->id_user === (int) auth()->id()
            || $user->inGroup('admin', 'superadmin');
    }

    private function reportedLinkHost(string $url): ?string
    {
        $url = trim($url);
        if ('' === $url) {
            return null;
        }
        if (str_starts_with($url, '//')) {
            $url = 'https:'.$url;
        } elseif (!preg_match('~^https?://~i', $url)) {
            $url = 'https://'.$url;
        }

        $host = parse_url($url, PHP_URL_HOST);
        if (!is_string($host) || '' === $host) {
            return null;
        }
        $host = strtolower(rtrim($host, '.'));

        return (string) preg_replace('/^www\./i', '', $host);
    }

    private function domainAlreadyReported(string $host): bool
    {
        $db = db_connect();
        $logs = $db
            ->table('cron_logs')
            ->select('url_testee')
            ->whereIn('task_name', [CronLogModel::TASK_CONFIRMED_DEAD, CronLogModel::TASK_PENDING_USER_REPORT])
            ->like('url_testee', $host)
            ->get()
            ->getResultArray()
        ;
        foreach ($logs as $log) {
            if ($this->reportedLinkHost((string) ($log['url_testee'] ?? '')) === $host) {
                return true;
            }
        }

        $deadItems = $db
            ->table('item')
            ->select('lien')
            ->where('deleted_at', null)
            ->whereIn('link_status', ['reported', 'dead'])
            ->like('lien', $host)
            ->get()
            ->getResultArray()
        ;
        foreach ($deadItems as $deadItem) {
            if ($this->reportedLinkHost((string) ($deadItem['lien'] ?? '')) === $host) {
                return true;
            }
        }

        return false;
    }

    private function isWhitelistedReportHost(string $host): bool
    {
        $normalizedHost = $this->reportedLinkHost($host);
        if (null === $normalizedHost) {
            return false;
        }

        $whitelistModel = new WhitelistModel();
        $whitelistModel->deleteExpired();
        $entries = $whitelistModel->findAll();
        foreach ($entries as $entry) {
            if ($this->reportedLinkHost((string) ($entry['domain'] ?? '')) === $normalizedHost) {
                return true;
            }
        }

        return false;
    }

    private function reportRateLimitMessage(): ?string
    {
        $db = db_connect();
        $userId = (int) auth()->id();
        $ipAddress = $this->request->getIPAddress();
        $hourAgo = date('Y-m-d H:i:s', time() - 3600);
        $dayAgo = date('Y-m-d H:i:s', time() - 86400);
        $userHour = $db->table('audit_logs')->where('action', 'Signalement Utilisateur')->where('user_id', $userId)->where('created_at >=', $hourAgo)->countAllResults();
        $userDay = $db->table('audit_logs')->where('action', 'Signalement Utilisateur')->where('user_id', $userId)->where('created_at >=', $dayAgo)->countAllResults();
        $ipHour = $db->table('audit_logs')->where('action', 'Signalement Utilisateur')->where('ip_address', $ipAddress)->where('created_at >=', $hourAgo)->countAllResults();
        $ipDay = $db->table('audit_logs')->where('action', 'Signalement Utilisateur')->where('ip_address', $ipAddress)->where('created_at >=', $dayAgo)->countAllResults();

        if ($userHour >= self::USER_REPORT_LIMIT_PER_HOUR || $ipHour >= self::IP_REPORT_LIMIT_PER_HOUR) {
            return 'Limite atteinte : réessayez dans une heure.';
        }
        if ($userDay >= self::USER_REPORT_LIMIT_PER_DAY || $ipDay >= self::IP_REPORT_LIMIT_PER_DAY) {
            return 'Limite quotidienne de signalements atteinte.';
        }

        return null;
    }

    private function activeItemsForReportHost(string $host): array
    {
        $candidates = $this->model->getActiveNonPersonalCandidatesByHost($host);

        $matches = [];
        foreach ($candidates as $candidate) {
            if ($this->reportedLinkHost((string) $candidate->lien) === $host) {
                $matches[] = $candidate;
            }
        }

        return $matches;
    }
}
