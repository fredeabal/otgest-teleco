<?php

namespace Tests\Unit;

use App\Libraries\MonthlyBilling;
use App\Libraries\OrderLifecycle;
use App\Models\ImageModel;
use App\Models\OrderModel;
use CodeIgniter\Database\BaseConnection;
use CodeIgniter\Test\CIUnitTestCase;

final class MonthlyBillingTest extends CIUnitTestCase
{
    private BaseConnection $sqlite;
    private MonthlyBilling $billing;

    protected function setUp(): void
    {
        parent::setUp();

        $this->sqlite = \Config\Database::connect([
            'DBDriver' => 'SQLite3',
            'database' => ':memory:',
            'DBPrefix' => '',
            'DBDebug'  => true,
        ], false);

        $this->sqlite->query('CREATE TABLE ordenes (
            ot_id INTEGER PRIMARY KEY AUTOINCREMENT,
            ot_numero TEXT,
            ot_usr INTEGER,
            ot_fecha TEXT,
            ot_operadora TEXT,
            ot_tipo TEXT,
            ot_cliente TEXT,
            ot_direccion TEXT,
            ot_estado INTEGER,
            ot_imputada INTEGER,
            ot_precio REAL
        )');

        $orderModel = new OrderModel($this->sqlite);
        $imageModel = new ImageModel($this->sqlite);
        $lifecycle  = new OrderLifecycle($orderModel, $imageModel, $this->sqlite);
        $this->billing = new MonthlyBilling($orderModel, $lifecycle, $this->sqlite);
    }

    private function fakeUser(int $id, string $username, bool $canViewAll): object
    {
        return new class ($id, $username, $canViewAll) {
            public int $id;
            public string $username;
            private bool $canViewAll;

            public function __construct(int $id, string $username, bool $canViewAll)
            {
                $this->id         = $id;
                $this->username   = $username;
                $this->canViewAll = $canViewAll;
            }

            public function can(string $permission): bool
            {
                return $permission === 'orders.view_all' && $this->canViewAll;
            }
        };
    }

    public function testBuildReportCalculatesVatAndFiltersByMonthYearAndUserScope(): void
    {
        $this->sqlite->table('ordenes')->insertBatch([
            ['ot_numero' => 'OT1', 'ot_usr' => 10, 'ot_fecha' => '2026-12-05', 'ot_operadora' => 'DIGI', 'ot_tipo' => 'INSTALACION', 'ot_cliente' => 'A', 'ot_direccion' => 'D1', 'ot_estado' => 1, 'ot_imputada' => 1, 'ot_precio' => 100.00],
            ['ot_numero' => 'OT2', 'ot_usr' => 10, 'ot_fecha' => '2026-12-10', 'ot_operadora' => 'O2', 'ot_tipo' => 'INSTALACION', 'ot_cliente' => 'B', 'ot_direccion' => 'D2', 'ot_estado' => 1, 'ot_imputada' => 1, 'ot_precio' => 50.00],
            ['ot_numero' => 'OT3', 'ot_usr' => 20, 'ot_fecha' => '2026-12-15', 'ot_operadora' => 'LOWI', 'ot_tipo' => 'INSTALACION', 'ot_cliente' => 'C', 'ot_direccion' => 'D3', 'ot_estado' => 1, 'ot_imputada' => 1, 'ot_precio' => 200.00],
            ['ot_numero' => 'OT4', 'ot_usr' => 10, 'ot_fecha' => '2026-11-20', 'ot_operadora' => 'DIGI', 'ot_tipo' => 'INSTALACION', 'ot_cliente' => 'D', 'ot_direccion' => 'D4', 'ot_estado' => 1, 'ot_imputada' => 1, 'ot_precio' => 999.00],
        ]);

        $tech1 = $this->fakeUser(10, 'pepe', false);
        $admin = $this->fakeUser(1, 'jefe', true);

        // Técnico solo ve sus OTs de diciembre aunque pase selectedUserId de otro
        $techReport = $this->billing->buildReport('12', '2026', $tech1, 20);
        $this->assertCount(2, $techReport['orders']);
        $this->assertEqualsWithDelta(150.0, $techReport['subtotal'], 0.001);
        $this->assertEqualsWithDelta(31.5, $techReport['iva'], 0.001);
        $this->assertEqualsWithDelta(181.5, $techReport['total'], 0.001);
        $this->assertSame('Diciembre', $techReport['nombreMes']);
        $this->assertSame('Reporte_Instalaciones_Diciembre_2026.pdf', $techReport['filename']);

        // Admin sin filtro de técnico ve los 3 registros de diciembre
        $adminAll = $this->billing->buildReport('12', '2026', $admin);
        $this->assertCount(3, $adminAll['orders']);
        $this->assertEqualsWithDelta(350.0, $adminAll['subtotal'], 0.001);

        // Admin filtrando por técnico 20 ve solo OT3
        $adminTech20 = $this->billing->buildReport('12', '2026', $admin, 20, fn (int $id) => 'tecnico_' . $id);
        $this->assertCount(1, $adminTech20['orders']);
        $this->assertSame('tecnico_20', $adminTech20['tecnicoNombre']);
        $this->assertEqualsWithDelta(200.0, $adminTech20['subtotal'], 0.001);
    }

    public function testRenderPdfReturnsValidPdfBytesWithoutExiting(): void
    {
        $report = [
            'filename' => 'Reporte_Instalaciones_Diciembre_2026.pdf',
            'mes'      => '12',
            'year'     => '2026',
        ];

        $pdf = $this->billing->renderPdf($report, '<html><body><h1>Facturación Test</h1></body></html>');

        $this->assertSame('Reporte_Instalaciones_Diciembre_2026.pdf', $pdf['filename']);
        $this->assertStringStartsWith('%PDF-', $pdf['bytes']);
    }
}
