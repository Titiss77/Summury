<?php

declare(strict_types=1);

use CodeIgniter\Test\CIUnitTestCase;

/**
 * @internal
 */
final class FooterLayoutTest extends CIUnitTestCase
{
    public function testFooterUsesRemainingViewportSpaceOnShortPages(): void
    {
        $cssPath = dirname(__DIR__, 2) . '/public/assets/css/global/php-views.css';
        $css = file_get_contents($cssPath);

        $this->assertIsString($css);
        $this->assertStringContainsString('min-height: 100vh;', $css);
        $this->assertStringContainsString('min-height: 100dvh;', $css);
        $this->assertStringContainsString('display: flex;', $css);
        $this->assertStringContainsString('flex-direction: column;', $css);
        $this->assertStringContainsString('body > main.container', $css);
        $this->assertStringContainsString('flex: 1 0 auto;', $css);
        $this->assertStringContainsString('width: 100%;', $css);
        $this->assertStringContainsString('body > .main-footer', $css);
        $this->assertStringContainsString('margin-top: auto !important;', $css);
    }
}
