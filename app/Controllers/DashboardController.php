<?php

namespace App\Controllers;

use App\Libraries\OrderAnalytics;

class DashboardController extends BaseController
{
    protected OrderAnalytics $analytics;

    public function __construct()
    {
        $this->analytics = new OrderAnalytics();
    }

    // ---------------------------------------------------------------------
    // Mostrar panel principal con métricas y gráfico
    // ---------------------------------------------------------------------
    public function index()
    {
        $filter    = (string) ($this->request->getGet('filter') ?? 'month');
        $startDate = $this->request->getGet('start_date');
        $endDate   = $this->request->getGet('end_date');

        $data = $this->analytics->getDashboardData(
            auth()->user(),
            $filter,
            $startDate !== null ? (string) $startDate : null,
            $endDate !== null ? (string) $endDate : null
        );

        echo view('template/header', $data);
        echo view('dashboards/index', $data);
        echo view('template/footer');
    }

    // ---------------------------------------------------------------------
    // Exportar datos a CSV (sin exit() para mantener testabilidad)
    // ---------------------------------------------------------------------
    public function export()
    {
        $filter    = (string) ($this->request->getGet('filter') ?? 'month');
        $startDate = $this->request->getGet('start_date');
        $endDate   = $this->request->getGet('end_date');

        $csv = $this->analytics->buildOrdersCsv(
            auth()->user(),
            $filter,
            $startDate !== null ? (string) $startDate : null,
            $endDate !== null ? (string) $endDate : null
        );

        return $this->response
            ->setHeader('Content-Type', 'text/csv; charset=utf-8')
            ->setHeader('Content-Disposition', 'attachment; filename="' . $csv['filename'] . '"')
            ->setBody($csv['content']);
    }
}
