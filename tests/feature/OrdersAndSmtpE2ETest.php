<?php

namespace Tests\Feature;

use App\Models\ImageModel;
use App\Models\OrderModel;
use CodeIgniter\Shield\Entities\User;
use CodeIgniter\Shield\Models\UserModel;
use CodeIgniter\Shield\Test\AuthenticationTesting;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use CodeIgniter\Test\FeatureTestTrait;

final class OrdersAndSmtpE2ETest extends CIUnitTestCase
{
    use AuthenticationTesting;
    use DatabaseTestTrait;
    use FeatureTestTrait;

    protected $migrate     = true;
    protected $migrateOnce = false;
    protected $refresh     = true;
    protected $namespace   = null;

    private array $createdFiles = [];

    protected function tearDown(): void
    {
        foreach ($this->createdFiles as $path) {
            if (is_file($path)) {
                @unlink($path);
            }
        }
        $this->createdFiles = [];

        parent::tearDown();
    }

    private function createUser(string $username, string $email, string $group): User
    {
        $users = model(UserModel::class);
        $user  = new User([
            'username' => $username,
            'email'    => $email,
            'password' => 'Secret12345!',
            'active'   => 1,
        ]);
        $users->save($user);

        $saved = $users->findById($users->getInsertID());
        $saved->addGroup($group);

        return $saved;
    }

    public function testAnonymousUserIsRedirectedToLoginAndLoginPageRenders(): void
    {
        $resDashboard = $this->get('dashboard');
        $resDashboard->assertRedirectTo(site_url('login'));

        $resOrders = $this->get('orders');
        $resOrders->assertRedirectTo(site_url('login'));

        $resLogin = $this->get('login');
        $resLogin->assertStatus(200);
        $resLogin->assertSee('Acceder al Sistema');
    }

    public function testTechnicianFullOrderLifecycleAndCascadeEvidenceCleanup(): void
    {
        $tech1 = $this->createUser('tecnico1', 'tech1@otgest.test', 'user');
        $tech2 = $this->createUser('tecnico2', 'tech2@otgest.test', 'user');

        // 1. Acceso al dashboard y listado de órdenes
        $this->actingAs($tech1)->get('dashboard')->assertStatus(200);
        $this->actingAs($tech1)->get('orders')->assertStatus(200);

        // 2. Crear una nueva orden (con token CSRF)
        $createRes = $this->actingAs($tech1)->post('orders/store', [
            csrf_token()   => csrf_hash(),
            'ot_operadora' => 'MOVISTAR',
            'ot_numero'    => '99887766',
            'ot_tipo'      => 'INSTALACION',
            'ot_cliente'   => 'Cliente E2E',
            'ot_direccion' => 'Av. Pruebas 42',
            'ot_contacto'  => '600111222',
            'ot_estado'    => '1',
            'ot_fecha'     => '17/12/2026',
            'ot_imputada'  => '1',
            'ot_precio'    => '45.50',
            'ot_txt'       => 'Instalación completa',
        ]);
        $createRes->assertRedirect();

        $orderModel = new OrderModel();
        $order      = $orderModel->where('ot_numero', '99887766')->first();
        $this->assertNotNull($order);
        $orderId = (int) $order['ot_id'];

        // 3. Ver detalle de la orden propia
        $showRes = $this->actingAs($tech1)->get("orders/edit/{$orderId}");
        $showRes->assertStatus(200);
        $showRes->assertSee('99887766');

        // 4. Aislamiento IDOR: tech2 no puede ver ni borrar la orden de tech1
        $this->actingAs($tech2)->get("orders/edit/{$orderId}")
            ->assertRedirectTo(site_url('orders'));
        $this->actingAs($tech2)->post("orders/delete/{$orderId}", [csrf_token() => csrf_hash()])
            ->assertRedirectTo(site_url('orders'));
        $this->assertNotNull($orderModel->find($orderId));

        // 5. Adjuntar una evidencia física y comprobar borrado en cascada al eliminar la OT
        $uploadsDir = FCPATH . 'uploads/orders';
        if (!is_dir($uploadsDir)) {
            mkdir($uploadsDir, 0777, true);
        }
        $fakeFile = 'e2e_test_' . uniqid() . '.jpg';
        $fullPath = $uploadsDir . '/' . $fakeFile;
        file_put_contents($fullPath, 'fake-e2e-bytes');
        $this->createdFiles[] = $fullPath;

        $imageModel = new ImageModel();
        $imageModel->insert([
            'img_nombre' => $fakeFile,
            'img_ot_id'  => $orderId,
        ]);

        $deleteRes = $this->actingAs($tech1)->post("orders/delete/{$orderId}", [csrf_token() => csrf_hash()]);
        $deleteRes->assertRedirectTo(site_url('orders'));

        $this->assertNull($orderModel->find($orderId));
        $this->assertSame(0, $imageModel->where('img_ot_id', $orderId)->countAllResults());
        $this->assertFileDoesNotExist($fullPath);
    }

    public function testSuperadminCanAccessSmtpSettingsAndViewAllOrders(): void
    {
        $admin = $this->createUser('admin_e2e', 'admin@otgest.test', 'superadmin');
        $tech  = $this->createUser('tech_e2e', 'tech@otgest.test', 'user');

        $orderModel = new OrderModel();
        $orderId    = (int) $orderModel->insert([
            'ot_operadora' => 'DIGI',
            'ot_numero'    => '55443322',
            'ot_tipo'      => 'AVERIA',
            'ot_cliente'   => 'Cliente Admin',
            'ot_direccion' => 'Calle Mayor 1',
            'ot_estado'    => 1,
            'ot_fecha'     => '2026-12-17',
            'ot_usr'       => $tech->id,
            'ot_imputada'  => 0,
            'ot_precio'    => 0,
            'ot_txt'       => 'Avería revisada por técnico',
        ]);

        $adminOrderRes = $this->actingAs($admin)->get("orders/edit/{$orderId}");
        $adminOrderRes->assertStatus(200);
        $adminOrderRes->assertSee('55443322');

        $smtpRes = $this->actingAs($admin)->get('settings/smtp');
        $smtpRes->assertStatus(200);
        $smtpRes->assertSee('Ajustes SMTP');

        // Facturación mensual y descarga PDF sin exit()
        $billingRes = $this->actingAs($admin)->get('orders/billing?mes=12&year=2026');
        $billingRes->assertStatus(200);
        $billingRes->assertSee('55443322');

        $pdfRes = $this->actingAs($admin)->get('orders/billing/pdf?mes=12&year=2026');
        $pdfRes->assertStatus(200);
        $this->assertStringStartsWith('%PDF-', $pdfRes->response()->getBody());

        // Exportación CSV del dashboard sin exit()
        $csvRes = $this->actingAs($admin)->get('dashboard/export?filter=total');
        $csvRes->assertStatus(200);
        $this->assertStringContainsString('55443322', $csvRes->response()->getBody());
    }

    public function testOnlyAdminCanReassignOrderTechnicianOnEdit(): void
    {
        $admin = $this->createUser('admin_reassign', 'admin-r@otgest.test', 'superadmin');
        $tech1 = $this->createUser('tech_orig', 'tech-o@otgest.test', 'user');
        $tech2 = $this->createUser('tech_dest', 'tech-d@otgest.test', 'user');

        $orderModel = new OrderModel();
        $orderId    = (int) $orderModel->insert([
            'ot_operadora' => 'MOVISTAR',
            'ot_numero'    => '77665544',
            'ot_tipo'      => 'INSTALACION',
            'ot_cliente'   => 'Cliente Reasignar',
            'ot_direccion' => 'Calle Test 9',
            'ot_estado'    => 1,
            'ot_fecha'     => '2026-12-17',
            'ot_usr'       => $tech1->id,
            'ot_imputada'  => 0,
            'ot_precio'    => 30,
            'ot_txt'       => 'Texto inicial',
        ]);

        // Un técnico normal no puede cambiar ot_usr aunque lo envíe por POST
        $this->actingAs($tech1)->post("orders/update/{$orderId}", [
            csrf_token()   => csrf_hash(),
            'ot_operadora' => 'MOVISTAR',
            'ot_numero'    => '77665544',
            'ot_tipo'      => 'INSTALACION',
            'ot_cliente'   => 'Cliente Reasignar',
            'ot_direccion' => 'Calle Test 9',
            'ot_estado'    => '1',
            'ot_fecha'     => '17/12/2026',
            'ot_txt'       => 'Texto editado por tech1',
            'ot_usr'       => $tech2->id,
        ])->assertRedirectTo(site_url("orders/edit/{$orderId}"));

        $this->assertSame((int) $tech1->id, (int) $orderModel->find($orderId)['ot_usr']);

        // El admin ve el selector de técnico en /orders/edit y sí puede reasignar
        $editRes = $this->actingAs($admin)->get("orders/edit/{$orderId}");
        $editRes->assertStatus(200);
        $editRes->assertSee('Técnico asignado');

        $this->actingAs($admin)->post("orders/update/{$orderId}", [
            csrf_token()   => csrf_hash(),
            'ot_operadora' => 'MOVISTAR',
            'ot_numero'    => '77665544',
            'ot_tipo'      => 'INSTALACION',
            'ot_cliente'   => 'Cliente Reasignar',
            'ot_direccion' => 'Calle Test 9',
            'ot_estado'    => '1',
            'ot_fecha'     => '17/12/2026',
            'ot_txt'       => 'Reasignada por admin',
            'ot_usr'       => $tech2->id,
        ])->assertRedirectTo(site_url("orders/edit/{$orderId}"));

        $this->assertSame((int) $tech2->id, (int) $orderModel->find($orderId)['ot_usr']);
    }

    public function testOrdersPaginationRendersWorkingNextAndPreviousLinks(): void
    {
        $tech = $this->createUser('tecnico_pag', 'pag@otgest.test', 'user');

        $orderModel = new OrderModel();
        $rows       = [];
        for ($i = 1; $i <= 55; $i++) {
            $rows[] = [
                'ot_operadora' => 'MOVISTAR',
                'ot_numero'    => sprintf('8000%04d', $i),
                'ot_tipo'      => 'INSTALACION',
                'ot_cliente'   => 'Cliente Paginacion ' . $i,
                'ot_direccion' => 'Calle Pag ' . $i,
                'ot_estado'    => 1,
                'ot_fecha'     => '2026-12-17',
                'ot_usr'       => $tech->id,
                'ot_imputada'  => 0,
                'ot_precio'    => 10,
                'ot_txt'       => 'Texto ' . $i,
            ];
        }
        $orderModel->insertBatch($rows);

        // Página 1: debe mostrar enlaces habilitados a Siguiente y Última página (page=2)
        $page1 = $this->actingAs($tech)->get('orders');
        $page1->assertStatus(200);
        $page1->assertSee('Página 1 de 2');
        $page1->assertSee('80000055');
        $page1->assertDontSee('80000001');
        $body1 = $page1->getBody();
        $this->assertStringContainsString('aria-label="Siguiente"', $body1);
        $this->assertStringContainsString('page=2', $body1);
        $this->assertStringNotContainsString('aria-label="Anterior"', $body1);

        // Página 2: debe mostrar los 5 registros restantes y enlaces a Primera/Anterior (page=1)
        \Config\Services::resetSingle('pager');
        $page2 = $this->actingAs($tech)->get('orders', ['page' => '2']);
        $page2->assertStatus(200);
        $page2->assertSee('Página 2 de 2');
        $page2->assertSee('80000001');
        $page2->assertDontSee('80000055');
        $body2 = $page2->getBody();
        $this->assertStringContainsString('aria-label="Anterior"', $body2);
        $this->assertStringContainsString('page=1', $body2);
        $this->assertStringNotContainsString('aria-label="Siguiente"', $body2);
    }
}
