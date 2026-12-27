<?php

declare(strict_types=1);

use CodeIgniter\I18n\Time;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * @internal
 */
final class Php85CompatibilityTest extends CIUnitTestCase
{
    public function testTimeCanBeSerializedWithoutDeprecatedDateTimeWakeup(): void
    {
        $original = new Time('2026-12-27 18:00:00', 'Europe/Paris', 'fr');

        $restored = unserialize(serialize($original), ['allowed_classes' => true]);

        $this->assertInstanceOf(Time::class, $restored);
        $this->assertSame($original->getTimestamp(), $restored->getTimestamp());
        $this->assertSame($original->getTimezone()->getName(), $restored->getTimezone()->getName());
    }
    public function testJsonFormatterUsesConfiguredEncodingDepth(): void
    {
        $config = config('Format');

        $this->assertSame(512, $config->jsonEncodeDepth);

        $json = (new \\CodeIgniter\\Format\\JSONFormatter())->format([
            'success' => true,
            'source'  => 'PHP 8.5',
        ]);

        $this->assertIsString($json);
        $this->assertJson($json);
        $this->assertSame(
            ['success' => true, 'source' => 'PHP 8.5'],
            json_decode($json, true, 512, JSON_THROW_ON_ERROR)
        );
    }

}
