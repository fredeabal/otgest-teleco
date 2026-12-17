<?php

namespace App\Libraries;

use Dompdf\Dompdf;

/**
 * Renderizador PDF para Partes de Seguridad en Postes usando Dompdf.
 *
 * Soporta tanto la descarga de un parte individual (1 poste o lote único)
 * como la exportación combinada multipágina de todos los partes de una OT.
 */
class PoleReportPdfRenderer
{
    protected string $cssPath;

    public function __construct(?string $cssPath = null)
    {
        $this->cssPath = $cssPath ?? (defined('FCPATH') ? FCPATH . 'assets/css/pole-report-pdf.css' : 'public/assets/css/pole-report-pdf.css');
    }

    // ---------------------------------------------------------------------
    // Renderizar un único parte en PDF
    // ---------------------------------------------------------------------
    public function renderSingle(array $preparedReport): array
    {
        $report    = $preparedReport['report'];
        $actuation = preg_replace('/[^A-Za-z0-9\-_]/', '', (string) ($report['pr_actuation_number'] ?? ''));
        $poleNum   = preg_replace('/[^A-Za-z0-9\-_]/', '', (string) ($report['pr_pole_number'] ?? '1'));
        $base      = $actuation !== '' ? "Parte_Poste_{$actuation}_P{$poleNum}" : 'Parte_Poste_' . ($report['pr_id'] ?? date('Ymd'));

        return $this->renderBatch([$preparedReport], $base . '.pdf');
    }

    // ---------------------------------------------------------------------
    // Renderizar uno o varios partes en un único PDF multipágina
    // ---------------------------------------------------------------------
    public function renderBatch(array $preparedReports, string $filename = 'Partes_Postes.pdf'): array
    {
        $bodyHtml = view('pole_reports/pdf', [
            'items' => $preparedReports,
        ]);

        $css = is_file($this->cssPath) ? (string) file_get_contents($this->cssPath) : '';

        $fullHtml = '<!DOCTYPE html><html lang="es"><head><meta charset="utf-8">'
            . '<title>' . esc($filename) . '</title>'
            . '<style>' . $css . '</style>'
            . '</head><body>'
            . $bodyHtml
            . '</body></html>';

        $dompdf = new Dompdf([
            'isHtml5ParserEnabled' => true,
            'isRemoteEnabled'      => false,
        ]);

        $dompdf->loadHtml($fullHtml);
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();

        return [
            'bytes'    => (string) $dompdf->output(),
            'filename' => $filename,
        ];
    }
}
