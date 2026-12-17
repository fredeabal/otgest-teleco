<?php

namespace Tests\Unit;

use App\Libraries\OrderAnalytics;
use App\Libraries\OrderLifecycle;
use App\Models\ImageModel;
use App\Models\OrderModel;
use CodeIgniter\Database\BaseConnection;
use CodeIgniter\Test\CIUnitTestCase;

final class OrderAnalyticsTest extends CIUnitTestCase
{
    private BaseConnection $sqlite;
    private OrderAnalytics $analytics;

    protected function setUp(): void
    {
        parent::setUp();

        $this->sqlite = \Config\Database::connect([
            'DBDriver' => 'SQLite3',
            'database' => ':memory:',
            'DBPrefix' => '',
            'DBDebug'  => true,
        ], false);

        $this->sqlite->query('CREATE TABLE users (id INTEGER PRIMARY KEY, username TEXT)');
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
        $this->sqlite->query('CREATE TABLE todos (todo_id INTEGER PRIMARY KEY AUTOINCREMENT, todo_usr INTEGER, todo_title TEXT)');

        $orderModel = new OrderModel($this->sqlite);
        $imageModel = new ImageModel($this->sqlite);
        $lifecycle  = new OrderLifecycle($orderModel, $imageModel, $this->sqlite);
        $this->analytics = new OrderAnalytics($this->sqlite, $lifecycle);
    }

    private function fakeUser(int $id, bool $canViewAll): object
    {
        return new class ($id, $canViewAll) {
            public int $id;
            private bool $canViewAll;

            public function __construct(int $id, bool $canViewAll)
            {
                $this->id         = $id;
                $this->canViewAll = $canViewAll;
            }

            public function can(string $permission): bool
            {
                return $permission === 'orders.view_all' && $this->canViewAll;
            }
        };
    }

    public function testDashboardMetricsCsvSanitizationAndHeaderAlerts(): void
    {
        $this->sqlite->table('users')->insertBatch([
            ['id' => 10, 'username' => 'tecnico1'],
            ['id' => 20, 'username' => 'tecnico2'],
        ]);

        $this->sqlite->table('ordenes')->insertBatch([
            ['ot_numero' => 'OT100', 'ot_usr' => 10, 'ot_fecha' => '2026-12-10', 'ot_operadora' => 'DIGI', 'ot_tipo' => 'INSTALACION', 'ot_cliente' => '=HYPERLINK("evil")', 'ot_direccion' => 'Calle 1', 'ot_estado' => 1, 'ot_imputada' => 0, 'ot_precio' => 40],
            ['ot_numero' => 'OT101', 'ot_usr' => 10, 'ot_fecha' => '2026-12-11', 'ot_operadora' => 'O2', 'ot_tipo' => 'AVERIA', 'ot_cliente' => 'Normal', 'ot_direccion' => 'Calle 2', 'ot_estado' => 4, 'ot_imputada' => 1, 'ot_precio' => 0],
            ['ot_numero' => 'OT200', 'ot_usr' => 20, 'ot_fecha' => '2026-12-12', 'ot_operadora' => 'LOWI', 'ot_tipo' => 'INSTALACION', 'ot_cliente' => 'Otro', 'ot_direccion' => 'Calle 3', 'ot_estado' => 1, 'ot_imputada' => 0, 'ot_precio' => 50],
        ]);
        $this->sqlite->table('todos')->insert(['todo_usr' => 10, 'todo_title' => 'Llamar cliente']);

        $tech1 = $this->fakeUser(10, false);
        $admin = $this->fakeUser(1, true);

        // Métricas filtradas por rango personalizado
        $dash = $this->analytics->getDashboardData($tech1, 'custom', '01/12/2026', '31/12/2026');
        $this->assertSame(1, $dash['metrics']['INSTALACION']);
        $this->assertSame(1, $dash['metrics']['AVERIA']);
        $this->assertSame(2, $dash['metrics']['TOTAL']);

        // CSV en memoria con BOM UTF-8, sanitización OWASP y etiquetas unificadas
        $csv = $this->analytics->buildOrdersCsv($tech1, 'custom', '01/12/2026', '31/12/2026');
        $this->assertStringStartsWith("\xEF\xBB\xBF", $csv['content']);
        $this->assertStringContainsString("'=HYPERLINK(", $csv['content']);
        $this->assertStringContainsString('Finalizada', $csv['content']);
        $this->assertStringContainsString('Anulada', $csv['content']);
        $this->assertStringNotContainsString('OT200', $csv['content']);

        // Contadores de alertas en cabecera
        $alertsTech = $this->analytics->getHeaderAlertCounts($tech1);
        $this->assertSame(1, $alertsTech['pending_imputations']);
        $this->assertSame(1, $alertsTech['pending_todos']);

        $alertsAdmin = $this->analytics->getHeaderAlertCounts($admin);
        $this->assertSame(2, $alertsAdmin['pending_imputations']);
    }
}
