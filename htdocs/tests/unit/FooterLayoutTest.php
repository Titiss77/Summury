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
    public function testLayoutLoadsEveryStylesheetAsAnIndependentlyVersionedAsset(): void
    {
        $cssRoot = dirname(__DIR__, 2) . '/public/assets/css';
        $layoutPath = dirname(__DIR__, 2) . '/app/Views/layout.php';
        $layout = file_get_contents($layoutPath);

        $this->assertIsString($layout);
        preg_match_all("/'assets\\/css\\/([^']+\\.css)'/", $layout, $matches);
        $this->assertNotEmpty($matches[1]);

        foreach ($matches[1] as $stylesheet) {
            $this->assertFileExists($cssRoot . '/' . $stylesheet, 'Missing stylesheet: ' . $stylesheet);
        }

        $this->assertStringContainsString('filemtime($stylesheetPath)', $layout);
        $this->assertStringNotContainsString('global/style.css', $layout);
        $this->assertStringNotContainsString('global/views.css', $layout);

        $orderedFiles = [
            'global/root.css',
            'layout/base.css',
            'responsive/polish.css',
            'layout/site-shell.css',
            'pages/bug-center.css',
        ];
        $previousPosition = -1;

        foreach ($orderedFiles as $stylesheet) {
            $position = strpos($layout, "'assets/css/" . $stylesheet . "'");
            $this->assertNotFalse($position);
            $this->assertGreaterThan($previousPosition, $position);
            $previousPosition = $position;
        }
    }

    public function testLayoutUsesSemanticClassesForGlobalElements(): void
    {
        $layoutPath = dirname(__DIR__, 2) . '/app/Views/layout.php';
        $layout = file_get_contents($layoutPath);

        $this->assertIsString($layout);
        $this->assertStringContainsString('site-footer', $layout);
        $this->assertStringContainsString('site-consent-banner', $layout);
        $this->assertStringNotContainsString('php-css-', $layout);
    }

    public function testAutomaticBugReporterIgnoresExpectedFetchAbortions(): void
    {
        $layoutPath = dirname(__DIR__, 2) . '/app/Views/layout.php';
        $layout = file_get_contents($layoutPath);

        $this->assertIsString($layout);
        $this->assertStringContainsString("function isAbortError(error)", $layout);
        $this->assertStringContainsString("if (isAbortError(reason)) return;", $layout);
        $this->assertStringContainsString("if (!isAbortError(error))", $layout);
        $this->assertStringContainsString("throw error;", $layout);
    }


}
