<?php

namespace App\Libraries;

use CodeIgniter\Database\BaseConnection;
use CodeIgniter\Database\BaseBuilder;

/**
 * Módulo de analítica de Órdenes de Trabajo, exportación CSV y alertas pendientes.
 *
 * Centraliza:
 * - Filtro temporal único (`day`, `month`, `year`, `12months`, `custom`, `total`) sobre SQLite.
 * - Métricas por tipo de trabajo y series para gráfico.
 * - Construcción de CSV en memoria (con BOM UTF-8 y sanitización OWASP, sin `exit()`).
 * - Conteo de alertas pendientes (órdenes sin imputar + tareas) fuera de las vistas.
 */
class OrderAnalytics
{
    protected BaseConnection $db;
    protected OrderLifecycle $lifecycle;

    public function __construct(?BaseConnection $db = null, ?OrderLifecycle $lifecycle = null)
    {
        $this->db        = $db ?? \Config\Database::connect();
        $this->lifecycle = $lifecycle ?? new OrderLifecycle(null, null, $this->db);
    }

    // ---------------------------------------------------------------------
    // Métricas y serie temporal para el dashboard
    // ---------------------------------------------------------------------
    public function getDashboardData(
        ?object $user,
        string $filter = 'month',
        ?string $startDate = null,
        ?string $endDate = null
    ): array {
        $dbStartDate = OrderCatalog::parseDisplayDate($startDate) ?? $startDate;
        $dbEndDate   = OrderCatalog::parseDisplayDate($endDate) ?? $endDate;
        $canViewAll  = $this->lifecycle->canViewAll($user);
        $userId      = isset($user->id) ? (int) $user->id : null;

        // 1. Métricas por tipo
        $metricsBuilder = $this->db->table('ordenes');
        if (!$canViewAll && $userId !== null) {
            $metricsBuilder->where('ot_usr', $userId);
        }
        $this->applyDateFilter($metricsBuilder, $filter, $dbStartDate, $dbEndDate, 'ot_fecha');
        $results = $metricsBuilder->select('ot_tipo, COUNT(*) as total')
            ->groupBy('ot_tipo')
            ->get()
            ->getResultArray();

        $metrics = [
            'INSTALACION'  => 0,
            'AVERIA'       => 0,
            'MODIFICACION' => 0,
            'TRASLADO'     => 0,
            'PORTABILIDAD' => 0,
            'BAJA'         => 0,
            'AUDITORIA'    => 0,
            'TOTAL'        => 0,
        ];

        foreach ($results as $row) {
            $tipo = strtoupper(trim((string) ($row['ot_tipo'] ?? '')));
            if (isset($metrics[$tipo])) {
                $metrics[$tipo] = (int) $row['total'];
            }
            $metrics['TOTAL'] += (int) $row['total'];
        }

        // 2. Serie para gráfico
        $chartBuilder = $this->db->table('ordenes');
        if (!$canViewAll && $userId !== null) {
            $chartBuilder->where('ot_usr', $userId);
        }

        $groupBy = 'month';
        if ($filter === 'month') {
            $chartBuilder->where("strftime('%Y-%m', ot_fecha)", date('Y-m'));
            $chartBuilder->select("strftime('%Y-%m-%d', ot_fecha) as label, COUNT(*) as total");
            $groupBy = 'day';
        } elseif ($filter === 'custom' && $dbStartDate && $dbEndDate) {
            $chartBuilder->where('ot_fecha >=', $dbStartDate);
            $chartBuilder->where('ot_fecha <=', $dbEndDate);
            $date1 = new \DateTimeImmutable($dbStartDate);
            $date2 = new \DateTimeImmutable($dbEndDate);
            if ($date1->diff($date2)->days > 90) {
                $chartBuilder->select("strftime('%Y-%m', ot_fecha) as label, COUNT(*) as total");
                $groupBy = 'month';
            } else {
                $chartBuilder->select("strftime('%Y-%m-%d', ot_fecha) as label, COUNT(*) as total");
                $groupBy = 'day';
            }
        } elseif ($filter === 'year') {
            $chartBuilder->where("strftime('%Y', ot_fecha)", date('Y'));
            $chartBuilder->select("strftime('%Y-%m', ot_fecha) as label, COUNT(*) as total");
        } elseif ($filter === '12months') {
            $chartBuilder->where('ot_fecha >=', date('Y-m-d', strtotime('-12 months')));
            $chartBuilder->select("strftime('%Y-%m', ot_fecha) as label, COUNT(*) as total");
        } elseif ($filter === 'day') {
            $chartBuilder->where('ot_fecha', date('Y-m-d'));
            $chartBuilder->select("strftime('%Y-%m-%d', ot_fecha) as label, COUNT(*) as total");
            $groupBy = 'day';
        } else {
            $chartBuilder->select("strftime('%Y', ot_fecha) as label, COUNT(*) as total");
            $groupBy = 'year';
        }

        $chartResults = $chartBuilder->groupBy('label')->orderBy('label', 'ASC')->get()->getResultArray();

        $mesesCortos = [
            '01' => 'Ene', '02' => 'Feb', '03' => 'Mar', '04' => 'Abr',
            '05' => 'May', '06' => 'Jun', '07' => 'Jul', '08' => 'Ago',
            '09' => 'Sep', '10' => 'Oct', '11' => 'Nov', '12' => 'Dic',
        ];

        $chartLabels = [];
        $chartData   = [];
        foreach ($chartResults as $row) {
            $label = (string) ($row['label'] ?? '');
            if ($groupBy === 'year') {
                $chartLabels[] = $label;
            } elseif ($groupBy === 'month') {
                $parts = explode('-', $label);
                if (count($parts) >= 2 && isset($mesesCortos[$parts[1]])) {
                    $suffix        = ($filter === '12months' || $filter === 'total') ? ' ' . substr($parts[0], 2) : '';
                    $chartLabels[] = $mesesCortos[$parts[1]] . $suffix;
                } else {
                    $chartLabels[] = $label;
                }
            } else {
                $parts         = explode('-', $label);
                $chartLabels[] = count($parts) === 3 ? ($parts[2] . '/' . $parts[1]) : $label;
            }
            $chartData[] = (int) $row['total'];
        }

        return [
            'metrics'       => $metrics,
            'currentFilter' => $filter,
            'startDate'     => $startDate,
            'endDate'       => $endDate,
            'chartLabels'   => json_encode($chartLabels),
            'chartData'     => json_encode($chartData),
        ];
    }

    // ---------------------------------------------------------------------
    // Construir exportación CSV en memoria (con BOM UTF-8 y sanitización OWASP)
    // ---------------------------------------------------------------------
    public function buildOrdersCsv(
        ?object $user,
        string $filter = 'month',
        ?string $startDate = null,
        ?string $endDate = null
    ): array {
        $dbStartDate = OrderCatalog::parseDisplayDate($startDate) ?? $startDate;
        $dbEndDate   = OrderCatalog::parseDisplayDate($endDate) ?? $endDate;
        $canViewAll  = $this->lifecycle->canViewAll($user);
        $userId      = isset($user->id) ? (int) $user->id : null;

        $builder = $this->db->table('ordenes')
            ->select('ordenes.*, users.username as tecnico')
            ->join('users', 'users.id = ordenes.ot_usr', 'left');

        if (!$canViewAll && $userId !== null) {
            $builder->where('ordenes.ot_usr', $userId);
        }

        $this->applyDateFilter($builder, $filter, $dbStartDate, $dbEndDate, 'ordenes.ot_fecha');

        $orders = $builder->orderBy('ordenes.ot_fecha', 'DESC')
            ->orderBy('ordenes.ot_id', 'DESC')
            ->get()
            ->getResultArray();

        $stream = fopen('php://temp', 'r+');
        fwrite($stream, "\xEF\xBB\xBF");

        fputcsv($stream, ['Fecha', 'Nº Orden', 'Tipo', 'Operadora', 'Cliente', 'Dirección', 'Técnico', 'Estado', 'Imputada'], ';', '"', '');

        foreach ($orders as $row) {
            fputcsv($stream, [
                OrderCatalog::formatDisplayDate($row['ot_fecha'] ?? null),
                $this->sanitizeCsvCell($row['ot_numero'] ?? ''),
                $this->sanitizeCsvCell($row['ot_tipo'] ?? ''),
                $this->sanitizeCsvCell($row['ot_operadora'] ?? ''),
                $this->sanitizeCsvCell($row['ot_cliente'] ?? ''),
                $this->sanitizeCsvCell($row['ot_direccion'] ?? ''),
                $this->sanitizeCsvCell($row['tecnico'] ?? 'N/A'),
                OrderCatalog::statusLabel($row['ot_estado'] ?? null),
                !empty($row['ot_imputada']) ? 'Sí' : 'No',
            ], ';', '"', '');
        }

        rewind($stream);
        $content = (string) stream_get_contents($stream);
        fclose($stream);

        return [
            'filename' => 'reporte_ordenes_' . date('Ymd_His') . '.csv',
            'content'  => $content,
        ];
    }

    // ---------------------------------------------------------------------
    // Contadores de alertas para la cabecera (sin SQL directo en vistas)
    // ---------------------------------------------------------------------
    public function getHeaderAlertCounts(?object $user): array
    {
        if ($user === null || !isset($user->id)) {
            return ['pending_imputations' => 0, 'pending_todos' => 0];
        }

        $imputationsBuilder = $this->db->table('ordenes')->where('ot_imputada', 0);
        if (!$this->lifecycle->canViewAll($user)) {
            $imputationsBuilder->where('ot_usr', (int) $user->id);
        }
        $pendingImputations = (int) $imputationsBuilder->countAllResults();

        $pendingTodos = 0;
        try {
            $pendingTodos = (int) $this->db->table('todos')
                ->where('todo_usr', (int) $user->id)
                ->countAllResults();
        } catch (\Throwable $e) {
            $pendingTodos = 0;
        }

        return [
            'pending_imputations' => $pendingImputations,
            'pending_todos'       => $pendingTodos,
        ];
    }

    protected function applyDateFilter(
        BaseBuilder $builder,
        string $filter,
        ?string $dbStartDate,
        ?string $dbEndDate,
        string $column
    ): void {
        if ($filter === 'day') {
            $builder->where($column, date('Y-m-d'));
        } elseif ($filter === 'month') {
            $builder->where("strftime('%Y-%m', {$column})", date('Y-m'));
        } elseif ($filter === 'year') {
            $builder->where("strftime('%Y', {$column})", date('Y'));
        } elseif ($filter === '12months') {
            $builder->where("{$column} >=", date('Y-m-d', strtotime('-12 months')));
        } elseif ($filter === 'custom' && $dbStartDate && $dbEndDate) {
            $builder->where("{$column} >=", $dbStartDate);
            $builder->where("{$column} <=", $dbEndDate);
        }
    }

    protected function sanitizeCsvCell($value): string
    {
        $str = (string) ($value ?? '');
        if ($str !== '' && in_array($str[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
            return "'" . $str;
        }

        return $str;
    }
}
