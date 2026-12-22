<?php

declare(strict_types=1);

use App\Libraries\CsvFormulaSanitizer;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * @internal
 */
final class CsvFormulaSanitizerTest extends CIUnitTestCase
{
    public function testNeutralizesSpreadsheetFormulaPrefixes(): void
    {
        foreach (['=1+1', '+1+1', '-1+1', '@SUM(A1:A2)', " \t=1+1"] as $value) {
            $this->assertSame("'" . $value, CsvFormulaSanitizer::sanitizeCell($value));
        }
    }

    public function testKeepsOrdinaryTextAndNumbersUnchanged(): void
    {
        $this->assertSame('Titre normal', CsvFormulaSanitizer::sanitizeCell('Titre normal'));
        $this->assertSame('123', CsvFormulaSanitizer::sanitizeCell(123));
        $this->assertSame('', CsvFormulaSanitizer::sanitizeCell(null));
    }

    public function testRejectsNonScalarValues(): void
    {
        $this->assertSame('', CsvFormulaSanitizer::sanitizeCell(['=1+1']));
        $this->assertSame('', CsvFormulaSanitizer::sanitizeCell((object) ['value' => '=1+1']));
    }
}
