<?php

declare(strict_types=1);

use App\Libraries\RoleManagementPolicy;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * @internal
 */
final class RoleManagementPolicyTest extends CIUnitTestCase
{
    public function testOnlySuperAdminsCanManagePrivilegedTargets(): void
    {
        $this->assertFalse(RoleManagementPolicy::canManageTarget(false, true));
        $this->assertTrue(RoleManagementPolicy::canManageTarget(false, false));
        $this->assertTrue(RoleManagementPolicy::canManageTarget(true, true));
    }

    public function testOnlySuperAdminsCanAssignPrivilegedGroups(): void
    {
        $this->assertFalse(RoleManagementPolicy::canAssignGroup(false, 'admin'));
        $this->assertFalse(RoleManagementPolicy::canAssignGroup(false, 'superadmin'));
        $this->assertTrue(RoleManagementPolicy::canAssignGroup(false, 'user'));
        $this->assertTrue(RoleManagementPolicy::canAssignGroup(true, 'admin'));
        $this->assertTrue(RoleManagementPolicy::canAssignGroup(true, 'superadmin'));
    }

    public function testNonSuperAdminGroupListContainsOnlyUserRole(): void
    {
        $groups = [
            'superadmin' => ['title' => 'Super Admin'],
            'admin' => ['title' => 'Admin'],
            'user' => ['title' => 'User'],
        ];

        $this->assertSame(['user' => ['title' => 'User']], RoleManagementPolicy::availableGroups(false, $groups));
        $this->assertSame($groups, RoleManagementPolicy::availableGroups(true, $groups));
    }
}
