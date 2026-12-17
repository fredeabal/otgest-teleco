<?php

namespace App\Libraries;

use App\Models\ImageModel;
use App\Models\OrderModel;
use CodeIgniter\Database\BaseConnection;

/**
 * Módulo de ciclo de vida, acceso y borrado en cascada de Órdenes de Trabajo y Evidencias.
 *
 * Centraliza:
 * - Regla única de visibilidad y autorización sobre Órdenes de Trabajo (`orders.view_all`).
 * - Consulta de evidencias y navegación entre órdenes adyacentes.
 * - Borrado atómico en BD (transacción) y limpieza de ficheros físicos en `uploads/orders/`.
 */
class OrderLifecycle
{
    protected OrderModel $orderModel;
    protected ImageModel $imageModel;
    protected BaseConnection $db;
    protected string $uploadsDir;

    public function __construct(
        ?OrderModel $orderModel = null,
        ?ImageModel $imageModel = null,
        ?BaseConnection $db = null,
        ?string $uploadsDir = null
    ) {
        $this->db         = $db ?? \Config\Database::connect();
        $this->orderModel = $orderModel ?? new OrderModel($this->db);
        $this->imageModel = $imageModel ?? new ImageModel($this->db);
        $baseDir          = $uploadsDir ?? (defined('FCPATH') ? FCPATH . 'uploads/orders' : 'uploads/orders');
        $this->uploadsDir = rtrim($baseDir, '/\\');
    }

    // ---------------------------------------------------------------------
    // Directorio de almacenamiento de evidencias
    // ---------------------------------------------------------------------
    public function getUploadsDir(): string
    {
        return $this->uploadsDir;
    }

    // ---------------------------------------------------------------------
    // Comprobar visibilidad global de órdenes
    // ---------------------------------------------------------------------
    public function canViewAll(?object $user): bool
    {
        if ($user === null || !method_exists($user, 'can')) {
            return false;
        }

        return (bool) $user->can('orders.view_all');
    }

    // ---------------------------------------------------------------------
    // Comprobar si un usuario puede acceder a una orden concreta
    // ---------------------------------------------------------------------
    public function canAccessOrder(array $order, ?object $user): bool
    {
        if ($user === null) {
            return false;
        }

        if ($this->canViewAll($user)) {
            return true;
        }

        return isset($order['ot_usr'], $user->id) && (int) $order['ot_usr'] === (int) $user->id;
    }

    // ---------------------------------------------------------------------
    // Buscar una orden verificando existencia y autorización
    // ---------------------------------------------------------------------
    public function findAuthorizedOrder(?int $orderId, ?object $user): array
    {
        if ($orderId === null || $orderId <= 0) {
            return ['status' => 'not_found', 'order' => null];
        }

        $order = $this->orderModel->find($orderId);

        if (!$order) {
            return ['status' => 'not_found', 'order' => null];
        }

        if (!$this->canAccessOrder($order, $user)) {
            return ['status' => 'forbidden', 'order' => null];
        }

        return ['status' => 'ok', 'order' => $order];
    }

    // ---------------------------------------------------------------------
    // Obtener evidencias fotográficas de una orden
    // ---------------------------------------------------------------------
    public function getEvidences(int $orderId): array
    {
        return $this->imageModel->where('img_ot_id', $orderId)->findAll();
    }

    // ---------------------------------------------------------------------
    // Registrar una evidencia fotográfica asociada a una orden
    // ---------------------------------------------------------------------
    public function registerEvidence(int $orderId, string $filename)
    {
        return $this->imageModel->insert([
            'img_nombre' => $filename,
            'img_ot_id'  => $orderId,
        ]);
    }

    // ---------------------------------------------------------------------
    // Obtener orden anterior y siguiente respetando el alcance del usuario
    // ---------------------------------------------------------------------
    public function getAdjacentOrders(int $orderId, ?object $user): array
    {
        $canViewAll = $this->canViewAll($user);
        $userId     = $user->id ?? null;

        $prevBuilder = $this->db->table('ordenes')->where('ot_id <', $orderId);
        if (!$canViewAll && $userId !== null) {
            $prevBuilder->where('ot_usr', $userId);
        }
        $prev = $prevBuilder->orderBy('ot_id', 'DESC')->limit(1)->get()->getRowArray();

        $nextBuilder = $this->db->table('ordenes')->where('ot_id >', $orderId);
        if (!$canViewAll && $userId !== null) {
            $nextBuilder->where('ot_usr', $userId);
        }
        $next = $nextBuilder->orderBy('ot_id', 'ASC')->limit(1)->get()->getRowArray();

        return [
            'prev' => $prev ?: null,
            'next' => $next ?: null,
        ];
    }

    // ---------------------------------------------------------------------
    // Eliminar una orden y todas sus evidencias (BD en transacción + disco)
    // ---------------------------------------------------------------------
    public function deleteOrder(?int $orderId, ?object $user): array
    {
        $lookup = $this->findAuthorizedOrder($orderId, $user);

        if ($lookup['status'] !== 'ok') {
            return ['status' => $lookup['status'], 'deleted_images' => 0];
        }

        $images    = $this->imageModel->where('img_ot_id', $orderId)->findAll();
        $filenames = array_values(array_filter(array_column($images, 'img_nombre')));

        $this->db->transBegin();

        try {
            if (!empty($images)) {
                $this->db->table('imagenes')->where('img_ot_id', $orderId)->delete();
            }

            $this->db->table('ordenes')->where('ot_id', $orderId)->delete();

            if ($this->db->transStatus() === false) {
                $this->db->transRollback();
                return ['status' => 'error', 'deleted_images' => 0];
            }

            $this->db->transCommit();
        } catch (\Throwable $e) {
            $this->db->transRollback();
            log_message('error', 'OrderLifecycle::deleteOrder error en BD: ' . $e->getMessage());
            return ['status' => 'error', 'deleted_images' => 0];
        }

        $this->unlinkFilesBestEffort($filenames);

        // Limpiar partes de postes asociados a la orden y sus firmas/mapas en disco
        (new PoleReportLifecycle(null, null, $this->db))->deleteForOrder((int) $orderId);

        return ['status' => 'ok', 'deleted_images' => count($filenames)];
    }

    // ---------------------------------------------------------------------
    // Eliminar en cascada todas las órdenes y evidencias de un usuario
    // ---------------------------------------------------------------------
    public function deleteAllForUser(int $userId): array
    {
        $orders = $this->db->table('ordenes')
            ->select('ot_id')
            ->where('ot_usr', $userId)
            ->get()
            ->getResultArray();

        if (empty($orders)) {
            return ['orders' => 0, 'images' => 0];
        }

        $orderIds = array_map('intval', array_column($orders, 'ot_id'));

        $images = $this->db->table('imagenes')
            ->select('img_nombre')
            ->whereIn('img_ot_id', $orderIds)
            ->get()
            ->getResultArray();

        $filenames = array_values(array_filter(array_column($images, 'img_nombre')));

        $this->db->transBegin();

        try {
            if (!empty($orderIds)) {
                $this->db->table('imagenes')->whereIn('img_ot_id', $orderIds)->delete();
                $this->db->table('ordenes')->where('ot_usr', $userId)->delete();
            }

            if ($this->db->transStatus() === false) {
                $this->db->transRollback();
                throw new \RuntimeException('No se pudo completar la transacción al eliminar las órdenes del usuario.');
            }

            $this->db->transCommit();
        } catch (\Throwable $e) {
            $this->db->transRollback();
            throw $e;
        }

        $this->unlinkFilesBestEffort($filenames);

        $poleLifecycle = new PoleReportLifecycle(null, null, $this->db);
        foreach ($orderIds as $oid) {
            $poleLifecycle->deleteForOrder($oid);
        }

        return [
            'orders' => count($orderIds),
            'images' => count($filenames),
        ];
    }

    // ---------------------------------------------------------------------
    // Eliminar una evidencia individual verificando permisos sobre su orden
    // ---------------------------------------------------------------------
    public function deleteEvidence(?int $imageId, ?object $user): array
    {
        if ($imageId === null || $imageId <= 0) {
            return ['status' => 'not_found'];
        }

        $image = $this->imageModel->find($imageId);
        if (!$image) {
            return ['status' => 'not_found'];
        }

        $order = $this->orderModel->find((int) $image['img_ot_id']);
        if ($order) {
            if (!$this->canAccessOrder($order, $user)) {
                return ['status' => 'forbidden'];
            }
        } elseif (!$this->canViewAll($user)) {
            return ['status' => 'forbidden'];
        }

        if (!$this->imageModel->delete($imageId)) {
            return ['status' => 'error'];
        }

        if (!empty($image['img_nombre'])) {
            $this->unlinkFilesBestEffort([$image['img_nombre']]);
        }

        return ['status' => 'ok'];
    }

    // ---------------------------------------------------------------------
    // Limpieza best-effort de archivos físicos tras confirmar en BD
    // ---------------------------------------------------------------------
    protected function unlinkFilesBestEffort(array $filenames): void
    {
        foreach ($filenames as $filename) {
            $safeName = basename((string) $filename);
            if ($safeName === '') {
                continue;
            }

            $filePath = $this->uploadsDir . DIRECTORY_SEPARATOR . $safeName;
            if (!is_file($filePath)) {
                continue;
            }

            if (!@unlink($filePath)) {
                log_message('warning', "OrderLifecycle: no se pudo eliminar el fichero de evidencia '{$filePath}'.");
            }
        }
    }
}
