<?php

declare(strict_types=1);

namespace App\Libraries;

final class AvatarCatalog
{
    private const CACHE_KEY = 'avatar_catalog_all';
    private const CACHE_TTL = 43200; // 12 heures

    /**
     * Cache en mémoire pour la durée de la requête HTTP courante.
     *
     * @var array<int, array{id: int, label: string, url: string, raw_url: string, local: bool, categorie: string}>|null
     */
    private static ?array $cache = null;

    /**
     * Récupère tous les avatars depuis le cache ou la table `avatar`, indexés par ID.
     *
     * @return array<int, array{id: int, label: string, url: string, raw_url: string, local: bool, categorie: string}>
     */
    public static function getAll(): array
    {
        if (null !== self::$cache) {
            return self::$cache;
        }

        $cached = cache(self::CACHE_KEY);
        if (is_array($cached)) {
            self::$cache = $cached;

            return self::$cache;
        }

        $map = [];

        try {
            $rows = db_connect()->table('avatar')
                ->select('id, url, local, categorie')
                ->orderBy('categorie', 'ASC')
                ->orderBy('id', 'ASC')
                ->get()
                ->getResultArray();

            foreach ($rows as $row) {
                $id = (int) ($row['id'] ?? 0);
                $rawUrl = trim((string) ($row['url'] ?? ''));
                $isLocal = (int) ($row['local'] ?? 1) === 1;
                $categorie = trim((string) ($row['categorie'] ?? ''));

                if ($id <= 0 || '' === $rawUrl) {
                    continue;
                }

                $map[$id] = [
                    'id'        => $id,
                    'label'     => self::extractLabel($rawUrl, $id),
                    'url'       => self::resolveUrl($rawUrl, $isLocal),
                    'raw_url'   => $rawUrl,
                    'local'     => $isLocal,
                    'categorie' => '' !== $categorie ? $categorie : 'Autres',
                ];
            }

            cache()->save(self::CACHE_KEY, $map, self::CACHE_TTL);
        } catch (\Throwable $e) {
            log_message('error', '[AvatarCatalog] Erreur lecture table avatar : ' . $e->getMessage());
        }

        self::$cache = $map;

        return self::$cache;
    }

    /**
     * Invalide le cache mémoire et le cache persistant (après import ou suppression).
     */
    public static function clearCache(): void
    {
        self::$cache = null;
        cache()->delete(self::CACHE_KEY);
    }

    /**
     * Retourne le catalogue groupé par catégorie pour la modale.
     *
     * @return array<string, list<array{id: int, label: string, url: string, raw_url: string, local: bool, categorie: string}>>
     */
    public static function getGroupedCatalog(): array
    {
        $grouped = [];

        foreach (self::getAll() as $avatar) {
            $cat = $avatar['categorie'];
            $grouped[$cat][] = $avatar;
        }

        return $grouped;
    }

    public static function isValid(int|string|null $avatarId): bool
    {
        $id = self::normalizeId($avatarId);
        if (null === $id) {
            return false;
        }

        return isset(self::getAll()[$id]);
    }

    public static function getUrlById(int|string|null $avatarId): ?string
    {
        $id = self::normalizeId($avatarId);
        if (null === $id) {
            return null;
        }

        return self::getAll()[$id]['url'] ?? null;
    }

    public static function getTotalCount(): int
    {
        return count(self::getAll());
    }

    /**
     * Génère le HTML de l'avatar (image si choisi, sinon initiale stylisée).
     */
    public static function render(object $user, string $class = 'user-avatar', int $size = 32): string
    {
        $avatarId = $user->avatar ?? null;
        $username = (string) ($user->username ?? 'U');
        $initial  = mb_strtoupper(mb_substr($username, 0, 1));
        $url      = self::getUrlById($avatarId);

        if (null !== $url) {
            return sprintf(
                '<img src="%s" alt="Avatar de %s" class="%s user-avatar-img" width="%d" height="%d" loading="lazy" decoding="async">',
                esc($url, 'attr'),
                esc($username, 'attr'),
                esc($class, 'attr'),
                $size,
                $size
            );
        }

        return sprintf(
            '<span class="%s user-avatar-initial" style="width:%dpx;height:%dpx;" aria-hidden="true">%s</span>',
            esc($class, 'attr'),
            $size,
            $size,
            esc($initial)
        );
    }

    private static function normalizeId(int|string|null $avatarId): ?int
    {
        if (null === $avatarId || '' === $avatarId) {
            return null;
        }

        if (is_int($avatarId)) {
            return $avatarId > 0 ? $avatarId : null;
        }

        $trimmed = trim($avatarId);
        if (!ctype_digit($trimmed)) {
            return null;
        }

        $intVal = (int) $trimmed;

        return $intVal > 0 ? $intVal : null;
    }

    private static function resolveUrl(string $rawUrl, bool $isLocal): string
    {
        if (!$isLocal) {
            return $rawUrl;
        }

        $clean = ltrim($rawUrl, '/');
        if (!str_starts_with($clean, 'avatar/')) {
            $clean = 'avatar/' . $clean;
        }

        return base_url($clean);
    }

    private static function extractLabel(string $rawUrl, int $id): string
    {
        $path = parse_url($rawUrl, PHP_URL_PATH) ?: $rawUrl;
        $filename = pathinfo($path, PATHINFO_FILENAME);
        if ('' === $filename) {
            return 'Avatar #' . $id;
        }

        return ucfirst(str_replace(['-', '_'], ' ', $filename));
    }
}