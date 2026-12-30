<?php

declare(strict_types=1);

use App\Libraries\BugReportSanitizer;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * @internal
 */
final class BugReportSanitizerTest extends CIUnitTestCase
{
    public function testRemovesSensitiveKeysAtEveryNestingLevel(): void
    {
        $safe = BugReportSanitizer::sanitizeDetails([
            'message' => 'Erreur technique',
            'api_key' => 'must-not-survive',
            'nested' => [
                'authorization' => 'Bearer secret',
                'line' => 42,
                'context' => 'safe',
            ],
        ]);

        $this->assertSame('Erreur technique', $safe['message']);
        $this->assertArrayNotHasKey('api_key', $safe);
        $this->assertArrayNotHasKey('authorization', $safe['nested']);
        $this->assertSame(42, $safe['nested']['line']);
        $this->assertSame('safe', $safe['nested']['context']);
    }

    public function testRemovesQueryAndFragmentFromCapturedUrls(): void
    {
        $safe = BugReportSanitizer::sanitizeDetails([
            'source' => 'https://example.test/assets/app.js?token=private#section',
            'browser_url' => '/profile?email=private@example.test',
            'reported_page' => '/favorites?token=private#top',
        ]);

        $this->assertSame('/assets/app.js', $safe['source']);
        $this->assertSame('/profile', $safe['browser_url']);
        $this->assertSame('/favorites', $safe['reported_page']);
    }

    public function testBoundsLongStringValues(): void
    {
        $safe = BugReportSanitizer::sanitizeDetails(['stack' => str_repeat('x', 7000)]);

        $this->assertSame(6000, mb_strlen($safe['stack']));
    }

    public function testDoesNotConvertSafeScalarTypesToStrings(): void
    {
        $safe = BugReportSanitizer::sanitizeDetails([
            'line' => 12,
            'column' => 0,
            'retryable' => false,
            'optional' => null,
        ]);

        $this->assertSame(12, $safe['line']);
        $this->assertSame(0, $safe['column']);
        $this->assertFalse($safe['retryable']);
        $this->assertNull($safe['optional']);
    }
}
