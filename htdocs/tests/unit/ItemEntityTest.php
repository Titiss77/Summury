<?php

declare(strict_types=1);

use App\Entities\Item;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * @internal
 */
final class ItemEntityTest extends CIUnitTestCase
{
    public function testEpisodeTemplatesRemainUsableForHttpLinks(): void
    {
        $item = new Item([
            'lien' => 'https://example.com/season-{s}/episode-{ep2}',
            'saison' => 2,
            'episode' => 3,
        ]);

        $this->assertSame('https://example.com/season-2/episode-03', $item->getFinalLink());
    }

    public function testNonWebSchemesAreNotRenderedAsCardLinks(): void
    {
        foreach (['javascript:alert(1)', 'data:text/html,test', 'file:///etc/passwd', '//example.com/'] as $url) {
            $item = new Item(['lien' => $url]);
            $this->assertSame('#', $item->getFinalLink(), $url);
        }
    }

    public function testCredentialsInCardLinksAreRejected(): void
    {
        $item = new Item(['lien' => 'https://user:password@example.com/watch']);

        $this->assertSame('#', $item->getFinalLink());
    }
}
