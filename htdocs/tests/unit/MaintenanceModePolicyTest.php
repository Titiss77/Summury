<?php

declare(strict_types=1);

use App\Libraries\MaintenanceModePolicy;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * @internal
 */
final class MaintenanceModePolicyTest extends CIUnitTestCase
{
    public function testMaintenanceBlocksOrdinaryVisitors(): void
    {
        $this->assertTrue(MaintenanceModePolicy::shouldBlock(true, false, false, '/'));
        $this->assertTrue(MaintenanceModePolicy::shouldBlock(true, false, false, '/messages/12'));
    }

    public function testMaintenanceCanBeDisabled(): void
    {
        $this->assertFalse(MaintenanceModePolicy::shouldBlock(false, false, false, '/'));
    }

    public function testCliAndPrivilegedUsersAreNeverBlocked(): void
    {
        $this->assertFalse(MaintenanceModePolicy::shouldBlock(true, true, false, '/'));
        $this->assertFalse(MaintenanceModePolicy::shouldBlock(true, false, true, '/'));
    }

    public function testAuthenticationAndRecoveryRoutesRemainAvailable(): void
    {
        foreach ([
            '/login',
            '/z',
            '/z/m',
            '/login/magic-link',
            '/login/verify-magic-link',
            '/auth/a/show',
            '/auth/a/handle',
            '/auth/a/verify',
            '/logout',
            '/x',
            '/csrf-token',
            '/forgot-password',
            '/forgot-password/verify',
            '/forgot-password/reset',
        ] as $path) {
            $this->assertFalse(MaintenanceModePolicy::shouldBlock(true, false, false, $path), $path);
        }
    }

    public function testRegistrationAndApplicationPagesRemainBlocked(): void
    {
        foreach (['/register', '/y', '/m', '/messages', '/a/u'] as $path) {
            $this->assertTrue(MaintenanceModePolicy::shouldBlock(true, false, false, $path), $path);
        }
    }

    public function testStaticResourcesRemainAvailable(): void
    {
        foreach (['/assets/app.css', '/uploads/avatar.png', '/favicon.ico', '/favicon.svg', '/robots.txt'] as $path) {
            $this->assertFalse(MaintenanceModePolicy::shouldBlock(true, false, false, $path), $path);
        }
    }

    public function testPathMatchingDoesNotAllowLookalikeRoutes(): void
    {
        $this->assertFalse(MaintenanceModePolicy::isExemptPath('/login/extra'));
        $this->assertFalse(MaintenanceModePolicy::isExemptPath('/forgot-password-evil'));
        $this->assertFalse(MaintenanceModePolicy::isExemptPath('/assets-evil/file.js'));
    }
}
