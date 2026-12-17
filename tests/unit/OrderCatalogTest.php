<?php

namespace Tests\Unit;

use App\Libraries\OrderCatalog;
use CodeIgniter\Test\CIUnitTestCase;

final class OrderCatalogTest extends CIUnitTestCase
{
    public function testOperatorLogoFileNormalizesKnownOperatorsAndRejectsUnknown(): void
    {
        $this->assertSame('movistar.png', OrderCatalog::operatorLogoFile('MOVISTAR'));
        $this->assertSame('r-cable.png', OrderCatalog::operatorLogoFile('  r-cable '));
        $this->assertNull(OrderCatalog::operatorLogoFile('DESCONOCIDA'));
        $this->assertNull(OrderCatalog::operatorLogoFile(''));
        $this->assertNull(OrderCatalog::operatorLogoFile(null));
    }

    public function testStatusInfoAndLabelsAreConsistent(): void
    {
        $this->assertSame('Finalizada', OrderCatalog::statusLabel(1));
        $this->assertSame('Escalada', OrderCatalog::statusLabel('2'));
        $this->assertSame('Incidencia', OrderCatalog::statusLabel(3));
        $this->assertSame('Anulada', OrderCatalog::statusLabel(4));
        $this->assertSame('Pendiente', OrderCatalog::statusLabel(0));
        $this->assertStringContainsString('bg-success-subtle', OrderCatalog::statusInfo(1)['badge']);
    }

    public function testMonthNamePadsSingleDigitAndFallsBackCleanly(): void
    {
        $this->assertSame('Enero', OrderCatalog::monthName('1'));
        $this->assertSame('Enero', OrderCatalog::monthName('01'));
        $this->assertSame('Diciembre', OrderCatalog::monthName('12'));
        $this->assertSame('99', OrderCatalog::monthName('99'));
    }

    public function testParseAndFormatDisplayDates(): void
    {
        $this->assertSame('2026-12-17', OrderCatalog::parseDisplayDate('17/12/2026'));
        $this->assertSame('2026-12-17', OrderCatalog::parseDisplayDate('2026-12-17'));
        $this->assertNull(OrderCatalog::parseDisplayDate('31/02/2026'));
        $this->assertNull(OrderCatalog::parseDisplayDate(''));
        $this->assertNull(OrderCatalog::parseDisplayDate(null));

        $this->assertSame('17/12/2026', OrderCatalog::formatDisplayDate('2026-12-17'));
        $this->assertSame('', OrderCatalog::formatDisplayDate(''));
    }
}
