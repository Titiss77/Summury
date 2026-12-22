<?php declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Libraries\ExternalUrlGuard;
use App\Models\AuditLogModel;
use App\Models\CronLogModel;
use App\Models\ItemModel;
use App\Models\ItemRevisionModel;
use App\Models\WhitelistModel;

class ItemController extends BaseController
{
    public function pending()
    {
        helper('text');

        $itemModel = new ItemModel();
        $revisionModel = new ItemRevisionModel();

        $revisions = $revisionModel->getPendingRevisions();

        foreach ($revisions as &$revision) {
            $changes = [];
            $fieldsToCompare = [
                'titre' => 'Titre',
                'sous_categorie' => 'Sous-catégorie',
                'status' => 'Statut',
                'image' => 'Image / Couverture',
                'lien' => 'Lien de visionnage/lecture',
                'description' => 'Description',
                'saison' => 'Saison',
                'total_saisons' => 'Total saisons',
                'episode' => 'Épisode',
                'total_episodes' => 'Total épisodes',
                'date_sortie' => 'Date de sortie',
            ];

            foreach ($fieldsToCompare as $field => $label) {
                $oldValue = $revision['original_' . $field] ?? '';
                $newValue = $revision[$field] ?? '';

                if ('date_sortie' === $field && (!empty($oldValue) || !empty($newValue))) {
                    $oldValue = $oldValue ? substr((string) $oldValue, 0, 10) : '';
                    $newValue = $newValue ? substr((string) $newValue, 0, 10) : '';
                }

                if ((string) $oldValue !== (string) $newValue) {
                    $changes[] = [
                        'field' => $field, 'label' => $label,
                        'old' => $oldValue, 'new' => $newValue,
                    ];
                }
            }

            $revision['changes'] = $changes;
        }
        unset($revision);

        return view('admin/items/pending', [
            'pendingItems' => $itemModel->where('is_public', 2)->findAll(),
            'pendingRevisions' => $revisions,
        ]);
    }

    public function approve($id)
    {
        $itemModel = new ItemModel();
        $item = $itemModel->find($id);

        if ($item) {
            if ((int) $item->id_division === ItemModel::PERSONAL_DIVISION_ID) {
                if (!$itemModel->update($id, [
                    'is_public' => 0,
                    'status' => $item->status === 'Public' ? 'Aucun' : $item->status,
                ])) {
                    log_message('error', '[Moderation] Échec protection carte personnelle {id}.', ['id' => $id]);
                    return redirect()->back()->with('error', 'Impossible de mettre cette carte à jour.');
                }
                (new AuditLogModel())->logAction('Modération : Carte personnelle gardée privée', "La carte personnelle ID {$id} ('{$item->titre}') ne peut pas être publiée.");
                return redirect()->back()->with('error', 'Cette carte appartient à la division Personnelles et ne peut pas être publiée.');
            }

            if (!$itemModel->update($id, [
                'is_public' => 1,
                'status'    => 'Public',
            ])) {
                log_message('error', '[Moderation] Échec approbation carte {id}: {errors}', [
                    'id' => $id,
                    'errors' => json_encode($itemModel->errors(), JSON_UNESCAPED_UNICODE),
                ]);
                return redirect()->back()->with('error', 'Impossible de publier cette carte.');
            }
            (new AuditLogModel())->logAction('Modération : Approbation Carte', "Le SuperAdmin a validé la nouvelle publication de la carte ID {$id} ('{$item->titre}').");
        }

        return redirect()->back()->with('message', 'Nouvelle carte validée ! Elle est désormais visible de tous avec le statut Public.');
    }

    public function reject($id)
    {
        $itemModel = new ItemModel();
        $item = $itemModel->find($id);

        if ($item) {
            if (!$itemModel->update($id, [
                'is_public' => 0,
                'status'    => 'Aucun',
            ])) {
                log_message('error', '[Moderation] Échec refus carte {id}: {errors}', [
                    'id' => $id,
                    'errors' => json_encode($itemModel->errors(), JSON_UNESCAPED_UNICODE),
                ]);
                return redirect()->back()->with('error', 'Impossible de refuser cette carte.');
            }
            (new AuditLogModel())->logAction('Modération : Refus Carte', "Le SuperAdmin a refusé la publication de la carte ID {$id} ('{$item->titre}'). Rétrogradation en privée.");
        }

        return redirect()->back()->with('error', "Nouvelle carte refusée. Elle est repassée en privée pour l'utilisateur.");
    }

    public function approveRevision($revisionId)
    {
        $revisionModel = new ItemRevisionModel();
        $itemModel = new ItemModel();

        $revision = $revisionModel->find($revisionId);

        if ($revision && 'pending' === $revision['revision_status']) {
            $updateData = [
                'titre' => $revision['titre'], 'sous_categorie' => $revision['sous_categorie'],
                'status' => 'Public',
                'image' => $revision['image'],
                'lien' => $revision['lien'], 'description' => $revision['description'],
                'saison' => $revision['saison'], 'total_saisons' => $revision['total_saisons'],
                'episode' => $revision['episode'], 'total_episodes' => $revision['total_episodes'],
                'date_sortie' => $revision['date_sortie'],
            ];

            $originalItem = $itemModel->find($revision['original_item_id']);
            $adminDeadLinkUpdate = $originalItem
                && in_array((string) ($originalItem->link_status ?? 'ok'), ['dead', 'reported'], true)
                && (string) ($originalItem->lien ?? '') !== (string) ($revision['lien'] ?? '');

            if ($adminDeadLinkUpdate) {
                $updateData['link_status'] = 'ok';
            }

            if (!$originalItem) {
                return redirect()->back()->with('error', 'La carte d’origine n’existe plus. La révision reste en attente de traitement.');
            }

            $db = db_connect();
            $db->transBegin();

            try {
                if (!$itemModel->update($revision['original_item_id'], $updateData)) {
                    throw new \RuntimeException('Échec de mise à jour de la carte : ' . json_encode($itemModel->errors(), JSON_UNESCAPED_UNICODE));
                }

                if (!$revisionModel->update($revisionId, ['revision_status' => 'approved'])) {
                    throw new \RuntimeException('Échec de mise à jour du statut de la révision : ' . json_encode($revisionModel->errors(), JSON_UNESCAPED_UNICODE));
                }

                if ($db->transStatus() === false) {
                    throw new \RuntimeException('La transaction de modération a échoué.');
                }

                $db->transCommit();
            } catch (\Throwable $e) {
                $db->transRollback();
                log_message('error', '[Moderation] Approbation révision {id} annulée : {message}', [
                    'id' => $revisionId,
                    'message' => $e->getMessage(),
                ]);
                return redirect()->back()->with('error', 'Impossible d’approuver cette modification. Aucune modification partielle n’a été conservée.');
            }

            if ($adminDeadLinkUpdate) {
                $this->handleAdminDeadLinkUpdate(
                    (string) ($originalItem->lien ?? ''),
                    (string) ($revision['lien'] ?? '')
                );
            }

            (new AuditLogModel())->logAction('Modération : Approbation Draft', "Validation du Draft ID {$revisionId}. Les données de la carte publique ID {$revision['original_item_id']} ('{$revision['titre']}') ont été écrasées avec succès.");

            return redirect()->back()->with('message', 'La modification a été fusionnée et est maintenant en ligne.');
        }

        return redirect()->back()->with('error', 'Révision introuvable ou déjà traitée.');
    }

    public function rejectRevision($revisionId)
    {
        $revisionModel = new ItemRevisionModel();
        $revision = $revisionModel->find($revisionId);

        if (!$revision || $revision['revision_status'] !== 'pending') {
            return redirect()->back()->with('error', 'Révision introuvable ou déjà traitée.');
        }

        if (!$revisionModel->update($revisionId, ['revision_status' => 'rejected'])) {
            log_message('error', '[Moderation] Échec du refus de la révision {id}: {errors}', [
                'id' => $revisionId,
                'errors' => json_encode($revisionModel->errors(), JSON_UNESCAPED_UNICODE),
            ]);
            return redirect()->back()->with('error', 'Impossible de refuser cette modification.');
        }

        (new AuditLogModel())->logAction('Modération : Refus Draft', "Rejet du Draft ID {$revisionId} pour la carte ID {$revision['original_item_id']}. La version publique n'a pas été affectée.");

        return redirect()->back()->with('message', 'La modification a été refusée.');
    }

    public function delete($id)
    {
        $itemModel = new ItemModel();
        $item = $itemModel->find($id);

        if (!$item) {
            return redirect()->back()->with('error', 'Carte introuvable.');
        }

        $db = db_connect();
        $cronLogModel = new CronLogModel();
        $db->transBegin();

        try {
            $associatedReports = $cronLogModel->whereIn('task_name', [
                CronLogModel::TASK_PENDING_USER_REPORT,
                CronLogModel::TASK_CONFIRMED_DEAD,
            ])->where('item_id', $id)->findAll();

            foreach ($associatedReports as $report) {
                $host = $this->normalizeReportHost((string) ($report['url_testee'] ?? ''));
                $remainingCards = $host === null ? [] : array_values(array_filter(
                    $this->activeCardsForReportHost($host),
                    static fn ($card) => (int) $card->id !== (int) $id
                ));

                if ($remainingCards !== []) {
                    if (!$cronLogModel->update($report['id'], [
                        'item_id' => $remainingCards[0]->id,
                        'titre' => $remainingCards[0]->titre,
                    ])) {
                        throw new \RuntimeException('Échec du transfert d’un signalement.');
                    }
                } elseif (!$cronLogModel->delete($report['id'])) {
                    throw new \RuntimeException('Échec de la suppression d’un signalement.');
                }
            }

            if (!$cronLogModel->where('item_id', $id)->delete()) {
                throw new \RuntimeException('Échec du nettoyage des signalements liés.');
            }
            if ($db->tableExists('private_message_item_copies')
                && !$db->table('private_message_item_copies')->where('item_id', $id)->delete()) {
                throw new \RuntimeException('Échec du nettoyage des références de cartes partagées.');
            }

            if (!(new ItemRevisionModel())->where('original_item_id', $id)->delete()) {
                throw new \RuntimeException('Échec du nettoyage des révisions liées.');
            }

            // Cette action est annoncée comme définitive dans l’interface :
            // le second argument force donc la suppression physique.
            if (!$itemModel->delete($id, true)) {
                throw new \RuntimeException('Échec de la suppression définitive de la carte.');
            }

            if ($db->transStatus() === false) {
                throw new \RuntimeException('La transaction de suppression a échoué.');
            }

            $db->transCommit();
        } catch (\Throwable $e) {
            $db->transRollback();
            log_message('error', '[Moderation] Suppression carte {id} annulée : {message}', [
                'id' => $id,
                'message' => $e->getMessage(),
            ]);
            return redirect()->back()->with('error', 'Impossible de supprimer définitivement cette carte. Aucune modification partielle n’a été conservée.');
        }

        (new AuditLogModel())->logAction('Modération : Suppression Carte', "Suppression définitive de la carte ID {$id} ('{$item->titre}').");

        return redirect()->back()->with('message', "La carte '{$item->titre}' a été définitivement supprimée.");
    }

    public function deadLinks()
    {
        $deadItems = db_connect()->table('item')
            ->select('id AS item_id, titre, lien AS url_testee')
            ->where('link_status', 'dead')
            ->where('deleted_at', null)
            ->get()->getResultArray();

        $domains = [];
        $normalizedDeadItems = [];
        foreach ($deadItems as $deadItem) {
            $domain = $this->normalizeReportHost((string) ($deadItem['url_testee'] ?? ''));
            if ($domain === null) {
                continue;
            }
            $domains[$domain] = $domain;
            $deadItem['url_testee'] = 'https://' . $domain . '/';
            $normalizedDeadItems[] = $deadItem;
        }
        $domains = array_values($domains);
        sort($domains);

        $whitelistModel = new WhitelistModel();
        $validDomains = [];
        foreach ($whitelistModel->getAllOrdered() as $entry) {
            $host = $this->normalizeReportHost((string) ($entry['domain'] ?? ''));
            if ($host === null) {
                continue;
            }

            $url = 'https://' . $host . '/';
            if (! ExternalUrlGuard::isPublicHttpUrl($url)) {
                continue;
            }

            $validDomains[] = [
                'id'           => (int) $entry['id'],
                'host'         => $host,
                'url'          => $url,
                'created_at'   => $entry['created_at'] ?? null,
                'is_protected' => $whitelistModel->isProtectionActive($entry['created_at'] ?? null),
                'expires_at'   => $whitelistModel->getProtectionExpiresAt($entry['created_at'] ?? null),
            ];
        }

        return view('admin/items/dead_links', [
            'deadItems'      => $normalizedDeadItems,
            'pendingReports' => (new CronLogModel())->where('task_name', CronLogModel::TASK_PENDING_USER_REPORT)->orderBy('last_run', 'ASC')->findAll(),
            'domains'        => $domains,
            'validDomains'   => $validDomains,
        ]);
    }

    /**
     * Protège le nouveau domaine après une correction administrative et retire
     * l'ancienne alerte uniquement si aucune autre carte ne la justifie.
     */
    private function handleAdminDeadLinkUpdate(string $oldUrl, string $newUrl): void
    {
        $oldHost = $this->normalizeReportHost($oldUrl);
        $newHost = $this->normalizeReportHost($newUrl);

        if ($newHost !== null) {
            (new WhitelistModel())->upsertDomain($newHost);
        }

        if ($oldHost === null) {
            return;
        }

        $items = db_connect()->table('item')
            ->select('lien')
            ->where('deleted_at', null)
            ->whereIn('link_status', ['reported', 'dead'])
            ->get()->getResultArray();

        foreach ($items as $item) {
            if ($this->normalizeReportHost((string) ($item['lien'] ?? '')) === $oldHost) {
                return;
            }
        }

        $cronLogs = new CronLogModel();
        $logs = $cronLogs->whereIn('task_name', [
            CronLogModel::TASK_PENDING_USER_REPORT,
            CronLogModel::TASK_CONFIRMED_DEAD,
        ])->findAll();

        foreach ($logs as $log) {
            if ($this->normalizeReportHost((string) ($log['url_testee'] ?? '')) === $oldHost) {
                $cronLogs->delete((int) $log['id']);
            }
        }
    }

    private function normalizeReportHost(string $url): ?string
    {
        if (! preg_match('~^https?://~i', $url) && ! str_starts_with($url, '//')) {
            $url = 'https://' . $url;
        } elseif (str_starts_with($url, '//')) {
            $url = 'https:' . $url;
        }
        $host = parse_url($url, PHP_URL_HOST);
        if (! is_string($host) || $host === '') {
            return null;
        }
        return (string) preg_replace('/^www\./i', '', strtolower(rtrim($host, '.')));
    }

    private function activeCardsForReportHost(string $host): array
    {
        $candidates = (new ItemModel())->getActiveNonPersonalCandidatesByHost($host);

        return array_values(array_filter(
            $candidates,
            fn ($item) => $this->normalizeReportHost((string) $item->lien) === $host
        ));
    }

    public function approveUserLinkReport(string $id)
    {
        if (! ctype_digit($id) || (int) $id < 1) {
            return redirect()->back()->with('error', 'Identifiant de signalement invalide.');
        }
        $id = (int) $id;
        $cronLogs = new CronLogModel();
        $report = $cronLogs->find($id);
        if (! $report || $report['task_name'] !== CronLogModel::TASK_PENDING_USER_REPORT) {
            return redirect()->back()->with('error', 'Ce signalement est introuvable ou déjà traité.');
        }

        $host = $this->normalizeReportHost((string) $report['url_testee']);
        if ($host === null) {
            return redirect()->back()->with('error', 'Le domaine du signalement est invalide.');
        }
        $db = db_connect();
        $db->transBegin();
        try {
            $cards = $this->activeCardsForReportHost($host);
            if ($cards === []) {
                throw new \RuntimeException('Aucune carte active ne correspond à ce domaine.');
            }
            $cardIds = array_map(static fn ($c): int => (int) $c->id, $cards);
            if (!$db->table('item')
                ->whereIn('id', $cardIds)
                ->update(['link_status' => 'dead', 'updated_at' => date('Y-m-d H:i:s')])) {
                throw new \RuntimeException('Échec de mise à jour des cartes signalées.');
            }

            if (!$cronLogs->update($id, [
                'task_name' => CronLogModel::TASK_CONFIRMED_DEAD,
                'url_testee' => 'https://' . $host . '/',
                'code_erreur' => 0,
            ])) {
                throw new \RuntimeException('Échec de mise à jour du signalement.');
            }
            (new AuditLogModel())->logAction('Signalement confirmé', "Domaine {$host} confirmé comme mort par l’administration (" . count($cards) . ' carte(s)).');
            if (! $db->transStatus()) {
                throw new \RuntimeException('La transaction de modération a échoué.');
            }
            $db->transCommit();
            return redirect()->back()->with('message', "Le domaine {$host} est confirmé comme mort.");
        } catch (\Throwable $e) {
            $db->transRollback();
            log_message('error', 'Échec de confirmation du signalement {id}: {message}', ['id' => $id, 'message' => $e->getMessage()]);
            return redirect()->back()->with('error', 'Le signalement n’a pas pu être confirmé.');
        }
    }

    public function rejectUserLinkReport(string $id)
    {
        if (! ctype_digit($id) || (int) $id < 1) {
            return redirect()->back()->with('error', 'Identifiant de signalement invalide.');
        }
        $id = (int) $id;
        $cronLogs = new CronLogModel();
        $report = $cronLogs->find($id);
        if (! $report || $report['task_name'] !== CronLogModel::TASK_PENDING_USER_REPORT) {
            return redirect()->back()->with('error', 'Ce signalement est introuvable ou déjà traité.');
        }

        $host = $this->normalizeReportHost((string) $report['url_testee']);
        if ($host === null) {
            return redirect()->back()->with('error', 'Le domaine du signalement est invalide.');
        }
        $db = db_connect();
        $db->transBegin();
        try {
            $reportedIds = [];
            foreach ($this->activeCardsForReportHost($host) as $card) {
                if ($card->link_status === 'reported') {
                    $reportedIds[] = (int) $card->id;
                }
            }
            if ($reportedIds !== []) {
                if (!$db->table('item')
                    ->whereIn('id', $reportedIds)
                    ->update(['link_status' => 'ok', 'updated_at' => date('Y-m-d H:i:s')])) {
                    throw new \RuntimeException('Échec de restauration des cartes après rejet.');
                }
            }

            if (!$cronLogs->update($id, ['task_name' => CronLogModel::TASK_REJECTED_USER_REPORT])) {
                throw new \RuntimeException('Échec de mise à jour du statut du signalement.');
            }
            (new WhitelistModel())->upsertDomain($host);

            (new AuditLogModel())->logAction('Signalement rejeté', "Signalement du domaine {$host} rejeté par l’administration; délai de protection de " . WhitelistModel::PROTECTION_DAYS . " jours appliqué.");
            if (! $db->transStatus()) {
                throw new \RuntimeException('La transaction de modération a échoué.');
            }
            $db->transCommit();
            return redirect()->back()->with('message', "Signalement rejeté. {$host} est protégé contre les nouveaux signalements pendant " . WhitelistModel::PROTECTION_DAYS . " jours.");
        } catch (\Throwable $e) {
            $db->transRollback();
            log_message('error', 'Échec du rejet du signalement {id}: {message}', ['id' => $id, 'message' => $e->getMessage()]);
            return redirect()->back()->with('error', 'Le signalement n’a pas pu être rejeté.');
        }
    }

    public function declareValidDomainDead(string $id)
    {
        if (! ctype_digit($id) || (int) $id < 1) {
            return redirect()->back()->with('error', 'Identifiant de domaine invalide.');
        }

        $id = (int) $id;
        $whitelistModel = new WhitelistModel();
        $entry = $whitelistModel->find($id);

        if (! $entry) {
            return redirect()->back()->with('error', 'Ce domaine valide est introuvable ou a déjà été retiré.');
        }

        $host = $this->normalizeReportHost((string) ($entry['domain'] ?? ''));
        if ($host === null) {
            return redirect()->back()->with('error', 'Le domaine enregistré est invalide.');
        }

        $db = db_connect();
        $db->transBegin();
        try {
            $cards = $this->activeCardsForReportHost($host);
            $cronLogs = new CronLogModel();

            if ($cards !== []) {
                $cardIds = array_map(static fn ($c): int => (int) $c->id, $cards);
                if (!$db->table('item')
                    ->whereIn('id', $cardIds)
                    ->update(['link_status' => 'dead', 'updated_at' => date('Y-m-d H:i:s')])) {
                    throw new \RuntimeException('Échec de mise à jour des cartes du domaine.');
                }
            }

            if (!$whitelistModel->delete($id)) {
                throw new \RuntimeException('Échec de retrait du domaine de la liste des domaines valides.');
            }

            $existingLogs = $cronLogs->whereIn('task_name', [
                CronLogModel::TASK_PENDING_USER_REPORT,
                CronLogModel::TASK_CONFIRMED_DEAD,
            ])->findAll();

            $logIdsToDelete = [];
            foreach ($existingLogs as $log) {
                if ($this->normalizeReportHost((string) ($log['url_testee'] ?? '')) === $host) {
                    $logIdsToDelete[] = (int) $log['id'];
                }
            }
            if ($logIdsToDelete !== [] && !$cronLogs->whereIn('id', $logIdsToDelete)->delete()) {
                throw new \RuntimeException('Échec de suppression des anciens signalements.');
            }

            if ($cards !== [] && !$cronLogs->insert([
                'item_id'     => $cards[0]->id,
                'titre'       => $cards[0]->titre,
                'url_testee'  => 'https://' . $host . '/',
                'code_erreur' => 0,
                'task_name'   => CronLogModel::TASK_CONFIRMED_DEAD,
                'last_run'    => date('Y-m-d H:i:s'),
            ])) {
                throw new \RuntimeException('Échec de création du signalement confirmé.');
            }

            $count = count($cards);
            (new AuditLogModel())->logAction(
                'Domaine déclaré mort',
                "Le domaine {$host} a été retiré des domaines valides et déclaré comme mort par l’administration ({$count} carte(s) impactée(s))."
            );

            if (! $db->transStatus()) {
                throw new \RuntimeException('La transaction de passage en lien mort a échoué.');
            }

            $db->transCommit();

            if ($count === 0) {
                return redirect()->back()->with('message', "Le domaine {$host} a été retiré des domaines valides (aucune carte active associée).");
            }

            return redirect()->back()->with('message', "Le domaine {$host} a été déclaré comme mort ({$count} carte(s) impactée(s)).");
        } catch (\Throwable $e) {
            $db->transRollback();
            log_message('error', 'Échec du passage en lien mort pour le domaine valide {id}: {message}', [
                'id'      => $id,
                'message' => $e->getMessage(),
            ]);
            return redirect()->back()->with('error', 'Impossible de déclarer ce domaine comme mort.');
        }
    }

    public function bulkUpdateDomain()
    {
        if (!$this->request->is('post')) {
            return redirect()->back();
        }

        $oldInput = trim((string) $this->request->getPost('old_domain'));
        $newInput = trim((string) $this->request->getPost('new_domain'));

        $parseDomain = static function (string $input): ?string {
            if ($input === '') {
                return null;
            }

            $candidate = preg_match('~^https?://~i', $input) ? $input : 'https://' . $input;
            $parts = parse_url($candidate);

            if (!is_array($parts)
                || empty($parts['host'])
                || isset($parts['user'])
                || isset($parts['pass'])
                || isset($parts['query'])
                || isset($parts['fragment'])
                || (isset($parts['path']) && !in_array($parts['path'], ['', '/'], true))
                || isset($parts['port'])) {
                return null;
            }

            return strtolower(rtrim((string) $parts['host'], '.'));
        };

        $oldHostInput = $parseDomain($oldInput);
        $newHost = $parseDomain($newInput);
        $oldHost = $oldHostInput !== null ? $this->normalizeReportHost($oldHostInput) : null;

        if ($oldHost === null || $newHost === null
            || !ExternalUrlGuard::isPublicHttpUrl('https://' . $newHost . '/')) {
            return redirect()->back()->with('error', 'Les deux domaines doivent être des noms de domaine valides, sans chemin ni paramètres.');
        }

        $itemModel = new ItemModel();
        $itemsToUpdate = $itemModel->findAll();
        $batchData = [];
        $itemIds = [];
        $now = date('Y-m-d H:i:s');

        foreach ($itemsToUpdate as $item) {
            $url = (string) ($item->lien ?? '');
            $parts = parse_url($url);
            if (!is_array($parts) || empty($parts['host'])) {
                continue;
            }

            if ($this->normalizeReportHost($url) !== $oldHost) {
                continue;
            }

            $scheme = strtolower((string) ($parts['scheme'] ?? 'https'));
            if (!in_array($scheme, ['http', 'https'], true)) {
                continue;
            }

            $replacementUrl = $scheme . '://' . $newHost
                . (isset($parts['port']) ? ':' . $parts['port'] : '')
                . (string) ($parts['path'] ?? '')
                . (isset($parts['query']) ? '?' . $parts['query'] : '')
                . (isset($parts['fragment']) ? '#' . $parts['fragment'] : '');

            if (!ExternalUrlGuard::isPublicHttpUrl($replacementUrl)) {
                continue;
            }

            $itemIds[] = (int) $item->id;
            $batchData[] = [
                'id'          => (int) $item->id,
                'lien'        => $replacementUrl,
                'link_status' => 'ok',
                'updated_at'  => $now,
            ];
        }

        $count = count($batchData);
        if ($count === 0) {
            return redirect()->back()->with('error', "Aucune carte ne référence exactement le domaine '{$oldHost}'.");
        }

        $db = db_connect();
        $db->transBegin();

        try {
            if ($db->table('item')->updateBatch($batchData, 'id') === false) {
                throw new \RuntimeException('Échec de la mise à jour des liens.');
            }

            (new WhitelistModel())->upsertDomain($newHost);

            if (!(new CronLogModel())->whereIn('item_id', $itemIds)->delete()) {
                throw new \RuntimeException('Échec du nettoyage des signalements associés.');
            }

            if ($db->transStatus() === false) {
                throw new \RuntimeException('La transaction de remplacement de domaine a échoué.');
            }

            $db->transCommit();
        } catch (\Throwable $e) {
            $db->transRollback();
            log_message('error', '[Moderation] Remplacement domaine {old} vers {new} annulé : {message}', [
                'old' => $oldHost,
                'new' => $newHost,
                'message' => $e->getMessage(),
            ]);
            return redirect()->back()->with('error', 'Impossible de remplacer le domaine. Aucune modification partielle n’a été conservée.');
        }

        (new AuditLogModel())->logAction('Maintenance', "Migration de '{$oldHost}' vers '{$newHost}' sur {$count} carte(s).");

        return redirect()->back()->with('message', "Le domaine a été remplacé sur {$count} carte(s).");
    }

    public function falseNegativeDomain()
    {
        $url = (string) ($this->request->getPost('url') ?? $this->request->getGet('url') ?? '');

        if ('' === $url) {
            return redirect()->back();
        }

        $cronLogModel = new CronLogModel();
        $whitelistModel = new WhitelistModel();
        $db = db_connect();

        $host = $this->normalizeReportHost($url) ?? '';
        $count = 0;

        if ($host !== '') {
            $idsToRestore = [];
            foreach ($this->activeCardsForReportHost($host) as $card) {
                if (in_array($card->link_status, ['dead', 'reported'], true)) {
                    $idsToRestore[] = (int) $card->id;
                }
            }
            $count = count($idsToRestore);
            $db->transBegin();

            try {
                if ($count > 0 && !$db->table('item')
                    ->whereIn('id', $idsToRestore)
                    ->update(['link_status' => 'ok', 'updated_at' => date('Y-m-d H:i:s')])) {
                    throw new \RuntimeException('Échec de restauration des liens.');
                }

                $whitelistModel->upsertDomain($host);

                $logs = $cronLogModel->where('task_name', CronLogModel::TASK_CONFIRMED_DEAD)->findAll();
                $logIdsToDelete = [];
                foreach ($logs as $log) {
                    if ($this->normalizeReportHost((string) ($log['url_testee'] ?? '')) === $host) {
                        $logIdsToDelete[] = (int) $log['id'];
                    }
                }
                if ($logIdsToDelete !== [] && !$cronLogModel->whereIn('id', $logIdsToDelete)->delete()) {
                    throw new \RuntimeException('Échec de suppression des alertes confirmées.');
                }

                if ($db->transStatus() === false) {
                    throw new \RuntimeException('La transaction de correction du faux négatif a échoué.');
                }

                $db->transCommit();
            } catch (\Throwable $e) {
                $db->transRollback();
                log_message('error', '[Moderation] Correction faux négatif {host} annulée : {message}', [
                    'host' => $host,
                    'message' => $e->getMessage(),
                ]);
                return redirect()->back()->with('error', 'Impossible de corriger cette alerte. Aucune modification partielle n’a été conservée.');
            }
        }

        (new AuditLogModel())->logAction('Faux Négatif', "L'alerte pour le domaine {$url} a été ignorée ({$count} cartes restaurées) et mise en whitelist temporaire pour " . WhitelistModel::PROTECTION_DAYS . " jours.");

        return redirect()->back()->with('message', "Alerte retirée. Le domaine est considéré comme fonctionnel et ne pourra pas être signalé pendant " . WhitelistModel::PROTECTION_DAYS . " jours ({$count} carte(s) restaurée(s)).");
    }
}