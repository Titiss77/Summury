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

    public function testKeepsApplicationRoutesAndNon404Errors(): void
    {
        $this->assertFalse(BugReportPolicy::shouldIgnoreHttpError('/community/profile/42', 'GET', 404));
        $this->assertFalse(BugReportPolicy::shouldIgnoreHttpError('/wp-config.bak', 'GET', 500));
        $this->assertFalse(BugReportPolicy::shouldIgnoreHttpError('/bug-report/automatic', 'POST', 404));
    }

    public function testNormalizesCaseAndQueryStrings(): void
    {
        $this->assertTrue(BugReportPolicy::shouldIgnoreHttpError('/WP-JSON?x=1', 'get', 404));
        $this->assertTrue(BugReportPolicy::shouldIgnoreHttpError('/assets/app.js.map?v=1', 'GET', 404));
    }
}
