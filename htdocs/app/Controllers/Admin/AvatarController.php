<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Libraries\AvatarCatalog;
use App\Libraries\ExternalUrlGuard;
use App\Models\AuditLogModel;
use CodeIgniter\Exceptions\PageNotFoundException;
use Config\Services;

class AvatarController extends BaseController
{
    private function checkSuperAdmin(): void
    {
        if (!auth()->loggedIn() || !auth()->user()->inGroup('superadmin')) {
            throw PageNotFoundException::forPageNotFound();
        }
    }

    /**
     * Affiche la page de gestion des avatars (recherche + catégories existantes).
     */
    public function index()
    {
        $this->checkSuperAdmin();

        return view('admin/avatars/index', [
            'categories'    => $this->getExistingCategories(),
            'searchResults' => null,
            'query'         => '',
            'limit'         => 7,
        ]);
    }

    /**
     * Interroge AniList, TVMaze et Jikan (MyAnimeList) pour proposer des packs complets.
     */
    public function search()
    {
        $this->checkSuperAdmin();

        $query = trim((string) $this->request->getPost('query'));
        $limit = max(1, min(20, (int) ($this->request->getPost('limit') ?? 7)));

        if ('' === $query) {
            return redirect()->to('a/av')->with('error', 'Veuillez saisir le nom d\'une œuvre.');
        }

        $client = Services::curlrequest([
            'timeout'         => 8,
            'connect_timeout' => 4,
            'http_errors'     => false,
            'user_agent'      => 'TitissSpace/1.0 AdminAvatarSearch',
        ]);

        $results = [
            $this->fetchAniListPack($client, $query, $limit),
            $this->fetchTvMazePack($client, $query, $limit),
            $this->fetchJikanPack($client, $query, $limit),
        ];

        return view('admin/avatars/index', [
            'categories'    => $this->getExistingCategories(),
            'searchResults' => $results,
            'query'         => $query,
            'limit'         => $limit,
        ]);
    }

    /**
     * Importe l'intégralité du pack sélectionné par le SuperAdmin (tout ou rien).
     */
    public function import()
    {
        $this->checkSuperAdmin();

        $categorie = trim((string) $this->request->getPost('categorie'));
        $source    = trim((string) $this->request->getPost('source'));
        $urlsJson  = (string) $this->request->getPost('urls_json');

        $urls = json_decode($urlsJson, true);
        if ('' === $categorie || !is_array($urls) || [] === $urls) {
            return redirect()->to('a/av')->with('error', 'Pack d\'avatars invalide ou vide.');
        }

        $categorie = mb_substr($categorie, 0, 100);
        $db        = db_connect();

        $existingUrls = array_flip(
            array_column(
                $db->table('avatar')->select('url')->get()->getResultArray(),
                'url'
            )
        );

        $inserted = 0;
        $skipped  = 0;

        foreach ($urls as $rawUrl) {
            $url = trim((string) $rawUrl);
            if ('' === $url || !ExternalUrlGuard::isPublicHttpUrl($url)) {
                continue;
            }
            if (isset($existingUrls[$url])) {
                ++$skipped;
                continue;
            }

            $db->table('avatar')->insert([
                'url'       => $url,
                'local'     => 0,
                'categorie' => $categorie,
            ]);

            $existingUrls[$url] = true;
            ++$inserted;
        }

        if ($inserted > 0) {
            (new AuditLogModel())->logAction(
                'Import Avatars',
                "Le SuperAdmin a importé {$inserted} avatar(s) depuis {$source} dans la catégorie '{$categorie}'."
            );

            $msg = "{$inserted} avatar(s) importé(s) dans la catégorie « {$categorie} ».";
            if ($skipped > 0) {
                $msg .= " ({$skipped} doublon(s) ignoré(s)).";
            }

            return redirect()->to('a/av')->with('message', $msg);
        }

        return redirect()->to('a/av')->with('error', 'Aucun nouvel avatar importé (tous étaient déjà présents en base).');
    }

    /**
     * Supprime une catégorie complète et tous ses avatars associés.
     */
    public function deleteCategory()
    {
        $this->checkSuperAdmin();

        $categorie = trim((string) $this->request->getPost('categorie'));
        if ('' === $categorie) {
            return redirect()->to('a/av')->with('error', 'Catégorie invalide.');
        }

        $db    = db_connect();
        $count = $db->table('avatar')->where('categorie', $categorie)->countAllResults();

        if ($count <= 0) {
            return redirect()->to('a/av')->with('error', "Catégorie « {$categorie} » introuvable.");
        }

        $db->table('avatar')->where('categorie', $categorie)->delete();

        (new AuditLogModel())->logAction(
            'Suppression Catégorie Avatars',
            "Le SuperAdmin a supprimé la catégorie d'avatars '{$categorie}' ({$count} image(s) supprimée(s))."
        );

        return redirect()->to('a/av')->with('message', "Catégorie « {$categorie} » supprimée ({$count} avatar(s) retiré(s)).");
    }

    /**
     * Liste les catégories actuellement en base avec aperçus.
     */
    private function getExistingCategories(): array
    {
        $grouped = AvatarCatalog::getGroupedCatalog();
        $list    = [];

        foreach ($grouped as $catName => $items) {
            $list[] = [
                'name'     => $catName,
                'count'    => count($items),
                'previews' => array_slice($items, 0, 6),
            ];
        }

        return $list;
    }

    private function fetchAniListPack($client, string $query, int $limit): array
    {
        $pack = [
            'source'    => 'AniList',
            'categorie' => $query,
            'items'     => [],
            'error'     => null,
        ];

        $graphql = <<<'GRAPHQL'
            query ($search: String, $perPage: Int) {
              Media(search: $search, type: ANIME, sort: POPULARITY_DESC) {
                title { english romaji }
                characters(sort: [ROLE, FAVOURITES_DESC], perPage: $perPage) {
                  nodes {
                    name { full }
                    image { large }
                  }
                }
              }
            }
            GRAPHQL;

        try {
            $response = $client->post('https://graphql.anilist.co', [
                'headers' => [
                    'Content-Type' => 'application/json',
                    'Accept'       => 'application/json',
                ],
                'json' => [
                    'query'     => $graphql,
                    'variables' => [
                        'search'  => $query,
                        'perPage' => $limit,
                    ],
                ],
            ]);

            if (200 !== $response->getStatusCode()) {
                $pack['error'] = "Aucun résultat (HTTP {$response->getStatusCode()}).";
                return $pack;
            }

            $body  = json_decode((string) $response->getBody(), true);
            $media = $body['data']['Media'] ?? null;
            if (!is_array($media)) {
                return $pack;
            }

            $pack['categorie'] = trim((string) ($media['title']['english'] ?? $media['title']['romaji'] ?? $query));
            foreach ($media['characters']['nodes'] ?? [] as $node) {
                $url = trim((string) ($node['image']['large'] ?? ''));
                if ('' === $url || str_contains($url, 'default.jpg')) {
                    continue;
                }
                $pack['items'][] = [
                    'name' => trim((string) ($node['name']['full'] ?? 'Personnage')),
                    'url'  => $url,
                ];
            }
        } catch (\Throwable $e) {
            $pack['error'] = 'Source indisponible.';
        }

        return $pack;
    }

    private function fetchTvMazePack($client, string $query, int $limit): array
    {
        $pack = [
            'source'    => 'TVMaze (Séries & Cartoons)',
            'categorie' => $query,
            'items'     => [],
            'error'     => null,
        ];

        try {
            $response = $client->get('https://api.tvmaze.com/singlesearch/shows', [
                'query' => [
                    'q'     => $query,
                    'embed' => 'cast',
                ],
            ]);

            if (200 !== $response->getStatusCode()) {
                return $pack;
            }

            $body = json_decode((string) $response->getBody(), true);
            if (!is_array($body)) {
                return $pack;
            }

            $pack['categorie'] = trim((string) ($body['name'] ?? $query));
            $seen              = [];

            foreach ($body['_embedded']['cast'] ?? [] as $entry) {
                if (count($pack['items']) >= $limit) {
                    break;
                }

                $charImage = $entry['character']['image'] ?? null;
                if (!is_array($charImage)) {
                    continue;
                }

                $url = trim((string) ($charImage['medium'] ?? $charImage['original'] ?? ''));
                if ('' === $url || isset($seen[$url])) {
                    continue;
                }

                $seen[$url]      = true;
                $pack['items'][] = [
                    'name' => trim((string) ($entry['character']['name'] ?? 'Personnage')),
                    'url'  => $url,
                ];
            }
        } catch (\Throwable $e) {
            $pack['error'] = 'Source indisponible.';
        }

        return $pack;
    }

    private function fetchJikanPack($client, string $query, int $limit): array
    {
        $pack = [
            'source'    => 'Jikan (MyAnimeList)',
            'categorie' => $query,
            'items'     => [],
            'error'     => null,
        ];

        try {
            $searchResp = $client->get('https://api.jikan.moe/v4/anime', [
                'query' => [
                    'q'     => $query,
                    'limit' => 1,
                ],
            ]);

            if (200 !== $searchResp->getStatusCode()) {
                return $pack;
            }

            $searchBody = json_decode((string) $searchResp->getBody(), true);
            $first      = $searchBody['data'][0] ?? null;
            if (!is_array($first) || empty($first['mal_id'])) {
                return $pack;
            }

            $malId             = (int) $first['mal_id'];
            $pack['categorie'] = trim((string) ($first['title_english'] ?? $first['title'] ?? $query));

            $charsResp = $client->get("https://api.jikan.moe/v4/anime/{$malId}/characters");
            if (200 !== $charsResp->getStatusCode()) {
                return $pack;
            }

            $charsBody = json_decode((string) $charsResp->getBody(), true);
            $chars     = $charsBody['data'] ?? [];

            usort($chars, static function (array $a, array $b): int {
                $roleA = ($a['role'] ?? '') === 'Main' ? 1 : 0;
                $roleB = ($b['role'] ?? '') === 'Main' ? 1 : 0;
                if ($roleA !== $roleB) {
                    return $roleB <=> $roleA;
                }

                return ((int) ($b['favorites'] ?? 0)) <=> ((int) ($a['favorites'] ?? 0));
            });

            foreach ($chars as $entry) {
                if (count($pack['items']) >= $limit) {
                    break;
                }

                $url = trim((string) ($entry['character']['images']['jpg']['image_url'] ?? ''));
                if ('' === $url || str_contains($url, 'questionmark_23')) {
                    continue;
                }

                $pack['items'][] = [
                    'name' => trim((string) ($entry['character']['name'] ?? 'Personnage')),
                    'url'  => $url,
                ];
            }
        } catch (\Throwable $e) {
            $pack['error'] = 'Source indisponible.';
        }

        return $pack;
    }
}