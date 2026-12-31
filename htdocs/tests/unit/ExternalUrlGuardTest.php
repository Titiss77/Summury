<?php

declare(strict_types=1);

use App\Libraries\ExternalUrlGuard;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * @internal
 */
final class ExternalUrlGuardTest extends CIUnitTestCase
{
    public function testAcceptsPublicHttpUrls(): void
    {
        $this->assertTrue(ExternalUrlGuard::isPublicHttpUrl('https://example.com/watch/episode-1'));
        $this->assertTrue(ExternalUrlGuard::isPublicHttpUrl('http://8.8.8.8/'));
    }

    public function testRejectsLocalAndNonHttpUrls(): void
    {
        foreach ([
            'http://127.0.0.1/admin',
            'http://[::1]/admin',
            'http://localhost/',
            'http://service.local/',
            'ftp://example.com/file',
            'https://user:password@example.com/',
        ] as $url) {
            $this->assertFalse(ExternalUrlGuard::isPublicHttpUrl($url), $url);
        }
    }

    public function testAcceptsLocalHttpUrlsForStorageOnly(): void
    {
        foreach ([
            'https://perso.local/titiss.space/htdocs/',
            'http://localhost:8080/',
            'http://127.0.0.1/',
            'http://192.168.1.20/app/',
            'http://[::1]/',
        ] as $url) {
            $this->assertTrue(ExternalUrlGuard::isLocalHttpUrl($url), $url);
        }

        $this->assertFalse(ExternalUrlGuard::isLocalHttpUrl('https://example.com/'));
        $this->assertFalse(ExternalUrlGuard::isLocalHttpUrl('ftp://localhost/file'));
        $this->assertFalse(ExternalUrlGuard::isLocalHttpUrl('https://user:password@perso.local/'));
    }

    public function testLocalUrlsAreNeverAllowedForPinnedServerRequests(): void
    {
        $url = 'https://perso.local/titiss.space/htdocs/';

        $this->assertFalse(ExternalUrlGuard::isPublicHttpUrl($url));
        $this->assertNull(ExternalUrlGuard::pinnedPublicRequestOptions($url));
    }

    public function testRejectsMalformedAndOversizedUrls(): void
    {
        $this->assertFalse(ExternalUrlGuard::isPublicHttpUrl('not a URL'));
        $this->assertFalse(ExternalUrlGuard::isPublicHttpUrl('https://'.str_repeat('a', 2049).'.com/'));
    }

    public function testRejectsUnusualPortsForServerRequests(): void
    {
        $this->assertFalse(ExternalUrlGuard::isPublicHttpUrl('http://example.com:8080/'));
        $this->assertFalse(ExternalUrlGuard::isPublicHttpUrl('https://example.com:22/'));
    }

    public function testPublicIpAddressesNeedNoDnsOverride(): void
    {
        $this->assertSame([], ExternalUrlGuard::pinnedPublicRequestOptions('https://8.8.8.8/'));
    }

    public function testPrivateIpAddressesCannotBeFetched(): void
    {
        $this->assertNull(ExternalUrlGuard::pinnedPublicRequestOptions('http://127.0.0.1/'));
    }
}
