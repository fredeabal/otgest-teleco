<?php

namespace Tests\Feature;

use App\Models\OrderModel;
use CodeIgniter\Shield\Entities\User;
use CodeIgniter\Shield\Models\UserModel;
use CodeIgniter\Shield\Test\AuthenticationTesting;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use CodeIgniter\Test\FeatureTestTrait;

final class AdminAndOperationsE2ETest extends CIUnitTestCase
{
    use AuthenticationTesting;
    use DatabaseTestTrait;
    use FeatureTestTrait;

    protected $migrate     = true;
    protected $migrateOnce = false;
    protected $refresh     = true;
    protected $namespace   = null;

    protected function tearDown(): void
    {
        if (function_exists('auth') && auth()->loggedIn()) {
            auth()->logout();
        }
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

    public function testRegularUserCannotAccessAdminMaintenanceOrAuditEndpoints(): void
    {
        $tech = $this->createUser('tech_restricted', 'restricted@otgest.test', 'user');

        foreach (['users', 'roles', 'settings/maintenance', 'settings/audit'] as $uri) {
            $res = $this->actingAs($tech)->get($uri);
            $this->assertNotSame(200, $res->response()->getStatusCode(), "Un usuario normal no debe acceder a {$uri}");
        }
    }

    public function testSuperadminUsersRolesAndAuditFlow(): void
    {
        $admin = $this->createUser('admin_e2e', 'admin-e2e@otgest.test', 'superadmin');

        // 1. Listar y crear un usuario
        $this->actingAs($admin)->get('users')->assertStatus(200);

        $createRes = $this->actingAs($admin)->post('users/store', [
            csrf_token()   => csrf_hash(),
            'username'     => 'nuevotecnico',
            'name'         => 'Laura Técnica',
            'dni'          => '12345678Z',
            'email'        => 'laura@otgest.test',
            'phone'        => '+34600123456',
            'password'     => 'ClaveSegura123!',
            'pass_confirm' => 'ClaveSegura123!',
            'group'        => 'user',
            'active'       => '1',
        ]);
        $createRes->assertRedirectTo(site_url('users'));

        $created = model(UserModel::class)->where('username', 'nuevotecnico')->first();
        $this->assertNotNull($created);

        // 2. Desactivar usuario con toggle-active
        $toggleRes = $this->actingAs($admin)->post('users/toggle-active/' . $created->id, [
            csrf_token() => csrf_hash(),
        ]);
        $toggleRes->assertRedirectTo(site_url('users'));

        $reloaded = model(UserModel::class)->findById($created->id);
        $this->assertTrue($reloaded->isBanned());

        // 3. Actualizar permisos de un rol (supervisor)
        $this->actingAs($admin)->get('roles')->assertStatus(200);
        $roleRes = $this->actingAs($admin)->post('roles/update/supervisor', [
            csrf_token()  => csrf_hash(),
            'permissions' => ['orders.view_all', 'admin.users'],
        ]);
        $roleRes->assertRedirectTo(site_url('roles'));

        $perms = $this->db->table('auth_group_permissions')
            ->where('group', 'supervisor')
            ->get()
            ->getResultArray();
        $permNames = array_column($perms, 'permission');
        $this->assertContains('orders.view_all', $permNames);
        $this->assertContains('admin.users', $permNames);

        // 4. Panel de auditoría refleja las acciones y soporta filtros + purga
        $auditRes = $this->actingAs($admin)->get('settings/audit');
        $auditRes->assertStatus(200);
        $auditRes->assertSee('nuevotecnico');
        $auditRes->assertSee('supervisor');

        $filteredRes = $this->actingAs($admin)->get('settings/audit?module=roles&search=supervisor');
        $filteredRes->assertStatus(200);
        $filteredRes->assertSee('supervisor');

        // Insertar un registro antiguo (> 90 días) y comprobar purga
        $this->db->table('audit_logs')->insert([
            'user_id'    => $admin->id,
            'username'   => 'admin_e2e',
            'module'     => 'orders',
            'action'     => 'deleted',
            'summary'    => 'Evento viejo para purgar',
            'created_at' => date('Y-m-d H:i:s', strtotime('-120 days')),
        ]);

        $purgeRes = $this->actingAs($admin)->post('settings/audit/purge', [
            csrf_token() => csrf_hash(),
        ]);
        $purgeRes->assertRedirectTo(base_url('settings/audit'));

        $oldRemaining = $this->db->table('audit_logs')
            ->where('summary', 'Evento viejo para purgar')
            ->countAllResults();
        $this->assertSame(0, $oldRemaining);
    }

    public function testDashboardCsvExportRespectsScopeAndSanitizesFormulas(): void
    {
        $admin = $this->createUser('admin_csv', 'admin-csv@otgest.test', 'superadmin');
        $tech1 = $this->createUser('tech_csv1', 'tech-csv1@otgest.test', 'user');
        $tech2 = $this->createUser('tech_csv2', 'tech-csv2@otgest.test', 'user');

        $orderModel = new OrderModel();
        $today      = date('Y-m-d');

        $orderModel->insert([
            'ot_numero'    => 'CSV-1001',
            'ot_tipo'      => 'INSTALACION',
            'ot_operadora' => 'MOVISTAR',
            'ot_cliente'   => '=HYPERLINK("http://evil","Click")',
            'ot_direccion' => 'Calle Segura 1',
            'ot_txt'       => 'Detalle técnico 1',
            'ot_usr'       => $tech1->id,
            'ot_fecha'     => $today,
            'ot_estado'    => '1',
            'ot_imputada'  => 1,
            'ot_precio'    => 50.00,
        ]);

        $orderModel->insert([
            'ot_numero'    => 'CSV-2002',
            'ot_tipo'      => 'AVERIA',
            'ot_operadora' => 'DIGI',
            'ot_cliente'   => 'Cliente Tech 2',
            'ot_direccion' => 'Calle Dos 2',
            'ot_txt'       => 'Detalle técnico 2',
            'ot_usr'       => $tech2->id,
            'ot_fecha'     => $today,
            'ot_estado'    => '1',
            'ot_imputada'  => 1,
            'ot_precio'    => 30.00,
        ]);

        // Técnico 1 solo exporta su orden y la fórmula queda neutralizada
        $techCsv = $this->actingAs($tech1)->get('dashboard/export?filter=month');
        $techCsv->assertStatus(200);
        $this->assertStringContainsString('text/csv', $techCsv->response()->getHeaderLine('Content-Type'));
        $this->assertStringContainsString('attachment;', $techCsv->response()->getHeaderLine('Content-Disposition'));

        $techBody = $techCsv->response()->getBody();
        $this->assertStringContainsString('CSV-1001', $techBody);
        $this->assertStringNotContainsString('CSV-2002', $techBody);
        $this->assertStringContainsString("'=HYPERLINK", $techBody);

        // Superadmin exporta ambas órdenes
        $adminCsv = $this->actingAs($admin)->get('dashboard/export?filter=month');
        $adminCsv->assertStatus(200);
        $adminBody = $adminCsv->response()->getBody();
        $this->assertStringContainsString('CSV-1001', $adminBody);
        $this->assertStringContainsString('CSV-2002', $adminBody);
    }

    public function testMaintenanceViewAndOptimizeDbWorkForSuperadmin(): void
    {
        $admin = $this->createUser('admin_maint', 'admin-maint@otgest.test', 'superadmin');

        $viewRes = $this->actingAs($admin)->get('settings/maintenance');
        $viewRes->assertStatus(200);
        $viewRes->assertSee('Copia completa (.zip)');
        $viewRes->assertSee('Solo base de datos (.db)');

        $optRes = $this->actingAs($admin)->post('settings/maintenance/optimize-db', [
            csrf_token() => csrf_hash(),
        ]);
        $optRes->assertRedirectTo(base_url('settings/maintenance'));
    }
}
