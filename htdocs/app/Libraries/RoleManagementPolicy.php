<?php

declare(strict_types=1);

namespace App\Libraries;

final class RoleManagementPolicy
{
    public static function canManageTarget(bool $actorIsSuperAdmin, bool $targetIsPrivileged): bool
    {
        return $actorIsSuperAdmin || !$targetIsPrivileged;
    }

    public static function canAssignGroup(bool $actorIsSuperAdmin, string $requestedGroup): bool
    {
        return $actorIsSuperAdmin || 'user' === $requestedGroup;
    }

    /**
     * @param array<string, array<string, string>> $groups
     *
     * @return array<string, array<string, string>>
     */
    public static function availableGroups(bool $actorIsSuperAdmin, array $groups): array
    {
        if ($actorIsSuperAdmin) {
            return $groups;
        }

        return isset($groups['user']) ? ['user' => $groups['user']] : [];
    }
}
