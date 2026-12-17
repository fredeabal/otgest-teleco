<?php

namespace App\Libraries;

use App\Models\OrderModel;
use CodeIgniter\Database\BaseConnection;
use Dompdf\Dompdf;

/**
 * Módulo de Facturación Mensual y generación de reportes PDF.
 *
 * Centraliza:
 * - Consulta mensual por `strftime("%m" / "%Y", ot_fecha)` respetando visibilidad del Técnico.
 * - Cálculo de subtotal, IVA (21%) y total facturado.
 * - Renderizado del PDF en memoria (sin `exit()` y con configuración Dompdf uniforme).
 */
class MonthlyBilling
{
    public const VAT_RATE = 0.21;

    protected BaseConnection $db;
    protected OrderModel $orderModel;
    protected OrderLifecycle $lifecycle;

    public function __construct(
        ?OrderModel $orderModel = null,
        ?OrderLifecycle $lifecycle = null,
        ?BaseConnection $db = null
    ) {
        $this->db         = $db ?? \Config\Database::connect();
        $this->orderModel = $orderModel ?? new OrderModel($this->db);
        $this->lifecycle  = $lifecycle ?? new OrderLifecycle($this->orderModel, null, $this->db);
    }

    // ---------------------------------------------------------------------
    // Construir reporte de facturación mensual (sin efectos secundarios)
    // ---------------------------------------------------------------------
    public function buildReport(
        string $month,
        string $year,
        ?object $actor,
        ?int $selectedUserId = null,
        ?callable $userNameResolver = null
    ): array {
        $month      = str_pad(trim($month) ?: date('m'), 2, '0', STR_PAD_LEFT);
        $year       = trim($year) ?: date('Y');
        $canViewAll = $this->lifecycle->canViewAll($actor);
        $actorId    = isset($actor->id) ? (int) $actor->id : null;

        $builder = $this->db->table('ordenes')
            ->where('strftime("%m", ot_fecha)', $month)
            ->where('strftime("%Y", ot_fecha)', $year);

        if (!$canViewAll) {
            if ($actorId !== null) {
                $builder->where('ot_usr', $actorId);
            }
            $effectiveUserId = $actorId;
        } elseif ($selectedUserId !== null && $selectedUserId > 0) {
            $builder->where('ot_usr', $selectedUserId);
            $effectiveUserId = $selectedUserId;
        } else {
            $effectiveUserId = null;
        }

        $orders = $builder->orderBy('ot_fecha', 'ASC')->get()->getResultArray();

        $subtotal = 0.0;
        foreach ($orders as $order) {
            $subtotal += (float) ($order['ot_precio'] ?? 0);
        }
        $iva   = $subtotal * self::VAT_RATE;
        $total = $subtotal + $iva;

        $targetUserId  = $effectiveUserId ?? $actorId;
        $tecnicoNombre = 'Técnico Desconocido';
        if ($userNameResolver !== null && $targetUserId !== null) {
            $resolved = $userNameResolver($targetUserId);
            if (is_string($resolved) && $resolved !== '') {
                $tecnicoNombre = $resolved;
            }
        } elseif ($canViewAll && $selectedUserId === null) {
            $tecnicoNombre = 'Todos los técnicos';
        } elseif (isset($actor->username) && $actor->username !== '') {
            $tecnicoNombre = (string) $actor->username;
        }

        $monthName = OrderCatalog::monthName($month);

        return [
            'orders'         => $orders,
            'mes'            => $month,
            'year'           => $year,
            'nombreMes'      => $monthName,
            'subtotal'       => $subtotal,
            'iva'            => $iva,
            'total'          => $total,
            'canViewAll'     => $canViewAll,
            'selectedUserId' => $selectedUserId,
            'tecnicoNombre'  => $tecnicoNombre,
            'filename'       => "Reporte_Instalaciones_{$monthName}_{$year}.pdf",
        ];
    }

    // ---------------------------------------------------------------------
    // Renderizar PDF en memoria con configuración Dompdf consistente
    // ---------------------------------------------------------------------
    public function renderPdf(array $report, ?string $htmlOverride = null): array
    {
        $dompdf = new Dompdf([
            'isHtml5ParserEnabled' => true,
            'isRemoteEnabled'      => false,
        ]);

        $html = $htmlOverride ?? view('orders/billing_pdf', $report);
        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4', 'landscape');
        $dompdf->render();

        return [
            'bytes'    => (string) $dompdf->output(),
            'filename' => $report['filename'] ?? ('Reporte_Instalaciones_' . ($report['mes'] ?? date('m')) . '_' . ($report['year'] ?? date('Y')) . '.pdf'),
        ];
    }
}
