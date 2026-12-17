<?php

namespace App\Libraries;

use App\Models\OrderModel;
use App\Models\PoleReportModel;
use CodeIgniter\Database\BaseConnection;

/**
 * Módulo de ciclo de vida, autorización, ficheros adjuntos (firmas y mapas)
 * y borrado en cascada de Partes de Seguridad en Postes.
 */
class PoleReportLifecycle
{
    public const SUBDIR_SIGNATURES = 'signatures';
    public const SUBDIR_MAPS       = 'maps';
    public const MAX_IMAGE_BYTES   = 5242880; // 5 MB

    protected BaseConnection $db;
    protected PoleReportModel $reportModel;
    protected OrderModel $orderModel;
    protected string $uploadsDir;

    public function __construct(
        ?PoleReportModel $reportModel = null,
        ?OrderModel $orderModel = null,
        ?BaseConnection $db = null,
        ?string $uploadsDir = null
    ) {
        $this->db          = $db ?? \Config\Database::connect();
        $this->reportModel = $reportModel ?? new PoleReportModel($this->db);
        $this->orderModel  = $orderModel ?? new OrderModel($this->db);
        $baseDir           = $uploadsDir ?? (defined('FCPATH') ? FCPATH . 'uploads/pole_reports' : 'uploads/pole_reports');
        $this->uploadsDir  = rtrim($baseDir, '/\\');
    }

    // ---------------------------------------------------------------------
    // Directorio base de almacenamiento de firmas y mapas
    // ---------------------------------------------------------------------
    public function getUploadsDir(?string $subdir = null): string
    {
        if ($subdir === null || $subdir === '') {
            return $this->uploadsDir;
        }

        return $this->uploadsDir . DIRECTORY_SEPARATOR . trim($subdir, '/\\');
    }

    // ---------------------------------------------------------------------
    // Comprobar visibilidad global (mismo alcance que Órdenes de Trabajo)
    // ---------------------------------------------------------------------
    public function canViewAll(?object $user): bool
    {
        if ($user === null || !method_exists($user, 'can')) {
            return false;
        }

        return (bool) $user->can('orders.view_all');
    }

    // ---------------------------------------------------------------------
    // Comprobar acceso a un parte concreto
    // ---------------------------------------------------------------------
    public function canAccessReport(array $report, ?object $user): bool
    {
        if ($user === null) {
            return false;
        }

        if ($this->canViewAll($user)) {
            return true;
        }

        return isset($report['pr_usr'], $user->id) && (int) $report['pr_usr'] === (int) $user->id;
    }

    // ---------------------------------------------------------------------
    // Buscar parte verificando existencia y autorización
    // ---------------------------------------------------------------------
    public function findAuthorizedReport(?int $reportId, ?object $user): array
    {
        if ($reportId === null || $reportId <= 0) {
            return ['status' => 'not_found', 'report' => null];
        }

        $report = $this->reportModel->find($reportId);
        if (!$report) {
            return ['status' => 'not_found', 'report' => null];
        }

        if (!$this->canAccessReport($report, $user)) {
            return ['status' => 'forbidden', 'report' => null];
        }

        return ['status' => 'ok', 'report' => $report];
    }

    // ---------------------------------------------------------------------
    // Listar partes asociados a una Orden de Trabajo
    // ---------------------------------------------------------------------
    public function findByOrder(int $orderId, ?object $user): array
    {
        $builder = $this->reportModel
            ->where('ot_id', $orderId)
            ->orderBy('pr_id', 'ASC');

        if (!$this->canViewAll($user) && isset($user->id)) {
            $builder->where('pr_usr', (int) $user->id);
        }

        return $builder->findAll();
    }

    // ---------------------------------------------------------------------
    // Guardar una imagen codificada en Data URL Base64 (firma o mapa)
    // ---------------------------------------------------------------------
    public function saveBase64Image(string $dataUrl, string $subdir, string $prefix = 'img'): ?string
    {
        $trimmed = trim($dataUrl);
        if ($trimmed === '' || !preg_match('/^data:image\/(png|jpeg|jpg|webp);base64,([A-Za-z0-9+\/=\r\n]+)$/', $trimmed, $matches)) {
            return null;
        }

        $extMap = [
            'png'  => 'png',
            'jpeg' => 'jpg',
            'jpg'  => 'jpg',
            'webp' => 'webp',
        ];
        $ext = $extMap[strtolower($matches[1])] ?? 'png';

        $binary = base64_decode($matches[2], true);
        if ($binary === false || $binary === '' || strlen($binary) > self::MAX_IMAGE_BYTES) {
            return null;
        }

        $info = @getimagesizefromstring($binary);
        if ($info === false || empty($info[0]) || empty($info[1])) {
            return null;
        }

        $targetDir = $this->getUploadsDir($subdir);
        if (!is_dir($targetDir)) {
            mkdir($targetDir, 0755, true);
        }

        $filename = $prefix . '_' . date('Ymd_His') . '_' . bin2hex(random_bytes(6)) . '.' . $ext;
        $fullPath = $targetDir . DIRECTORY_SEPARATOR . $filename;

        if (file_put_contents($fullPath, $binary) === false) {
            return null;
        }

        return $filename;
    }

    // ---------------------------------------------------------------------
    // Copiar un fichero existente (ej. firma al clonar un parte para el siguiente poste)
    // ---------------------------------------------------------------------
    public function copyAssetFile(?string $sourceFilename, string $subdir, string $prefix = 'copy'): ?string
    {
        if ($sourceFilename === null || trim($sourceFilename) === '') {
            return null;
        }

        $safeSource = basename($sourceFilename);
        $sourcePath = $this->getUploadsDir($subdir) . DIRECTORY_SEPARATOR . $safeSource;
        if (!is_file($sourcePath)) {
            return null;
        }

        $ext      = pathinfo($safeSource, PATHINFO_EXTENSION) ?: 'png';
        $newName  = $prefix . '_' . date('Ymd_His') . '_' . bin2hex(random_bytes(6)) . '.' . strtolower($ext);
        $destPath = $this->getUploadsDir($subdir) . DIRECTORY_SEPARATOR . $newName;

        if (!@copy($sourcePath, $destPath)) {
            return null;
        }

        return $newName;
    }

    // ---------------------------------------------------------------------
    // Eliminar un fichero físico de firma o mapa (Limpieza de Servidor)
    // ---------------------------------------------------------------------
    public function deleteAssetFile(?string $filename, string $subdir): bool
    {
        if ($filename === null || trim($filename) === '') {
            return false;
        }

        $safeName = basename($filename);
        if ($safeName === '') {
            return false;
        }

        $path = $this->getUploadsDir($subdir) . DIRECTORY_SEPARATOR . $safeName;
        if (!is_file($path)) {
            return false;
        }

        if (!@unlink($path)) {
            log_message('warning', "PoleReportLifecycle: no se pudo eliminar el fichero '{$path}'.");
            return false;
        }

        return true;
    }

    // ---------------------------------------------------------------------
    // Eliminar un parte individual y limpiar sus ficheros en disco
    // ---------------------------------------------------------------------
    public function deleteReport(?int $reportId, ?object $user): array
    {
        $lookup = $this->findAuthorizedReport($reportId, $user);
        if ($lookup['status'] !== 'ok') {
            return ['status' => $lookup['status']];
        }

        $report = $lookup['report'];

        if (!$this->reportModel->delete($reportId)) {
            return ['status' => 'error'];
        }

        $this->deleteAssetFile($report['pr_signature_file'] ?? null, self::SUBDIR_SIGNATURES);
        $this->deleteAssetFile($report['pr_map_image_file'] ?? null, self::SUBDIR_MAPS);

        return ['status' => 'ok'];
    }

    // ---------------------------------------------------------------------
    // Borrado en cascada al eliminar una Orden de Trabajo
    // ---------------------------------------------------------------------
    public function deleteForOrder(int $orderId): int
    {
        if (!$this->db->tableExists('pole_reports')) {
            return 0;
        }

        $reports = $this->db->table('pole_reports')
            ->select('pr_id, pr_signature_file, pr_map_image_file')
            ->where('ot_id', $orderId)
            ->get()
            ->getResultArray();

        if (empty($reports)) {
            return 0;
        }

        $this->db->table('pole_reports')->where('ot_id', $orderId)->delete();

        foreach ($reports as $rep) {
            $this->deleteAssetFile($rep['pr_signature_file'] ?? null, self::SUBDIR_SIGNATURES);
            $this->deleteAssetFile($rep['pr_map_image_file'] ?? null, self::SUBDIR_MAPS);
        }

        return count($reports);
    }

    // ---------------------------------------------------------------------
    // Borrado en cascada al eliminar un Usuario
    // ---------------------------------------------------------------------
    public function deleteAllForUser(int $userId): int
    {
        if (!$this->db->tableExists('pole_reports')) {
            return 0;
        }

        $reports = $this->db->table('pole_reports')
            ->select('pr_id, pr_signature_file, pr_map_image_file')
            ->where('pr_usr', $userId)
            ->get()
            ->getResultArray();

        if (empty($reports)) {
            return 0;
        }

        $this->db->table('pole_reports')->where('pr_usr', $userId)->delete();

        foreach ($reports as $rep) {
            $this->deleteAssetFile($rep['pr_signature_file'] ?? null, self::SUBDIR_SIGNATURES);
            $this->deleteAssetFile($rep['pr_map_image_file'] ?? null, self::SUBDIR_MAPS);
        }

        return count($reports);
    }

    // ---------------------------------------------------------------------
    // Preparar datos enriquecidos para vista previa o renderizado PDF
    // ---------------------------------------------------------------------
    public function prepareForRender(array $report): array
    {
        $workers   = PoleReportCatalog::decodeJson($report['pr_workers_json'] ?? null, []);
        $checklist = array_replace_recursive(
            PoleReportCatalog::defaultChecklist(),
            PoleReportCatalog::decodeJson($report['pr_checklist_json'] ?? null, [])
        );
        $mapData   = PoleReportCatalog::decodeJson($report['pr_map_data_json'] ?? null, []);
        $alerts    = PoleReportCatalog::computeSafetyAlerts($report, $checklist);

        $signatureDataUri = $this->fileToDataUri(
            $report['pr_signature_file'] ?? null,
            $this->getUploadsDir(self::SUBDIR_SIGNATURES)
        );
        $mapImageDataUri = $this->fileToDataUri(
            $report['pr_map_image_file'] ?? null,
            $this->getUploadsDir(self::SUBDIR_MAPS)
        );

        $operatorLogoDataUri = null;
        $logoFile            = OrderCatalog::operatorLogoFile($report['pr_operator'] ?? null);
        if ($logoFile !== null && defined('FCPATH')) {
            $operatorLogoDataUri = $this->fileToDataUri($logoFile, FCPATH . 'assets/images/operators');
        }

        return [
            'report'              => $report,
            'workers'             => $workers,
            'checklist'           => $checklist,
            'mapData'             => $mapData,
            'safetyAlerts'        => $alerts,
            'signatureDataUri'    => $signatureDataUri,
            'mapImageDataUri'     => $mapImageDataUri,
            'operatorLogoDataUri' => $operatorLogoDataUri,
        ];
    }

    // ---------------------------------------------------------------------
    // Convertir fichero de imagen local a Data URI seguro para Dompdf
    // ---------------------------------------------------------------------
    protected function fileToDataUri(?string $filename, string $directory): ?string
    {
        if ($filename === null || trim($filename) === '') {
            return null;
        }

        $safeName = basename($filename);
        $path     = rtrim($directory, '/\\') . DIRECTORY_SEPARATOR . $safeName;
        if (!is_file($path)) {
            return null;
        }

        $bytes = @file_get_contents($path);
        if ($bytes === false || $bytes === '') {
            return null;
        }

        $ext  = strtolower((string) pathinfo($safeName, PATHINFO_EXTENSION));
        $mime = match ($ext) {
            'jpg', 'jpeg' => 'image/jpeg',
            'webp'        => 'image/webp',
            'gif'         => 'image/gif',
            default       => 'image/png',
        };

        return 'data:' . $mime . ';base64,' . base64_encode($bytes);
    }
}
