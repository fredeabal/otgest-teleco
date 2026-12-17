<?php

namespace Tests\Feature;

use App\Models\OrderModel;
use App\Models\PoleReportModel;
use App\Models\UserModel;
use CodeIgniter\Shield\Entities\User;
use CodeIgniter\Shield\Test\AuthenticationTesting;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use CodeIgniter\Test\FeatureTestTrait;

final class PoleReportsE2ETest extends CIUnitTestCase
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

    private function createUser(string $username, string $email, string $group, ?string $name = null, ?string $dni = null): User
    {
        $users = model(UserModel::class);
        $user  = new User([
            'username' => $username,
            'name'     => $name,
            'dni'      => $dni,
            'email'    => $email,
            'password' => 'Secret12345!',
            'active'   => 1,
        ]);
        $users->save($user);

        $saved = $users->findById($users->getInsertID());
        $saved->addGroup($group);

        return $saved;
    }

    private function tinyPngDataUrl(): string
    {
        return 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==';
    }

    public function testUserDniPersistsInProfileAndAdminManagement(): void
    {
        $admin = $this->createUser('admin_dni', 'admin_dni@otgest.test', 'superadmin', 'Admin Jefe', '11111111H');
        $tech  = $this->createUser('tech_dni', 'tech_dni@otgest.test', 'user', 'Técnico Inicial', null);

        // El técnico actualiza su DNI desde Mi Perfil
        $profileRes = $this->actingAs($tech)->post('profile/update', [
            csrf_token() => csrf_hash(),
            'username'   => 'tech_dni',
            'name'       => 'Juan Carlos Blanco',
            'dni'        => '76735710m',
            'email'      => 'tech_dni@otgest.test',
            'phone'      => '+34 600123456',
            'theme'      => 'dark',
        ]);
        $profileRes->assertRedirectTo(site_url('profile'));

        $usersModel  = model(UserModel::class);
        $reloaded    = $usersModel->findById($tech->id);
        $this->assertSame('76735710M', $reloaded->dni);
        $this->assertSame('Juan Carlos Blanco', $reloaded->name);

        // El admin crea un nuevo usuario con DNI
        $createRes = $this->actingAs($admin)->post('users/store', [
            csrf_token()   => csrf_hash(),
            'username'     => 'nuevotec',
            'name'         => 'Manuel Dantas',
            'dni'          => '76738521s',
            'email'        => 'manuel@otgest.test',
            'phone'        => '+34 600999888',
            'group'        => 'user',
            'password'     => 'ClaveSegura99!',
            'pass_confirm' => 'ClaveSegura99!',
            'active'       => '1',
        ]);
        $createRes->assertRedirectTo(site_url('users'));

        $created = $usersModel->where('username', 'nuevotec')->first();
        $this->assertNotNull($created);
        $this->assertSame('76738521S', $created->dni);
        $this->assertSame('Manuel Dantas', $created->name);
    }

    public function testFullPoleReportFlowMultiPolePdfIdorAndOrderCascade(): void
    {
        $tech1 = $this->createUser('tech_pole1', 'tech_pole1@otgest.test', 'user', 'Juan Carlos Blanco', '76735710M');
        $tech2 = $this->createUser('tech_pole2', 'tech_pole2@otgest.test', 'user', 'Otro Técnico', '22222222B');
        $admin = $this->createUser('admin_pole', 'admin_pole@otgest.test', 'superadmin', 'Admin Global', '33333333C');

        // 1. Crear una orden de trabajo para tech1 con opción "Guardar y parte de postes"
        $orderStore = $this->actingAs($tech1)->post('orders/store', [
            csrf_token()   => csrf_hash(),
            'after_save'   => 'pole_report',
            'ot_numero'    => '1115828908',
            'ot_tipo'      => 'INSTALACION',
            'ot_operadora' => 'MOVISTAR',
            'ot_cliente'   => 'Cliente Berán',
            'ot_direccion' => 'Berán, Ourense',
            'ot_txt'       => 'Acometida en postes',
            'ot_estado'    => '1',
            'ot_fecha'     => '17/12/2026',
            'ot_imputada'  => '0',
            'ot_precio'    => '50.00',
        ]);

        $orderModel = new OrderModel();
        $createdOrd = $orderModel->where('ot_numero', '1115828908')->first();
        $this->assertNotNull($createdOrd);
        $orderId = (int) $createdOrd['ot_id'];
        $orderStore->assertRedirectTo(site_url("pole-reports/create?order_id={$orderId}"));

        // 2. Formulario de creación pre-rellena OT y DNI del técnico
        $createPage = $this->actingAs($tech1)->get("pole-reports/create?order_id={$orderId}");
        $createPage->assertStatus(200);
        $createPage->assertSee('1115828908');
        $createPage->assertSee('76735710M');

        $mapJson = json_encode([
            'layer'  => 'ign',
            'zoom'   => 18,
            'center' => [42.365, -8.125],
            'points' => [
                ['type' => 'cto', 'label' => 'CTO Berán', 'lat' => 42.3650, 'lng' => -8.1250],
                ['type' => 'pole', 'label' => 'Poste 1', 'lat' => 42.3655, 'lng' => -8.1252],
            ],
            'route' => [
                [42.3650, -8.1250],
                [42.3655, -8.1252],
            ],
        ]);

        // 3. Guardar Poste 1 con firma, mapa y acción "Guardar y añadir siguiente poste"
        $store1 = $this->actingAs($tech1)->post('pole-reports/store', [
            csrf_token()              => csrf_hash(),
            'save_action'             => 'save_and_next',
            'ot_id'                   => (string) $orderId,
            'pr_company'              => 'Comfica',
            'pr_operator'             => 'MOVISTAR',
            'pr_unit'                 => 'I+M',
            'pr_actuation_number'     => '1115828908',
            'pr_pole_type'            => 'madera',
            'pr_pole_number'          => '1',
            'pr_line_number'          => '3',
            'pr_address'              => 'Berán, Ourense',
            'pr_town'                 => 'Leiro',
            'pr_province'             => 'Ourense',
            'pr_central'              => 'Leiro',
            'pr_date'                 => '17/12/2026',
            'pr_time'                 => '19:00',
            'pr_weather_ok'           => 'SI',
            'pr_work_description'     => 'Instalación',
            'pr_pole_status'          => 'BUENO',
            'pr_access_method'        => 'ESCALERA_PATAS',
            'pr_access_justification' => 'Inaccesible para camión PEMP.',
            'pr_signer_name'          => 'Juan Carlos Blanco',
            'pr_signer_dni'           => '76735710M',
            'pr_include_instructions' => '1',
            'signature_data'          => $this->tinyPngDataUrl(),
            'map_data_json'           => $mapJson,
            'map_image_data'          => $this->tinyPngDataUrl(),
            'pr_map_notes'            => 'Vano de 55 m sobre pista rural.',
            'workers'                 => [
                ['name' => 'Juan Carlos Blanco', 'dni' => '76735710M', 'code' => 'G849', 'category' => 'RP', 'adequate_training' => 'SI', 'knows_risks' => 'SI', 'is_rp' => '1'],
            ],
            'epis' => ['casco', 'arnes', 'linea_vida'],
        ]);

        $reportModel = new PoleReportModel();
        $report1     = $reportModel->where('ot_id', $orderId)->first();
        $this->assertNotNull($report1);
        $report1Id = (int) $report1['pr_id'];

        // Redirige a crear clonando el poste 1
        $store1->assertRedirectTo(site_url("pole-reports/create?clone_from={$report1Id}"));
        $this->assertNotEmpty($report1['pr_signature_file']);
        $this->assertNotEmpty($report1['pr_map_image_file']);

        $sig1Path = FCPATH . 'uploads/pole_reports/signatures/' . $report1['pr_signature_file'];
        $map1Path = FCPATH . 'uploads/pole_reports/maps/' . $report1['pr_map_image_file'];
        $this->createdFiles[] = $sig1Path;
        $this->createdFiles[] = $map1Path;
        $this->assertFileExists($sig1Path);
        $this->assertFileExists($map1Path);

        // 4. Crear Poste 2 clonado del Poste 1 (heredando firma sin volver a firmar)
        $store2 = $this->actingAs($tech1)->post('pole-reports/store', [
            csrf_token()              => csrf_hash(),
            'save_action'             => 'save',
            'clone_from_id'           => (string) $report1Id,
            'ot_id'                   => (string) $orderId,
            'pr_company'              => 'Comfica',
            'pr_operator'             => 'MOVISTAR',
            'pr_actuation_number'     => '1115828908',
            'pr_pole_type'            => 'hormigon',
            'pr_pole_number'          => '2',
            'pr_address'              => 'Berán, Ourense',
            'pr_town'                 => 'Leiro',
            'pr_date'                 => '17/12/2026',
            'pr_weather_ok'           => 'SI',
            'pr_work_description'     => 'Instalación',
            'pr_pole_status'          => 'BUENO',
            'pr_access_method'        => 'ESCALERA_PATAS',
            'pr_signer_name'          => 'Juan Carlos Blanco',
            'pr_signer_dni'           => '76735710M',
            'pr_include_instructions' => '0',
        ]);
        $store2->assertRedirectTo(site_url("orders/edit/{$orderId}"));

        $allOrderReports = $reportModel->where('ot_id', $orderId)->findAll();
        $this->assertCount(2, $allOrderReports);
        $report2 = $allOrderReports[1];
        $this->assertNotEmpty($report2['pr_signature_file']);
        $this->assertNotSame($report1['pr_signature_file'], $report2['pr_signature_file']);
        $sig2Path = FCPATH . 'uploads/pole_reports/signatures/' . $report2['pr_signature_file'];
        $this->createdFiles[] = $sig2Path;
        $this->assertFileExists($sig2Path);

        // 5. Ficha de la orden muestra ambos partes y el enlace de PDF completo
        $orderShow = $this->actingAs($tech1)->get("orders/edit/{$orderId}");
        $orderShow->assertStatus(200);
        $orderShow->assertSee('Partes de seguridad en postes (2)');

        // 6. Descarga de PDF individual y PDF combinado multipágina de la OT
        $pdfSingle = $this->actingAs($tech1)->get("pole-reports/pdf/{$report1Id}");
        $pdfSingle->assertStatus(200);
        $this->assertStringStartsWith('%PDF-', (string) $pdfSingle->response()->getBody());

        $pdfCombined = $this->actingAs($tech1)->get("orders/{$orderId}/pole-reports/pdf");
        $pdfCombined->assertStatus(200);
        $this->assertStringStartsWith('%PDF-', (string) $pdfCombined->response()->getBody());

        // 7. Aislamiento IDOR: tech2 no puede editar ni descargar PDF de tech1; admin sí
        $this->actingAs($tech2)->get("pole-reports/edit/{$report1Id}")
            ->assertRedirectTo(site_url('orders'));
        $this->actingAs($tech2)->get("pole-reports/pdf/{$report1Id}")
            ->assertRedirectTo(site_url('orders'));
        $this->actingAs($admin)->get("pole-reports/edit/{$report1Id}")
            ->assertStatus(200);

        // 8. Proxy de tiles valida capa y coordenadas
        $this->actingAs($tech1)->get('pole-reports/map-tile/invalid/10/10/10')->assertStatus(404);
        $this->actingAs($tech1)->get('pole-reports/map-tile/osm/25/10/10')->assertStatus(400);

        // 9. Borrado en cascada al eliminar la OT limpia registros y archivos en disco
        $delOrder = $this->actingAs($tech1)->post("orders/delete/{$orderId}", [
            csrf_token() => csrf_hash(),
        ]);
        $delOrder->assertRedirectTo(site_url('orders'));

        $this->assertCount(0, $reportModel->where('ot_id', $orderId)->findAll());
        $this->assertFileDoesNotExist($sig1Path);
        $this->assertFileDoesNotExist($map1Path);
        $this->assertFileDoesNotExist($sig2Path);
    }
}
