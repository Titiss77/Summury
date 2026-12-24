<?php

declare(strict_types=1);

namespace App\Models;

use App\Entities\Item;
use CodeIgniter\Model;

/**
 * Modèle principal gérant les cartes (Items) de l'application.
 */
class ItemModel extends Model
{
    public const PERSONAL_DIVISION_ID = 12;
    private const CACHE_TTL = 43200; // 12 heures

    protected $table = 'item';
    protected $primaryKey = 'id';
    protected $useAutoIncrement = true;
    protected $returnType = Item::class;

    protected $allowedFields = [
        'id_user',
        'transfer_original_owner_id',
        'transfer_ignored',
        'id_division',
        'sous_categorie',
        'titre',
        'titre_original',
        'status',
        'is_public',
        'description',
        'date_sortie',
        'image',
        'lien',
        'link_status',
        'saison',
        'total_saisons',
        'episode',
        'total_episodes',
        'position',
        'episode_global',
        'total_episodes_global',
    ];

    protected $useSoftDeletes = true;

    protected $useTimestamps = true;
    protected $dateFormat = 'datetime';
    protected $createdField = 'created_at';
    protected $updatedField = 'updated_at';
    protected $deletedField = 'deleted_at';

    /**
     * Récupère les cartes triées et structurées par Onglet > Division > Sous-catégorie.
     *
     * @param null|mixed $userId
     * @param null|mixed $headerId
     */
    public function getItemsGroupedByHeaderAndDivision(
        $userId = null,
        $headerId = null
    ) {
        $builder = $this->db
            ->table('item i')
            ->select('h.nom AS header_nom, d.nom AS division_nom, i.*')
            ->join('division d', 'i.id_division = d.id')
            ->join('header h', 'd.id_header = h.id')
            ->where('i.id_user !=', 0)
            ->where('i.deleted_at IS NULL')
        ;

        if (null === $userId) {
            $builder->where('i.is_public', 1)
                ->where('i.id_division !=', self::PERSONAL_DIVISION_ID)
            ;
        } else {
            $builder
                ->groupStart()
                ->where('i.id_user', $userId)
                ->orGroupStart()
                ->where('i.is_public', 1)
                ->where('i.id_division !=', self::PERSONAL_DIVISION_ID)
                ->groupEnd()
                ->groupEnd()
            ;
        }

        if (null !== $headerId) {
            $builder->where('h.id', $headerId);
        }

        $results = $builder
            ->orderBy('h.id', 'ASC')
            ->orderBy('d.id', 'ASC')
            ->orderBy('i.position', 'ASC')
            ->get()
            ->getCustomResultObject(Item::class)
        ;

        $groupedData = [];

        foreach ($results as $item) {
            $header = $item->header_nom;
            $division = $item->division_nom;
            $subCat = empty($item->sous_categorie)
                ? 'Sans sous-catégorie'
                : $item->sous_categorie;

            $groupedData[$header][$division][$subCat][] = $item;
        }

        return $groupedData;
    }

    /**
     * Récupère uniquement les onglets contenant au moins une carte visible.
     *
     * @param null|mixed $userId
     */
    public function getActiveHeaders($userId = null)
    {
        $builder = $this->db
            ->table('header h')
            ->select('h.*')
            ->distinct()
            ->join('division d', 'd.id_header = h.id')
            ->join('item i', 'i.id_division = d.id')
            ->where('i.deleted_at IS NULL')
            ->where('i.id_user !=', 0)
        ;

        if (null === $userId) {
            $builder->where('i.is_public', 1)
                ->where('i.id_division !=', self::PERSONAL_DIVISION_ID)
            ;
        } else {
            $builder
                ->groupStart()
                ->where('i.id_user', $userId)
                ->orGroupStart()
                ->where('i.is_public', 1)
                ->where('i.id_division !=', self::PERSONAL_DIVISION_ID)
                ->groupEnd()
                ->groupEnd()
            ;
        }

        return $builder
            ->orderBy('h.id', 'ASC')
            ->get()
            ->getResultArray()
        ;
    }

    /**
     * Récupère toutes les divisions (avec cache).
     */
    public function getDivisions(): array
    {
        $cached = cache('item_divisions_all');
        if (is_array($cached)) {
            return $cached;
        }

        $rows = $this->db
            ->table('division')
            ->orderBy('id', 'ASC')
            ->get()
            ->getResultArray()
        ;

        cache()->save('item_divisions_all', $rows, self::CACHE_TTL);

        return $rows;
    }

    /**
     * Récupère tous les onglets (avec cache).
     */
    public function getHeaders(): array
    {
        $cached = cache('item_headers_all');
        if (is_array($cached)) {
            return $cached;
        }

        $rows = $this->db
            ->table('header')
            ->orderBy('id', 'ASC')
            ->get()
            ->getResultArray()
        ;

        cache()->save('item_headers_all', $rows, self::CACHE_TTL);

        return $rows;
    }

    /**
     * Récupère les cartes publiques appartenant à des utilisateurs standards.
     */
    public function checkToGlobal()
    {
        return $this
            ->where('id_division <=', 11)
            ->where('is_public', 1)
            ->where('id_user !=', 1)
            ->where('transfer_ignored', 0)
            ->orderBy('created_at', 'DESC')
            ->findAll()
        ;
    }

    /**
     * Récupère les cartes transférées à l'administration avec leur propriétaire d'origine.
     */
    public function getItemsTransferredToAdmin(): array
    {
        return $this->db
            ->table('item i')
            ->select('i.*, u.username AS original_owner_name')
            ->join('users u', 'u.id = i.transfer_original_owner_id')
            ->where('i.id_user', 1)
            ->where('i.transfer_original_owner_id IS NOT NULL', null, false)
            ->where('i.deleted_at IS NULL', null, false)
            ->orderBy('i.updated_at', 'DESC')
            ->get()
            ->getCustomResultObject(Item::class)
        ;
    }

    /**
     * Récupère les cartes publiques écartées des propositions de transfert.
     */
    public function getIgnoredTransferItems(): array
    {
        return $this->db
            ->table('item i')
            ->select('i.*, u.username AS owner_name')
            ->join('users u', 'u.id = i.id_user', 'left')
            ->where('i.id_division <=', 11)
            ->where('i.is_public', 1)
            ->where('i.id_user !=', 1)
            ->where('i.transfer_ignored', 1)
            ->where('i.deleted_at IS NULL', null, false)
            ->orderBy('i.created_at', 'DESC')
            ->get()
            ->getCustomResultObject(Item::class)
        ;
    }

    /**
     * Récupère la liste des cartes placées dans la corbeille.
     *
     * @param null|mixed $userId
     */
    public function getDeletedItems($userId = null)
    {
        $builder = $this->db
            ->table('item i')
            ->select('u.username AS author_name, i.*')
            ->join('users u', 'i.id_user = u.id', 'left')
            ->where('i.deleted_at IS NOT NULL')
        ;

        if (null !== $userId) {
            $builder->where('i.id_user', $userId);
        }

        return $builder
            ->orderBy('i.deleted_at', 'DESC')
            ->get()
            ->getCustomResultObject(Item::class)
        ;
    }

    /**
     * Récupère toutes les statistiques nécessaires au profil avec UNE SEULE requête SQL.
     */
    public function getUserProfileStats(int $userId): array
    {
        $syncedCondition = '
            id_division IN (1, 4)
            AND episode IS NOT NULL
            AND total_episodes IS NOT NULL
        ';

        $enCoursCondition = "
            status = 'En cours'
            AND {$syncedCondition}
        ";

        $enPauseCondition = "
            status = 'En pause'
            AND {$syncedCondition}
        ";

        $row = $this->db
            ->table($this->table)
            ->select('COUNT(*) AS total_items', false)
            ->select('SUM(CASE WHEN is_public = 1 THEN 1 ELSE 0 END) AS public_items', false)
            ->select('SUM(CASE WHEN status = "À voir" THEN 1 ELSE 0 END) AS status_a_voir', false)
            ->select('SUM(CASE WHEN status = "En cours" THEN 1 ELSE 0 END) AS status_en_cours', false)
            ->select('SUM(CASE WHEN status = "En pause" THEN 1 ELSE 0 END) AS status_en_pause', false)
            ->select('SUM(CASE WHEN status = "Terminé" THEN 1 ELSE 0 END) AS status_termine', false)
            ->select('SUM(CASE WHEN status = "Aucun" THEN 1 ELSE 0 END) AS status_aucun', false)
            ->select(
                "SUM(
                    CASE
                        WHEN {$enCoursCondition}
                        THEN GREATEST(
                            0,
                            COALESCE(total_episodes_global, total_episodes)
                            - COALESCE(episode_global, episode, 1)
                            + 1
                        )
                        ELSE 0
                    END
                ) AS total_episodes_en_cours",
                false
            )
            ->select(
                "SUM(
                    CASE
                        WHEN {$enCoursCondition}
                        THEN GREATEST(0, COALESCE(total_saisons, 0) - COALESCE(saison, 0) + 1)
                        ELSE 0
                    END
                ) AS total_series_en_cours",
                false
            )
            ->select(
                "SUM(
                    CASE
                        WHEN {$enPauseCondition}
                        THEN GREATEST(
                            0,
                            COALESCE(total_episodes_global, total_episodes)
                            - COALESCE(episode_global, episode, 1)
                            + 1
                        )
                        ELSE 0
                    END
                ) AS total_episodes_en_pause",
                false
            )
            ->select(
                "SUM(
                    CASE
                        WHEN {$enPauseCondition}
                        THEN GREATEST(0, COALESCE(total_saisons, 0) - COALESCE(saison, 0) + 1)
                        ELSE 0
                    END
                ) AS total_series_en_pause",
                false
            )
            ->where('id_user', $userId)
            ->where('deleted_at IS NULL', null, false)
            ->get()
            ->getRowArray()
        ;

        $defaults = [
            'total_items' => 0,
            'public_items' => 0,
            'status_a_voir' => 0,
            'status_en_cours' => 0,
            'status_en_pause' => 0,
            'status_termine' => 0,
            'status_aucun' => 0,
            'total_series_en_cours' => 0,
            'total_episodes_en_cours' => 0,
            'total_series_en_pause' => 0,
            'total_episodes_en_pause' => 0,
        ];

        $row = array_merge($defaults, $row ?? []);

        return array_map('intval', $row);
    }

    /**
     * Récupère toutes les séries en cours et en pause avec UNE SEULE requête SQL.
     */
    public function getUserProfileSeries(int $userId): array
    {
        $rows = $this->db
            ->table($this->table)
            ->select(
                'titre,
                status,
                episode_global,
                total_episodes_global,
                episode,
                total_episodes,
                saison,
                total_saisons'
            )
            ->where('id_user', $userId)
            ->whereIn('status', ['En cours', 'En pause'])
            ->whereIn('id_division', [1, 4])
            ->where('deleted_at IS NULL', null, false)
            ->orderBy('position', 'ASC')
            ->get()
            ->getResult()
        ;

        $series = [
            'en_cours' => [],
            'en_pause' => [],
        ];

        foreach ($rows as $row) {
            $row->vu_global = null !== $row->episode_global
                ? max(0, (int) $row->episode_global - 1)
                : null;

            if (null !== $row->total_episodes_global || null !== $row->total_episodes) {
                $totalEpisodes = $row->total_episodes_global ?? $row->total_episodes;
                $episodeActuel = $row->episode_global ?? $row->episode ?? 1;

                $row->reste_global = max(
                    0,
                    (int) $totalEpisodes - (int) $episodeActuel + 1
                );
            } else {
                $row->reste_global = null;
            }

            if (null !== $row->total_saisons && null !== $row->saison) {
                $row->reste_s = max(
                    0,
                    (int) $row->total_saisons - (int) $row->saison + 1
                );
            } else {
                $row->reste_s = null;
            }

            if ('En cours' === $row->status) {
                $series['en_cours'][] = $row;
            } else {
                $series['en_pause'][] = $row;
            }
        }

        return $series;
    }

    /**
     * Récupère les cartes actives non-personnelles candidates pour un domaine donné.
     */
    public function getActiveNonPersonalCandidatesByHost(string $host): array
    {
        return $this->db
            ->table($this->table)
            ->select('id, titre, lien, link_status')
            ->where('deleted_at', null)
            ->where('id_division !=', self::PERSONAL_DIVISION_ID)
            ->where('lien IS NOT NULL', null, false)
            ->like('lien', $host)
            ->get()
            ->getResult()
        ;
    }
}
