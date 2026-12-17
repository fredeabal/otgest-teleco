<?php

namespace Tests\Unit;

use App\Libraries\PoleReportCatalog;
use App\Libraries\PoleReportLifecycle;
use App\Libraries\PoleReportPdfRenderer;
use App\Libraries\UserAccountManager;
use CodeIgniter\Test\CIUnitTestCase;

final class PoleReportTest extends CIUnitTestCase
{
    private string $tempUploadsDir;

    protected function setUp(): void
    {
        parent::setUp();
        $this->tempUploadsDir = sys_get_temp_dir() . '/otgest_pole_test_' . bin2hex(random_bytes(4));
        mkdir($this->tempUploadsDir, 0777, true);
    }

    protected function tearDown(): void
    {
        $this->removeDir($this->tempUploadsDir);
        parent::tearDown();
    }

    private function removeDir(string $dir): void
    {
        if (!is_dir($dir)) {
            return;
        }
        foreach (scandir($dir) ?: [] as $item) {
            if ($item === '.' || $item === '..') {
                continue;
            }
            $path = $dir . DIRECTORY_SEPARATOR . $item;
            if (is_dir($path)) {
                $this->removeDir($path);
            } else {
                @unlink($path);
            }
        }
        @rmdir($dir);
    }

    private function tinyPngDataUrl(): string
    {
        // PNG válido de 1x1 píxel
        return 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==';
    }

    public function testIncrementPoleNumberHandlesNumericAndPrefixedValues(): void
    {
        $this->assertSame('2', PoleReportCatalog::incrementPoleNumber('1'));
        $this->assertSame('10', PoleReportCatalog::incrementPoleNumber('9'));
        $this->assertSame('P4', PoleReportCatalog::incrementPoleNumber('P3'));
        $this->assertSame('1', PoleReportCatalog::incrementPoleNumber(''));
        $this->assertSame('PosteA-2', PoleReportCatalog::incrementPoleNumber('PosteA'));
    }

    public function testNormalizeWorkersChecklistAndMapDistance(): void
    {
        $workers = PoleReportCatalog::normalizeWorkers([
            ['name' => 'Juan Carlos', 'dni' => '76735710m', 'code' => 'G849', 'category' => 'RP', 'adequate_training' => 'SI', 'knows_risks' => 'SI', 'is_rp' => '1'],
            ['name' => '   ', 'dni' => '', 'code' => ''],
        ]);

        $this->assertCount(1, $workers);
        $this->assertSame('76735710M', $workers[0]['dni']);
        $this->assertTrue($workers[0]['is_rp']);

        $checklist = PoleReportCatalog::normalizeChecklist([
            'wood'       => ['check_1_riostra' => '1', 'check_4_push' => 'deficiente'],
            'ladder'     => ['a' => 'SI', 'b' => 'NO', 'safe' => 'NO'],
            'epis'       => ['casco', 'arnes', 'invalid_key'],
            'epis_other' => 'Detector tensión',
            'mep'        => ['mep_known' => 'SI'],
        ]);

        $this->assertSame(['casco', 'arnes'], $checklist['epis']);
        $this->assertSame('deficiente', $checklist['wood']['check_4_push']);
        $this->assertSame('NO', $checklist['ladder']['b']);

        // ~111 m entre dos puntos separados ~0.001 grados de latitud
        $mapJson = json_encode([
            'layer'  => 'ign',
            'zoom'   => 18,
            'center' => [42.365, -8.125],
            'points' => [
                ['type' => 'cto', 'label' => 'CTO 1', 'lat' => 42.365000, 'lng' => -8.125000],
                ['type' => 'pole', 'label' => 'Poste 1', 'lat' => 42.366000, 'lng' => -8.125000],
                ['type' => 'pole', 'label' => 'Invalido', 'lat' => 999, 'lng' => 0],
            ],
            'route' => [
                [42.365000, -8.125000],
                [42.366000, -8.125000],
            ],
        ]);

        $normalizedMap = PoleReportCatalog::normalizeMapData($mapJson);
        $this->assertNotNull($normalizedMap);
        $this->assertCount(2, $normalizedMap['points']);
        $this->assertGreaterThan(100.0, $normalizedMap['distance_meters']);
        $this->assertLessThan(120.0, $normalizedMap['distance_meters']);
    }

    public function testComputeSafetyAlertsDetectsDangerousConditions(): void
    {
        $report = [
            'pr_pole_type'     => 'madera',
            'pr_pole_status'   => 'MALO',
            'pr_weather_ok'    => 'NO',
            'pr_access_method' => 'ESCALERA_PATAS',
        ];
        $checklist = PoleReportCatalog::defaultChecklist();
        $checklist['wood']['conditions_changed'] = 'SI';
        $checklist['ladder']['e'] = 'NO';

        $alerts = PoleReportCatalog::computeSafetyAlerts($report, $checklist);
        $this->assertCount(4, $alerts);
    }

    public function testSaveCopyAndDeleteBase64AssetsAndRenderPdf(): void
    {
        $lifecycle = new PoleReportLifecycle(null, null, null, $this->tempUploadsDir);

        // Rechaza payload no válido
        $this->assertNull($lifecycle->saveBase64Image('not-an-image', PoleReportLifecycle::SUBDIR_SIGNATURES));

        // Guarda PNG válido de firma y mapa
        $sigFile = $lifecycle->saveBase64Image($this->tinyPngDataUrl(), PoleReportLifecycle::SUBDIR_SIGNATURES, 'sig');
        $mapFile = $lifecycle->saveBase64Image($this->tinyPngDataUrl(), PoleReportLifecycle::SUBDIR_MAPS, 'map');

        $this->assertNotNull($sigFile);
        $this->assertNotNull($mapFile);
        $this->assertFileExists($lifecycle->getUploadsDir(PoleReportLifecycle::SUBDIR_SIGNATURES) . '/' . $sigFile);
        $this->assertFileExists($lifecycle->getUploadsDir(PoleReportLifecycle::SUBDIR_MAPS) . '/' . $mapFile);

        // Copiar firma al clonar poste
        $sigCopy = $lifecycle->copyAssetFile($sigFile, PoleReportLifecycle::SUBDIR_SIGNATURES, 'sig');
        $this->assertNotNull($sigCopy);
        $this->assertNotSame($sigFile, $sigCopy);

        // Preparar y renderizar PDF con Dompdf (pág. 1 + reverso + mapa anexo)
        $fakeUser = (object) ['name' => 'Juan Carlos Blanco', 'dni' => '76735710M', 'username' => 'jcblanco'];
        $fakeOrder = [
            'ot_id'        => 10,
            'ot_numero'    => '1115828908',
            'ot_operadora' => 'MOVISTAR',
            'ot_tipo'      => 'INSTALACION',
            'ot_direccion' => 'Berán, Leiro',
            'ot_fecha'     => '2026-12-17',
        ];
        $report = PoleReportCatalog::defaultReportData($fakeOrder, $fakeUser);
        $report['pr_id']             = 1;
        $report['pr_company']        = 'Comfica';
        $report['pr_town']           = 'Leiro';
        $report['pr_province']       = 'Ourense';
        $report['pr_signature_file'] = $sigFile;
        $report['pr_map_image_file'] = $mapFile;
        $report['pr_map_data_json']  = json_encode([
            'layer'           => 'ign',
            'distance_meters' => 45.2,
            'points'          => [
                ['type' => 'cto', 'label' => 'CTO 1', 'lat' => 42.365, 'lng' => -8.125],
                ['type' => 'pole', 'label' => 'Poste 1', 'lat' => 42.3654, 'lng' => -8.125],
            ],
        ]);

        $prepared = $lifecycle->prepareForRender($report);
        $this->assertNotNull($prepared['signatureDataUri']);
        $this->assertNotNull($prepared['mapImageDataUri']);

        $renderer = new PoleReportPdfRenderer();
        $pdf      = $renderer->renderSingle($prepared);

        $this->assertStringStartsWith('%PDF-', $pdf['bytes']);
        $this->assertSame('Parte_Poste_1115828908_P1.pdf', $pdf['filename']);

        // Batch multipágina
        $batch = $renderer->renderBatch([$prepared, $prepared], 'Partes_Postes_OT_1115828908.pdf');
        $this->assertStringStartsWith('%PDF-', $batch['bytes']);
        $this->assertGreaterThan(strlen($pdf['bytes']), strlen($batch['bytes']));

        // Limpieza en disco
        $this->assertTrue($lifecycle->deleteAssetFile($sigFile, PoleReportLifecycle::SUBDIR_SIGNATURES));
        $this->assertTrue($lifecycle->deleteAssetFile($sigCopy, PoleReportLifecycle::SUBDIR_SIGNATURES));
        $this->assertTrue($lifecycle->deleteAssetFile($mapFile, PoleReportLifecycle::SUBDIR_MAPS));
        $this->assertFileDoesNotExist($lifecycle->getUploadsDir(PoleReportLifecycle::SUBDIR_SIGNATURES) . '/' . $sigFile);
    }

    public function testUserAccountManagerNormalizesAndValidatesDni(): void
    {
        $manager = new UserAccountManager();
        $this->assertSame('76735710M', $manager->normalizeDni('  76735710 m '));
        $this->assertNull($manager->normalizeDni('   '));
        $this->assertArrayHasKey('rules', $manager->dniRule());
    }
}
