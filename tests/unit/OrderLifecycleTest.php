<?php

namespace Tests\Unit;

use App\Libraries\OrderLifecycle;
use App\Models\ImageModel;
use App\Models\OrderModel;
use CodeIgniter\Database\BaseConnection;
use CodeIgniter\Test\CIUnitTestCase;

final class OrderLifecycleTest extends CIUnitTestCase
{
    private BaseConnection $sqlite;
    private OrderLifecycle $lifecycle;
    private string $tmpDir;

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
            ot_tipo TEXT,
            ot_cliente TEXT,
            ot_direccion TEXT,
            ot_estado INTEGER,
            ot_imputada INTEGER,
            ot_precio REAL
        )');

        $this->sqlite->query('CREATE TABLE imagenes (
            img_id INTEGER PRIMARY KEY AUTOINCREMENT,
            img_nombre TEXT,
            img_ot_id INTEGER
        )');

        $this->tmpDir = sys_get_temp_dir() . '/otgest_unit_' . uniqid();
        mkdir($this->tmpDir, 0777, true);

        $this->lifecycle = new OrderLifecycle(
            new OrderModel($this->sqlite),
            new ImageModel($this->sqlite),
            $this->sqlite,
            $this->tmpDir
        );
    }

    protected function tearDown(): void
    {
        if (is_dir($this->tmpDir)) {
            foreach (glob($this->tmpDir . '/*') ?: [] as $file) {
                @unlink($file);
            }
            @rmdir($this->tmpDir);
        }

        parent::tearDown();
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

    private function insertOrder(int $userId, string $numero): int
    {
        $this->sqlite->table('ordenes')->insert([
            'ot_numero'    => $numero,
            'ot_usr'       => $userId,
            'ot_fecha'     => '2026-12-10',
            'ot_tipo'      => 'INSTALACION',
            'ot_cliente'   => 'Cliente Test',
            'ot_direccion' => 'Calle Falsa 123',
            'ot_estado'    => 1,
            'ot_imputada'  => 1,
            'ot_precio'    => 50.0,
        ]);

        return (int) $this->sqlite->insertID();
    }

    private function createEvidenceFile(int $orderId, string $filename): int
    {
        file_put_contents($this->tmpDir . '/' . $filename, 'fake-image-bytes');

        return (int) $this->lifecycle->registerEvidence($orderId, $filename);
    }

    public function testAuthorizationRulesForOwnerOtherUserAndGlobalPermission(): void
    {
        $tech1 = $this->fakeUser(10, false);
        $tech2 = $this->fakeUser(20, false);
        $admin = $this->fakeUser(1, true);

        $otId = $this->insertOrder(10, 'OT100001');

        $this->assertSame('ok', $this->lifecycle->findAuthorizedOrder($otId, $tech1)['status']);
        $this->assertSame('forbidden', $this->lifecycle->findAuthorizedOrder($otId, $tech2)['status']);
        $this->assertSame('ok', $this->lifecycle->findAuthorizedOrder($otId, $admin)['status']);
        $this->assertSame('not_found', $this->lifecycle->findAuthorizedOrder(99999, $admin)['status']);
        $this->assertSame('not_found', $this->lifecycle->findAuthorizedOrder(null, $admin)['status']);
    }

    public function testAdjacentOrdersRespectUserVisibilityScope(): void
    {
        $tech1 = $this->fakeUser(10, false);
        $admin = $this->fakeUser(1, true);

        $ot1 = $this->insertOrder(10, 'OT100001');
        $ot2 = $this->insertOrder(10, 'OT100002');
        $ot3 = $this->insertOrder(20, 'OT200001');

        $adjTech = $this->lifecycle->getAdjacentOrders($ot2, $tech1);
        $this->assertSame($ot1, (int) $adjTech['prev']['ot_id']);
        $this->assertNull($adjTech['next']);

        $adjAdmin = $this->lifecycle->getAdjacentOrders($ot2, $admin);
        $this->assertSame($ot1, (int) $adjAdmin['prev']['ot_id']);
        $this->assertSame($ot3, (int) $adjAdmin['next']['ot_id']);
    }

    public function testDeleteOrderCascadesDatabaseAndPhysicalFiles(): void
    {
        $tech1 = $this->fakeUser(10, false);
        $tech2 = $this->fakeUser(20, false);

        $otId = $this->insertOrder(10, 'OT100001');
        $this->createEvidenceFile($otId, 'ev1.jpg');
        $this->createEvidenceFile($otId, 'ev2.jpg');

        // Otro técnico no puede borrar
        $forbidden = $this->lifecycle->deleteOrder($otId, $tech2);
        $this->assertSame('forbidden', $forbidden['status']);
        $this->assertFileExists($this->tmpDir . '/ev1.jpg');

        // Dueño borra en cascada BD + disco
        $result = $this->lifecycle->deleteOrder($otId, $tech1);
        $this->assertSame('ok', $result['status']);
        $this->assertSame(2, $result['deleted_images']);
        $this->assertFileDoesNotExist($this->tmpDir . '/ev1.jpg');
        $this->assertFileDoesNotExist($this->tmpDir . '/ev2.jpg');
        $this->assertSame(0, $this->sqlite->table('ordenes')->where('ot_id', $otId)->countAllResults());
        $this->assertSame(0, $this->sqlite->table('imagenes')->where('img_ot_id', $otId)->countAllResults());
    }

    public function testDeleteAllForUserRemovesOnlyTargetUsersOrdersAndFiles(): void
    {
        $otUser10a = $this->insertOrder(10, 'OT100001');
        $otUser10b = $this->insertOrder(10, 'OT100002');
        $otUser20  = $this->insertOrder(20, 'OT200001');

        $this->createEvidenceFile($otUser10a, 'u10_a.jpg');
        $this->createEvidenceFile($otUser10b, 'u10_b.jpg');
        $this->createEvidenceFile($otUser20, 'u20_a.jpg');

        $summary = $this->lifecycle->deleteAllForUser(10);

        $this->assertSame(2, $summary['orders']);
        $this->assertSame(2, $summary['images']);
        $this->assertFileDoesNotExist($this->tmpDir . '/u10_a.jpg');
        $this->assertFileDoesNotExist($this->tmpDir . '/u10_b.jpg');
        $this->assertFileExists($this->tmpDir . '/u20_a.jpg');
        $this->assertSame(0, $this->sqlite->table('ordenes')->where('ot_usr', 10)->countAllResults());
        $this->assertSame(1, $this->sqlite->table('ordenes')->where('ot_usr', 20)->countAllResults());
    }

    public function testDeleteEvidenceChecksPermissionsAndHandlesMissingFileGracefully(): void
    {
        $tech1 = $this->fakeUser(10, false);
        $tech2 = $this->fakeUser(20, false);

        $otId  = $this->insertOrder(10, 'OT100001');
        $imgId = $this->createEvidenceFile($otId, 'single.jpg');

        $this->assertSame('forbidden', $this->lifecycle->deleteEvidence($imgId, $tech2)['status']);
        $this->assertFileExists($this->tmpDir . '/single.jpg');

        $this->assertSame('ok', $this->lifecycle->deleteEvidence($imgId, $tech1)['status']);
        $this->assertFileDoesNotExist($this->tmpDir . '/single.jpg');
        $this->assertSame(0, $this->sqlite->table('imagenes')->where('img_id', $imgId)->countAllResults());
    }
}
