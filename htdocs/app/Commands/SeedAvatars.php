<?php

declare(strict_types=1);

namespace App\Commands;

use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;
use Config\Services;

class SeedAvatars extends BaseCommand
{
    protected $group       = 'Avatars';
    protected $name        = 'avatars:seed';
    protected $description = 'Importe automatiquement des avatars de personnages depuis AniList (animés) et TVMaze (séries / cartoons).';
    protected $usage       = 'avatars:seed [--anime "Nom"] [--serie "Nom"] [--limit 8]';
    protected $options     = [
        '--anime' => 'Importer uniquement un animé précis via AniList.',
        '--serie' => 'Importer uniquement une série ou un cartoon précis via TVMaze (vrais personnages).',
        '--limit' => 'Nombre max de personnages par œuvre (défaut : 8).',
    ];

    /**
     * Liste par défaut si aucune option --anime ou --serie n'est passée.
     */
    private const DEFAULT_ANIMES = [
        'Frieren',
        'One Piece',
        'Jujutsu Kaisen',
        'Bleach',
        'Mushoku Tensei',
        'Black Clover',
        'Attack on Titan',
        'Demon Slayer',
    ];

    private const DEFAULT_SERIES = [
        'South Park',
        'The Vampire Diaries',
        'The Originals',
        'Breaking Bad',
        'Stranger Things',
        'The Witcher',
        'Peaky Blinders',
    ];

    public function run(array $params): void
    {
        $singleAnime = CLI::getOption('anime');
        $singleSerie = CLI::getOption('serie');
        $limit       = max(1, min(20, (int) (CLI::getOption('limit') ?? 8)));

        $animes = [];
        $series = [];

        if (is_string($singleAnime) && '' !== trim($singleAnime)) {
            $animes = [trim($singleAnime)];
        } elseif (is_string($singleSerie) && '' !== trim($singleSerie)) {
            $series = [trim($singleSerie)];
        } else {
            $animes = self::DEFAULT_ANIMES;
            $series = self::DEFAULT_SERIES;
        }

        $client = Services::curlrequest([
            'timeout'         => 10,
            'connect_timeout' => 5,
            'http_errors'     => false,
            'user_agent'      => 'TitissSpace/1.0 AvatarSeeder',
        ]);

        $db           = db_connect();
        $existingUrls = array_flip(
            array_column(
                $db->table('avatar')->select('url')->get()->getResultArray(),
                'url'
            )
        );

        $totalInserted = 0;

        foreach ($animes as $animeName) {
            CLI::write("AniList -> {$animeName}...", 'yellow');
            $count = $this->importFromAniList($client, $db, $animeName, $limit, $existingUrls);
            $totalInserted += $count;
            CLI::write("  + {$count} personnage(s) ajouté(s)", $count > 0 ? 'green' : 'light_gray');
            usleep(400000);
        }

        foreach ($series as $serieName) {
            CLI::write("TVMaze -> {$serieName}...", 'cyan');
            $count = $this->importFromTvMaze($client, $db, $serieName, $limit, $existingUrls);
            $totalInserted += $count;
            CLI::write("  + {$count} personnage(s) ajouté(s)", $count > 0 ? 'green' : 'light_gray');
            usleep(300000);
        }

        CLI::newLine();
        CLI::write("Terminé ! {$totalInserted} nouvel(aux) avatar(s) inséré(s) dans la table `avatar`.", 'green');
    }

    private function importFromAniList($client, $db, string $query, int $limit, array &$existingUrls): int
    {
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
                CLI::error("  Erreur AniList HTTP {$response->getStatusCode()}");
                return 0;
            }

            $body  = json_decode((string) $response->getBody(), true);
            $media = $body['data']['Media'] ?? null;
            if (!is_array($media)) {
                return 0;
            }

            $categorie = trim((string) ($media['title']['english'] ?? $media['title']['romaji'] ?? $query));
            $nodes     = $media['characters']['nodes'] ?? [];
            $inserted  = 0;

            foreach ($nodes as $node) {
                $url = trim((string) ($node['image']['large'] ?? ''));
                if ('' === $url || str_contains($url, 'default.jpg') || isset($existingUrls[$url])) {
                    continue;
                }

                $db->table('avatar')->insert([
                    'url'       => $url,
                    'local'     => 0,
                    'categorie' => mb_substr($categorie, 0, 100),
                ]);

                $existingUrls[$url] = true;
                ++$inserted;
            }

            return $inserted;
        } catch (\Throwable $e) {
            CLI::error('  Exception AniList : ' . $e->getMessage());
            return 0;
        }
    }

    /**
     * Utilise TVMaze pour récupérer UNIQUEMENT les portraits des personnages (character.image)
     * et jamais les photos des acteurs/doubleurs (person.image).
     */
    private function importFromTvMaze($client, $db, string $query, int $limit, array &$existingUrls): int
    {
        try {
            $response = $client->get('https://api.tvmaze.com/singlesearch/shows', [
                'query' => [
                    'q'     => $query,
                    'embed' => 'cast',
                ],
            ]);

            if (200 !== $response->getStatusCode()) {
                CLI::error("  Série introuvable sur TVMaze (HTTP {$response->getStatusCode()})");
                return 0;
            }

            $body = json_decode((string) $response->getBody(), true);
            if (!is_array($body)) {
                return 0;
            }

            $categorie = trim((string) ($body['name'] ?? $query));
            $cast      = $body['_embedded']['cast'] ?? [];
            $inserted  = 0;

            foreach ($cast as $entry) {
                if ($inserted >= $limit) {
                    break;
                }

                // On prend uniquement l'image du PERSONNAGE, jamais celle de l'acteur
                $charImage = $entry['character']['image'] ?? null;
                if (!is_array($charImage)) {
                    continue;
                }

                $url = trim((string) ($charImage['medium'] ?? $charImage['original'] ?? ''));
                if ('' === $url || isset($existingUrls[$url])) {
                    continue;
                }

                $db->table('avatar')->insert([
                    'url'       => $url,
                    'local'     => 0,
                    'categorie' => mb_substr($categorie, 0, 100),
                ]);

                $existingUrls[$url] = true;
                ++$inserted;
            }

            return $inserted;
        } catch (\Throwable $e) {
            CLI::error('  Exception TVMaze : ' . $e->getMessage());
            return 0;
        }
    }
}