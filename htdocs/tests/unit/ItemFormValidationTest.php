<?php

declare(strict_types=1);

use CodeIgniter\Test\CIUnitTestCase;

/**
 * @internal
 */
final class ItemFormValidationTest extends CIUnitTestCase
{
    public function testAcceptsTheDateTimeLocalFormatUsedByTheItemForm(): void
    {
        $validation = service('validation');

        $this->assertTrue($validation->check('2026-10-02T16:30', 'valid_date[Y-m-d\\TH:i]'));
        $this->assertFalse($validation->check('not-a-date', 'valid_date[Y-m-d\\TH:i]'));
    }

    public function testEpisodeAndSeasonValuesMustBeNaturalNumbers(): void
    {
        $validation = service('validation');

        $this->assertTrue($validation->check('0', 'is_natural'));
        $this->assertTrue($validation->check('12', 'is_natural'));
        $this->assertFalse($validation->check('-1', 'is_natural'));
        $this->assertFalse($validation->check('1.5', 'is_natural'));
    }

    public function testEpisodeAndSeasonValuesRespectApplicationBounds(): void
    {
        $validation = service('validation');
        $rule = 'permit_empty|is_natural|less_than_equal_to[1000000]';

        $this->assertTrue($validation->check('0', $rule));
        $this->assertTrue($validation->check('1000000', $rule));
        $this->assertFalse($validation->check('1000001', $rule));
        $this->assertFalse($validation->check('-1', $rule));
    }

    public function testDescriptionHasAServerSideLengthLimit(): void
    {
        $validation = service('validation');

        $this->assertTrue($validation->check(str_repeat('a', 10000), 'permit_empty|max_length[10000]'));
        $this->assertFalse($validation->check(str_repeat('a', 10001), 'permit_empty|max_length[10000]'));
    }
}
