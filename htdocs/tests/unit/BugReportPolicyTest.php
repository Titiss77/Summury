<?php

declare(strict_types=1);

use App\Libraries\BugReportPolicy;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * @internal
 */
final class BugReportPolicyTest extends CIUnitTestCase
{
    public function testIgnoresKnownWordPressAndConfigurationProbes(): void
    {
        foreach ([
            '/wp-json',
            '/wp-config.bak',
            '/wp-config.txt',
            '/wp-content/debug.log',
            '/config.js',
            '/env.json',
            '/runtime-config.js',
            '/firebase-config.json',
            '/env-config.js',
            '/openapi.json',
            '/sitemap.xml',
            '/llms.txt',
        ] as $path) {
            $this->assertTrue(BugReportPolicy::shouldIgnoreHttpError($path, 'GET', 404), $path);
        }
    }

    public function testIgnoresSourceMapsAndGetRequestsToAutomaticCollector(): void
    {
        $this->assertTrue(BugReportPolicy::shouldIgnoreHttpError('/assets/js/profile.js.map', 'GET', 404));
        $this->assertTrue(BugReportPolicy::shouldIgnoreHttpError('/bug-report/automatic', 'GET', 404));
    }

    public function testIgnoresVirusTotalScanner404RegardlessOfRequestedPath(): void
    {
        $userAgent = 'Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 Chrome/112.0.0.0 Safari/537.36 AppEngine-Google; (+http://code.google.com/appengine; appid: s~virustotalcloud)';

        $this->assertTrue(BugReportPolicy::shouldIgnoreHttpError('/', 'HEAD', 404, $userAgent));
        $this->assertTrue(BugReportPolicy::shouldIgnoreHttpError('/undefined', 'GET', 404, $userAgent));
    }

    public function testDoesNotIgnoreSame404ForOrdinaryVisitors(): void
    {
        $userAgent = 'Mozilla/5.0 Chrome/120.0.0.0 Safari/537.36';

        $this->assertFalse(BugReportPolicy::shouldIgnoreHttpError('/', 'HEAD', 404, $userAgent));
        $this->assertFalse(BugReportPolicy::shouldIgnoreHttpError('/undefined', 'GET', 404, $userAgent));
    }

    public function testExceptionConfigurationDoesNotSuppressReal404Reports(): void
    {
        $config = new \\Config\\Exceptions();

        $this->assertSame([], $config->ignoreCodes);
    }

    public function testKeepsReportedMissingApplicationRoutesVisible(): void
    {
        foreach ([
            '/undefined',
            '/o',
            '/favorites/toggle',
            '/p/theme',
            '/p/avatar',
            '/favicon.ico',
        ] as $path) {
            $this->assertFalse(BugReportPolicy::shouldIgnoreHttpError($path, 'GET', 404), $path);
        }
    }

    public function testKeepsApplicationRoutesAndNon404Errors(): void
    {
        $this->assertFalse(BugReportPolicy::shouldIgnoreHttpError('/community/profile/42', 'GET', 404));
        $this->assertFalse(BugReportPolicy::shouldIgnoreHttpError('/wp-config.bak', 'GET', 500));
        $this->assertFalse(BugReportPolicy::shouldIgnoreHttpError('/bug-report/automatic', 'POST', 404));
        $this->assertFalse(BugReportPolicy::shouldIgnoreHttpError('/undefined', 'GET', 500, 'virustotalcloud'));
    }

    public function testNormalizesCaseAndQueryStrings(): void
    {
        $this->assertTrue(BugReportPolicy::shouldIgnoreHttpError('/WP-JSON?x=1', 'get', 404));
        $this->assertTrue(BugReportPolicy::shouldIgnoreHttpError('/assets/app.js.map?v=1', 'GET', 404));
    }
}
