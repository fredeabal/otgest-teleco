<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Parte de Seguridad en Postes</title>
</head>
<body>
    <h2>Parte de Seguridad para Trabajos en Postes</h2>
    <p>Se adjunta el parte de seguridad en formato PDF correspondiente a los siguientes datos:</p>
    <ul>
        <li><strong>Empresa:</strong> <?= esc($report['pr_company'] ?? '') ?></li>
        <?php if (!empty($report['pr_actuation_number'])): ?>
            <li><strong>Nº Actuación / OT:</strong> <?= esc($report['pr_actuation_number']) ?></li>
        <?php endif; ?>
        <li><strong>Poste Nº:</strong> <?= esc($report['pr_pole_number'] ?? '1') ?> (<?= esc(\App\Libraries\PoleReportCatalog::poleTypeLabel((string) ($report['pr_pole_type'] ?? 'madera'))) ?>)</li>
        <li><strong>Dirección:</strong> <?= esc($report['pr_address'] ?? '') ?><?= !empty($report['pr_town']) ? ' — ' . esc($report['pr_town']) : '' ?></li>
        <li><strong>Fecha:</strong> <?= esc(\App\Libraries\OrderCatalog::formatDisplayDate($report['pr_date'] ?? null)) ?></li>
        <li><strong>Estado del poste:</strong> <?= esc(\App\Libraries\PoleReportCatalog::poleStatusInfo((string) ($report['pr_pole_status'] ?? 'BUENO'))['label']) ?></li>
    </ul>
    <p>Documento enviado desde OtGest.</p>
</body>
</html>
