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
        $cssPath = dirname(__DIR__, 2) . '/public/assets/css/layout/site-shell.css';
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
    public function testStylesheetEntryPointsOnlyReferenceExistingFiles(): void
    {
        $cssRoot = dirname(__DIR__, 2) . '/public/assets/css';

        foreach (['global/style.css', 'global/views.css'] as $entrypoint) {
            $entrypointPath = $cssRoot . '/' . $entrypoint;
            $this->assertFileExists($entrypointPath);

            $content = file_get_contents($entrypointPath);
            $this->assertIsString($content);

            preg_match_all('/@import\\s+url\\(["\\']([^"\\']+)["\\']\\)/', $content, $matches);

            foreach ($matches[1] as $import) {
                $importPath = dirname($entrypointPath) . '/' . $import;
                $this->assertFileExists($importPath, 'Missing CSS import: ' . $import);
            }
        }
    }

    public function testLayoutLoadsTheModularViewStylesheet(): void
    {
        $layoutPath = dirname(__DIR__, 2) . '/app/Views/layout.php';
        $layout = file_get_contents($layoutPath);

        $this->assertIsString($layout);
        $this->assertStringContainsString('assets/css/global/views.css', $layout);
        $this->assertStringNotContainsString('php-views.css', $layout);
    }

}
