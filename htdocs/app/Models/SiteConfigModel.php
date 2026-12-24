<?php

declare(strict_types=1);

namespace App\Models;

use CodeIgniter\Model;

/**
 * Modèle regroupant les configurations de scraping/disponibilité pour les domaines supportés.
 */
class SiteConfigModel extends Model
{
    public const CACHE_KEY = 'parsing_sites_config';
    private const CACHE_TTL = 43200; // 12 heures

    protected $table = 'sites_config';
    protected $primaryKey = 'id';
    protected $returnType = 'array';
    protected $allowedFields = [
        'domain',
        'regex_episode',
        'indicateurs_page_invalide',
        'indicateurs_lecteur',
        'is_active',
    ];
    protected $useTimestamps = false;

    /**
     * Retourne les configurations actives avec leurs indicateurs JSON décodés (mis en cache).
     */
    public function getActiveConfigsCached(): array
    {
        $sites = cache(self::CACHE_KEY);
        if (is_array($sites)) {
            return $sites;
        }

        $sites = $this->where('is_active', 1)->findAll();
        foreach ($sites as &$site) {
            $site['ind_page'] = json_decode((string) $site['indicateurs_page_invalide'], true) ?? [];
            $site['ind_lect'] = json_decode((string) $site['indicateurs_lecteur'], true) ?? [];
        }
        unset($site);

        cache()->save(self::CACHE_KEY, $sites, self::CACHE_TTL);

        return $sites;
    }

    /**
     * Retourne uniquement la liste des domaines actifs depuis le cache.
     *
     * @return list<string>
     */
    public function getActiveDomainsCached(): array
    {
        return array_values(array_column($this->getActiveConfigsCached(), 'domain'));
    }

    public function clearCache(): void
    {
        cache()->delete(self::CACHE_KEY);
    }
}
