<?php
use App\Libraries\OrderCatalog;
use App\Libraries\PoleReportCatalog;

$formAction = $isEdit
    ? site_url('pole-reports/update/' . $report['pr_id'])
    : site_url('pole-reports/store');

$poleType   = (string) old('pr_pole_type', $report['pr_pole_type'] ?? 'madera');
$poleStatus = (string) old('pr_pole_status', $report['pr_pole_status'] ?? 'BUENO');
$access     = (string) old('pr_access_method', $report['pr_access_method'] ?? 'ESCALERA_PATAS');
$weatherOk  = (string) old('pr_weather_ok', $report['pr_weather_ok'] ?? 'SI');

$dateDisplay = old('pr_date', OrderCatalog::formatDisplayDate($report['pr_date'] ?? date('Y-m-d')));

$oldWorkers  = old('workers');
$workersList = is_array($oldWorkers) ? $oldWorkers : $workers;
if (empty($workersList)) {
    $workersList = [[
        'name'              => $report['pr_signer_name'] ?? '',
        'dni'               => $report['pr_signer_dni'] ?? '',
        'code'              => '',
        'category'          => 'RP',
        'adequate_training' => 'SI',
        'knows_risks'       => 'SI',
        'is_rp'             => true,
    ]];
}

$wood   = is_array(old('wood')) ? array_merge($checklist['wood'], old('wood')) : $checklist['wood'];
$ladder = is_array(old('ladder')) ? array_merge($checklist['ladder'], old('ladder')) : $checklist['ladder'];
$epis   = is_array(old('epis')) ? old('epis') : ($checklist['epis'] ?? []);
$mep    = is_array(old('mep')) ? array_merge($checklist['mep'], old('mep')) : $checklist['mep'];

$savedMapUrl = !empty($report['pr_map_image_file'])
    ? base_url('uploads/pole_reports/maps/' . $report['pr_map_image_file'])
    : null;
$hasExistingMap = !empty($savedMapUrl) || !empty(old('map_data_json', $report['pr_map_data_json'] ?? ''));

// Resolver selección inicial de Recurso Preventivo y Compañeros a partir de los trabajadores
$selectedRpId         = null;
$selectedCompanionIds = [];
$findTechId           = static function (array $worker, array $techs): ?int {
    $wDni  = strtoupper(trim((string) ($worker['dni'] ?? '')));
    $wName = mb_strtolower(trim((string) ($worker['name'] ?? '')));
    foreach ($techs as $t) {
        $tDni  = strtoupper(trim((string) ($t['dni'] ?? '')));
        $tName = mb_strtolower(trim((string) ($t['name'] ?? '')));
        if ($wDni !== '' && $tDni !== '' && $wDni === $tDni) {
            return (int) $t['id'];
        }
        if ($wName !== '' && $tName !== '' && $wName === $tName) {
            return (int) $t['id'];
        }
    }
    return null;
};

foreach ($workersList as $w) {
    $tid = $findTechId($w, $technicians);
    if ($tid === null) {
        continue;
    }
    if (!empty($w['is_rp']) && $selectedRpId === null) {
        $selectedRpId = $tid;
    } elseif ($tid !== $selectedRpId) {
        $selectedCompanionIds[] = $tid;
    }
}
if ($selectedRpId === null && !$isEdit && auth()->user()) {
    $selectedRpId = (int) auth()->user()->id;
}
$selectedCompanionIds = array_values(array_unique(array_diff($selectedCompanionIds, [$selectedRpId])));
?>
<link rel="stylesheet" href="<?= base_url('assets/libs/leaflet/leaflet.css') ?>">

<!-- =====================================================================
     PARTE DE POSTES — FORMULARIO ULTRA-MÍNIMO PARA MÓVIL
     ===================================================================== -->
<div class="d-flex justify-content-between align-items-center gap-2 mb-3">
    <div class="min-w-0">
        <h5 class="mb-0 fw-semibold d-flex align-items-center flex-wrap gap-2">
            <span><?= $isEdit ? 'Editar parte · Poste ' . esc($report['pr_pole_number']) : 'Parte de postes' ?></span>
            <?php if (!empty($linkedOrder)): ?>
                <span class="badge bg-primary-subtle text-primary fs-2">OT <?= esc($linkedOrder['ot_numero']) ?></span>
            <?php endif; ?>
        </h5>
    </div>
    <a href="<?= !empty($linkedOrder) ? site_url('orders/edit/' . $linkedOrder['ot_id']) : site_url('orders') ?>" class="btn btn-sm btn-outline-primary flex-shrink-0">
        <i class="ti ti-arrow-left me-1" aria-hidden="true"></i>Volver
    </a>
</div>

<!-- Banner dinámico de alertas preventivas -->
<div id="pole-safety-banner" class="pole-safety-banner mb-3 d-none" role="alert" aria-live="polite">
    <div class="d-flex align-items-start gap-2">
        <i class="ti ti-alert-triangle fs-5 mt-1 flex-shrink-0" aria-hidden="true"></i>
        <div>
            <strong class="d-block mb-1">Aviso preventivo de seguridad</strong>
            <ul id="pole-safety-alerts-list" class="mb-0 ps-3 small"></ul>
        </div>
    </div>
</div>

<form id="pole-report-form" action="<?= $formAction ?>" method="POST" enctype="multipart/form-data" autocomplete="off">
    <?= csrf_field() ?>
    <input type="hidden" name="save_action" id="save_action" value="save">
    <input type="hidden" name="ot_id" value="<?= esc(old('ot_id', $report['ot_id'] ?? '')) ?>">
    <?php if (!empty($cloneFromId)): ?>
        <input type="hidden" name="clone_from_id" value="<?= (int) $cloneFromId ?>">
    <?php endif; ?>

    <!-- ===============================================================
         TARJETA PRINCIPAL: SOLO LO IMPRESCINDIBLE EN CAMPO
         =============================================================== -->
    <fieldset class="card pole-section-card mb-3">
        <legend class="visually-hidden">Datos esenciales del parte de postes</legend>
        <div class="card-body">
            <!-- Tipo de poste -->
            <div class="mb-3">
                <span class="form-label small fw-semibold d-block mb-1">Tipo de poste</span>
                <div class="pole-grid-3">
                    <?php foreach (PoleReportCatalog::POLE_TYPES as $tKey => $tLabel): ?>
                        <label class="pole-compact-pill" for="pole_type_<?= esc($tKey) ?>">
                            <input class="d-none" type="radio" id="pole_type_<?= esc($tKey) ?>" name="pr_pole_type" value="<?= esc($tKey) ?>" <?= $poleType === $tKey ? 'checked' : '' ?>>
                            <span><?= esc(str_replace('Poste de ', '', $tLabel)) ?></span>
                        </label>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- Estado del poste -->
            <div class="mb-3">
                <span class="form-label small fw-semibold d-block mb-1">Estado del poste</span>
                <div class="pole-grid-2">
                    <label class="pole-compact-pill pill-success" for="status_bueno">
                        <input class="d-none" type="radio" id="status_bueno" name="pr_pole_status" value="BUENO" <?= $poleStatus === 'BUENO' ? 'checked' : '' ?>>
                        <i class="ti ti-circle-check" aria-hidden="true"></i>
                        <span>Bueno / Apto</span>
                    </label>
                    <label class="pole-compact-pill pill-danger" for="status_malo">
                        <input class="d-none" type="radio" id="status_malo" name="pr_pole_status" value="MALO" <?= $poleStatus === 'MALO' ? 'checked' : '' ?>>
                        <i class="ti ti-ban" aria-hidden="true"></i>
                        <span>Defectuoso</span>
                    </label>
                </div>
            </div>

            <!-- Empresa, Nº Poste y Población -->
            <div class="row g-2 mb-3">
                <div class="col-8 col-md-5">
                    <label for="pr_company" class="form-label small fw-semibold mb-1">Empresa</label>
                    <input type="text" class="form-control" id="pr_company" name="pr_company" value="<?= old('pr_company', esc($report['pr_company'] ?? '')) ?>" enterkeyhint="next">
                </div>
                <div class="col-4 col-md-2">
                    <label for="pr_pole_number" class="form-label small fw-semibold mb-1">Nº Poste</label>
                    <input type="text" class="form-control" id="pr_pole_number" name="pr_pole_number" value="<?= old('pr_pole_number', esc($report['pr_pole_number'] ?? '1')) ?>" enterkeyhint="next">
                </div>
                <div class="col-12 col-md-5">
                    <label for="pr_town" class="form-label small fw-semibold mb-1">Población</label>
                    <input type="text" class="form-control" id="pr_town" name="pr_town" value="<?= old('pr_town', esc($report['pr_town'] ?? '')) ?>" enterkeyhint="done">
                </div>
            </div>

            <!-- Medio de acceso -->
            <div class="mb-3">
                <span class="form-label small fw-semibold d-block mb-1">Medio de acceso</span>
                <div class="pole-grid-access">
                    <label class="pole-compact-pill" for="access_pemp">
                        <input class="d-none" type="radio" id="access_pemp" name="pr_access_method" value="PEMP" <?= $access === 'PEMP' ? 'checked' : '' ?>>
                        <span>A/ PEMP</span>
                    </label>
                    <label class="pole-compact-pill" for="access_esc_patas">
                        <input class="d-none" type="radio" id="access_esc_patas" name="pr_access_method" value="ESCALERA_PATAS" <?= $access === 'ESCALERA_PATAS' ? 'checked' : '' ?>>
                        <span>B/ Escalera patas</span>
                    </label>
                    <label class="pole-compact-pill" for="access_esc">
                        <input class="d-none" type="radio" id="access_esc" name="pr_access_method" value="ESCALERA" <?= $access === 'ESCALERA' ? 'checked' : '' ?>>
                        <span>C/ Escalera</span>
                    </label>
                    <?php
                        $optDVal = match ($poleType) {
                            'hormigon' => 'ESTRIBOS',
                            'fibra'    => 'HERRAMIENTA_ESPECIAL',
                            default    => 'TREPADORES',
                        };
                        $isOptD = in_array($access, ['TREPADORES', 'ESTRIBOS', 'HERRAMIENTA_ESPECIAL'], true);
                    ?>
                    <label class="pole-compact-pill" for="access_method_d">
                        <input class="d-none" type="radio" id="access_method_d" name="pr_access_method" value="<?= esc($optDVal) ?>" <?= $isOptD ? 'checked' : '' ?>>
                        <span id="access_method_d_label">D/ Trepadores</span>
                    </label>
                </div>
            </div>

            <!-- Recurso Preventivo y Compañeros -->
            <div class="row g-2 pt-2 border-top">
                <div class="col-12 col-md-6">
                    <label for="rp_user_select" class="form-label small fw-semibold mb-1">Recurso Preventivo (RP)</label>
                    <select id="rp_user_select" class="form-select">
                        <option value="">Seleccionar RP...</option>
                        <?php foreach ($technicians as $tech): ?>
                            <option value="<?= (int) $tech['id'] ?>" <?= $selectedRpId === (int) $tech['id'] ? 'selected' : '' ?>>
                                <?= esc($tech['name']) ?><?= $tech['dni'] !== '' ? ' · ' . esc($tech['dni']) : '' ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-12 col-md-6">
                    <label for="companion_users_select" class="form-label small fw-semibold mb-1">Compañero (opcional)</label>
                    <?php $selectedCompanionId = $selectedCompanionIds[0] ?? null; ?>
                    <select id="companion_users_select" class="form-select">
                        <option value="">Sin compañero</option>
                        <?php foreach ($technicians as $tech): ?>
                            <option value="<?= (int) $tech['id'] ?>" <?= $selectedCompanionId === (int) $tech['id'] ? 'selected' : '' ?>>
                                <?= esc($tech['name']) ?><?= $tech['dni'] !== '' ? ' · ' . esc($tech['dni']) : '' ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
        </div>
    </fieldset>

    <!-- ===============================================================
         MAPA DE ACOMETIDA (OPCIONAL PLEGABLE)
         =============================================================== -->
    <details id="map-details" class="pole-details mb-3" <?= $hasExistingMap ? 'open' : '' ?>>
        <summary class="pole-details-summary">
            <span class="d-flex align-items-center gap-2 fw-semibold small text-primary">
                <i class="ti ti-map-2 fs-5" aria-hidden="true"></i>
                <span>Mapa de acometida (anexo PDF)</span>
            </span>
            <div class="d-flex align-items-center gap-2">
                <span class="badge bg-info-subtle text-info fs-2 fw-semibold pole-summary-badge"><?= $hasExistingMap ? 'Con mapa' : 'Opcional' ?></span>
                <i class="ti ti-chevron-down pole-details-chevron text-muted" aria-hidden="true"></i>
            </div>
        </summary>
        <div class="pole-details-body">
            <input type="hidden" id="map_data_json" name="map_data_json" value="<?= esc(old('map_data_json', $report['pr_map_data_json'] ?? '')) ?>">
            <input type="hidden" id="map_image_data" name="map_image_data" value="">
            <input type="hidden" id="clear_map_image" name="clear_map_image" value="0">

            <div class="pole-map-toolbar mb-2">
                <div class="pole-map-layer-wrap">
                    <select id="map-layer-select" class="form-select form-select-sm" aria-label="Capa del mapa">
                        <?php foreach (PoleReportCatalog::MAP_LAYERS as $layerKey => $layerLabel): ?>
                            <option value="<?= esc($layerKey) ?>"><?= esc($layerLabel) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <button type="button" id="btn-map-geocode" class="btn btn-sm btn-outline-primary">
                    <i class="ti ti-search me-1" aria-hidden="true"></i>Dirección
                </button>
                <button type="button" id="btn-map-gps" class="btn btn-sm btn-outline-primary">
                    <i class="ti ti-current-location me-1" aria-hidden="true"></i>GPS
                </button>
                <button type="button" id="btn-map-undo" class="btn btn-sm btn-outline-secondary" title="Deshacer último" aria-label="Deshacer último">
                    <i class="ti ti-arrow-back-up" aria-hidden="true"></i>
                </button>
                <button type="button" id="btn-map-clear" class="btn btn-sm btn-outline-danger" title="Limpiar mapa" aria-label="Limpiar mapa">
                    <i class="ti ti-trash" aria-hidden="true"></i>
                </button>
            </div>

            <div class="pole-grid-3 mb-2">
                <button type="button" class="btn btn-sm btn-outline-primary pole-map-tool-btn active" data-map-tool="pan">
                    <i class="ti ti-hand-move me-1" aria-hidden="true"></i>Mover
                </button>
                <button type="button" class="btn btn-sm btn-outline-primary pole-map-tool-btn" data-map-tool="pole">
                    <i class="ti ti-map-pin me-1" aria-hidden="true"></i>Poste
                </button>
                <button type="button" class="btn btn-sm btn-outline-primary pole-map-tool-btn" data-map-tool="route">
                    <i class="ti ti-route me-1" aria-hidden="true"></i>Acometida
                </button>
            </div>

            <div id="pole-map-canvas" class="pole-map-canvas mb-2" role="region" aria-label="Mapa de recorrido de acometida"></div>

            <div class="pole-map-stats mb-2" aria-live="polite">
                <div class="d-flex flex-wrap gap-3 small">
                    <span>Distancia: <strong id="map-distance-label">0 m</strong></span>
                    <span>Postes: <strong id="map-points-label">0</strong></span>
                </div>
                <span id="map-status-label" class="small text-muted">Se adjunta automáticamente al PDF.</span>
            </div>

            <div class="row g-2 align-items-start">
                <div class="col-md-6">
                    <div id="map-snapshot-preview-wrapper" class="mb-2 <?= $savedMapUrl ? '' : 'd-none' ?>">
                        <img id="map-snapshot-preview" src="<?= $savedMapUrl ? esc($savedMapUrl) : '' ?>" alt="Vista previa del mapa" class="pole-map-preview-img">
                    </div>
                    <label for="map_image_upload" class="btn btn-primary btn-sm">
                        <i class="ti ti-upload me-1" aria-hidden="true"></i>Subir captura manual
                    </label>
                    <input type="file" id="map_image_upload" name="map_image_upload" class="d-none" accept="image/png,image/jpeg,image/webp">
                </div>
                <div class="col-md-6">
                    <label for="pr_map_notes" class="form-label small fw-semibold mb-1">Notas del recorrido</label>
                    <textarea class="form-control" id="pr_map_notes" name="pr_map_notes" rows="2"><?= old('pr_map_notes', esc($report['pr_map_notes'] ?? '')) ?></textarea>
                </div>
            </div>
        </div>
    </details>

    <!-- ===============================================================
         AJUSTES AVANZADOS Y CHECKS (PLEGADO POR DEFECTO — TODO CONFORME)
         =============================================================== -->
    <details id="advanced-details" class="pole-details mb-3">
        <summary class="pole-details-summary">
            <span class="d-flex align-items-center gap-2 fw-semibold small">
                <i class="ti ti-adjustments-horizontal fs-5 text-primary" aria-hidden="true"></i>
                <span>Ajustes y checks de seguridad</span>
            </span>
            <div class="d-flex align-items-center gap-2">
                <span id="badge-all-checks" class="badge bg-success-subtle text-success fs-2 fw-semibold pole-summary-badge">Todo conforme</span>
                <i class="ti ti-chevron-down pole-details-chevron text-muted" aria-hidden="true"></i>
            </div>
        </summary>
        <div class="pole-details-body">
            <!-- Datos complementarios (precargados desde la OT) -->
            <h6 class="small fw-semibold text-primary mb-2">Datos complementarios</h6>
            <div class="row g-2 align-items-end mb-3">
                <div class="col-12 col-md-5">
                    <label for="pr_address" class="form-label small fw-semibold mb-1">Dirección</label>
                    <input type="text" class="form-control" id="pr_address" name="pr_address" value="<?= old('pr_address', esc($report['pr_address'] ?? '')) ?>" autocomplete="street-address">
                </div>
                <div class="col-6 col-md-4">
                    <label for="pr_actuation_number" class="form-label small fw-semibold mb-1">Nº Actuación / OT</label>
                    <input type="text" inputmode="numeric" class="form-control" id="pr_actuation_number" name="pr_actuation_number" value="<?= old('pr_actuation_number', esc($report['pr_actuation_number'] ?? '')) ?>">
                </div>
                <div class="col-6 col-md-3">
                    <label for="pr_work_description" class="form-label small fw-semibold mb-1">Trabajo</label>
                    <input type="text" class="form-control" id="pr_work_description" name="pr_work_description" value="<?= old('pr_work_description', esc($report['pr_work_description'] ?? 'Instalación')) ?>">
                </div>
                <div class="col-6 col-md-3">
                    <label for="pr_date" class="form-label small fw-semibold mb-1">Fecha</label>
                    <input type="text" inputmode="numeric" class="form-control pole-datepicker" id="pr_date" name="pr_date" value="<?= esc($dateDisplay) ?>">
                </div>
                <div class="col-6 col-md-3">
                    <label for="pr_time" class="form-label small fw-semibold mb-1">Hora</label>
                    <input type="text" inputmode="numeric" class="form-control" id="pr_time" name="pr_time" value="<?= old('pr_time', esc($report['pr_time'] ?? date('H:i'))) ?>">
                </div>
                <div class="col-6 col-md-3">
                    <label for="pr_operator" class="form-label small fw-semibold mb-1">Operadora</label>
                    <select class="form-select" id="pr_operator" name="pr_operator">
                        <option value="">Genérica</option>
                        <?php $selOp = strtoupper((string) old('pr_operator', $report['pr_operator'] ?? '')); ?>
                        <?php foreach (OrderCatalog::operators() as $op): ?>
                            <option value="<?= esc($op) ?>" <?= $selOp === $op ? 'selected' : '' ?>><?= esc($op) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-6 col-md-3">
                    <label for="pr_unit" class="form-label small fw-semibold mb-1">Unidad (PE, I+M)</label>
                    <input type="text" class="form-control" id="pr_unit" name="pr_unit" value="<?= old('pr_unit', esc($report['pr_unit'] ?? 'I+M')) ?>">
                </div>
                <div class="col-6 col-md-3">
                    <label for="pr_line_number" class="form-label small fw-semibold mb-1">Nº Línea</label>
                    <input type="text" class="form-control" id="pr_line_number" name="pr_line_number" value="<?= old('pr_line_number', esc($report['pr_line_number'] ?? '')) ?>">
                </div>
                <div class="col-6 col-md-3">
                    <label for="pr_province" class="form-label small fw-semibold mb-1">Provincia</label>
                    <input type="text" class="form-control" id="pr_province" name="pr_province" value="<?= old('pr_province', esc($report['pr_province'] ?? '')) ?>">
                </div>
                <div class="col-6 col-md-3">
                    <label for="pr_central" class="form-label small fw-semibold mb-1">Central</label>
                    <input type="text" class="form-control" id="pr_central" name="pr_central" value="<?= old('pr_central', esc($report['pr_central'] ?? '')) ?>">
                </div>
                <div class="col-6 col-md-3">
                    <label for="pr_work_height" class="form-label small fw-semibold mb-1">Altura aprox.</label>
                    <input type="text" class="form-control" id="pr_work_height" name="pr_work_height" value="<?= old('pr_work_height', esc($report['pr_work_height'] ?? '')) ?>">
                </div>
                <div class="col-12">
                    <div class="d-flex align-items-center justify-content-between pt-1">
                        <span class="small fw-semibold">Climatología adecuada</span>
                        <div class="pole-segmented">
                            <label><input class="d-none" type="radio" name="pr_weather_ok" value="SI" <?= $weatherOk === 'SI' ? 'checked' : '' ?>>SÍ</label>
                            <label class="seg-no"><input class="d-none" type="radio" name="pr_weather_ok" value="NO" <?= $weatherOk === 'NO' ? 'checked' : '' ?>>NO</label>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Justificación del medio de acceso -->
            <div class="mb-3">
                <label for="pr_access_justification" class="form-label small fw-semibold mb-1">Justificación del medio de acceso</label>
                <div class="d-flex flex-wrap gap-1 mb-2">
                    <button type="button" class="pole-quick-chip" data-justify-text="Acceso inaccesible para camión PEMP por estrechez/pendiente; se utiliza escalera con patas estabilizadoras.">+ Sin acceso PEMP</button>
                    <button type="button" class="pole-quick-chip" data-justify-text="Zona rural sin acceso rodado para PEMP; se accede con escalera estabilizada y línea de vida.">+ Zona rural</button>
                    <button type="button" class="pole-quick-chip" data-justify-text="Trabajo realizado con PEMP cumpliendo orden prioritario.">+ Con PEMP</button>
                </div>
                <textarea class="form-control" id="pr_access_justification" name="pr_access_justification" rows="2"><?= old('pr_access_justification', esc($report['pr_access_justification'] ?? '')) ?></textarea>
            </div>

            <!-- Comprobaciones poste de madera -->
            <div id="wood-checks-section" class="mb-3">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <h6 class="small fw-semibold text-primary mb-0">Comprobación poste de madera (1–6)</h6>
                    <span id="badge-wood-summary" class="badge bg-success-subtle text-success fs-2 fw-semibold">Todo conforme</span>
                </div>
                <div class="border rounded-2">
                    <div class="pole-ladder-row">
                        <div class="pole-ladder-text small"><strong>1.</strong> Cable, tirante de riostra, soportes, herrajes y tubos correctos.</div>
                        <div class="pole-segmented">
                            <label><input class="d-none" type="radio" name="wood[check_1_riostra]" value="1" <?= !empty($wood['check_1_riostra']) ? 'checked' : '' ?>>SÍ</label>
                            <label class="seg-no"><input class="d-none" type="radio" name="wood[check_1_riostra]" value="0" <?= empty($wood['check_1_riostra']) ? 'checked' : '' ?>>NO</label>
                        </div>
                    </div>
                    <div class="pole-ladder-row">
                        <div class="pole-ladder-text small"><strong>2.</strong> Longitud enterrada conforme (botón / placa de fábrica).</div>
                        <div class="pole-segmented">
                            <label><input class="d-none" type="radio" name="wood[check_2_buried]" value="SI" <?= ($wood['check_2_buried'] ?? 'SI') === 'SI' ? 'checked' : '' ?>>SÍ</label>
                            <label class="seg-no"><input class="d-none" type="radio" name="wood[check_2_buried]" value="NO" <?= ($wood['check_2_buried'] ?? 'SI') === 'NO' ? 'checked' : '' ?>>NO</label>
                        </div>
                    </div>
                    <div class="pole-ladder-row">
                        <div class="pole-ladder-text small"><strong>3.</strong> Limpieza de base (~3 cm) e inspección visual conforme.</div>
                        <div class="pole-segmented">
                            <label><input class="d-none" type="radio" name="wood[check_3_visual]" value="SI" <?= ($wood['check_3_visual'] ?? 'SI') === 'SI' ? 'checked' : '' ?>>SÍ</label>
                            <label class="seg-no"><input class="d-none" type="radio" name="wood[check_3_visual]" value="NO" <?= ($wood['check_3_visual'] ?? 'SI') === 'NO' ? 'checked' : '' ?>>NO</label>
                        </div>
                    </div>
                    <div class="pole-ladder-row">
                        <div class="pole-ladder-text small"><strong>4.</strong> Al empujar perpendicular a la línea, ¿está firme?</div>
                        <div class="pole-segmented">
                            <label><input class="d-none" type="radio" name="wood[check_4_push]" value="buen_estado" <?= ($wood['check_4_push'] ?? 'buen_estado') === 'buen_estado' ? 'checked' : '' ?>>SÍ</label>
                            <label class="seg-no"><input class="d-none" type="radio" name="wood[check_4_push]" value="deficiente" <?= ($wood['check_4_push'] ?? 'buen_estado') === 'deficiente' ? 'checked' : '' ?>>NO</label>
                        </div>
                    </div>
                    <div class="pole-ladder-row">
                        <div class="pole-ladder-text small"><strong>5.</strong> Al golpear con martillo (~2 m), ¿sonido claro/musical?</div>
                        <div class="pole-segmented">
                            <label><input class="d-none" type="radio" name="wood[check_5_hammer]" value="buen_estado" <?= ($wood['check_5_hammer'] ?? 'buen_estado') === 'buen_estado' ? 'checked' : '' ?>>SÍ</label>
                            <label class="seg-no"><input class="d-none" type="radio" name="wood[check_5_hammer]" value="deficiente" <?= ($wood['check_5_hammer'] ?? 'buen_estado') === 'deficiente' ? 'checked' : '' ?>>NO</label>
                        </div>
                    </div>
                    <div class="pole-ladder-row">
                        <div class="pole-ladder-text small"><strong>6.</strong> Herramienta punzante en la base, ¿opone resistencia?</div>
                        <div class="pole-segmented">
                            <label><input class="d-none" type="radio" name="wood[check_6_punch]" value="buen_estado" <?= ($wood['check_6_punch'] ?? 'buen_estado') === 'buen_estado' ? 'checked' : '' ?>>SÍ</label>
                            <label class="seg-no"><input class="d-none" type="radio" name="wood[check_6_punch]" value="deficiente" <?= ($wood['check_6_punch'] ?? 'buen_estado') === 'deficiente' ? 'checked' : '' ?>>NO</label>
                        </div>
                    </div>
                    <div class="pole-ladder-row">
                        <div class="pole-ladder-text small">¿Cambian las condiciones del poste durante el trabajo?</div>
                        <div class="pole-segmented">
                            <label class="seg-no"><input class="d-none" type="radio" name="wood[conditions_changed]" value="SI" <?= ($wood['conditions_changed'] ?? 'NO') === 'SI' ? 'checked' : '' ?>>SÍ</label>
                            <label><input class="d-none" type="radio" name="wood[conditions_changed]" value="NO" <?= ($wood['conditions_changed'] ?? 'NO') === 'NO' ? 'checked' : '' ?>>NO</label>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Check escalera -->
            <div id="ladder-details" class="mb-3">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <h6 class="small fw-semibold text-primary mb-0">Check trabajos seguros con escalera (a–g)</h6>
                    <span id="badge-ladder-summary" class="badge bg-success-subtle text-success fs-2 fw-semibold">7/7 OK</span>
                </div>
                <div class="border rounded-2 mb-2">
                    <?php foreach (PoleReportCatalog::LADDER_CHECKS as $lKey => $lText):
                        $lVal = $ladder[$lKey] ?? 'SI';
                    ?>
                        <div class="pole-ladder-row">
                            <div class="pole-ladder-text small"><strong><?= esc($lKey) ?>)</strong> <?= esc($lText) ?></div>
                            <div class="pole-segmented">
                                <label><input class="d-none" type="radio" name="ladder[<?= esc($lKey) ?>]" value="SI" <?= $lVal === 'SI' ? 'checked' : '' ?>>SÍ</label>
                                <label class="seg-no"><input class="d-none" type="radio" name="ladder[<?= esc($lKey) ?>]" value="NO" <?= $lVal === 'NO' ? 'checked' : '' ?>>NO</label>
                                <label class="seg-na"><input class="d-none" type="radio" name="ladder[<?= esc($lKey) ?>]" value="NA" <?= $lVal === 'NA' ? 'checked' : '' ?>>N/A</label>
                            </div>
                        </div>
                    <?php endforeach; ?>
                    <div class="pole-ladder-row">
                        <div class="pole-ladder-text small fw-semibold">¿Uso seguro de escalera?</div>
                        <div class="pole-segmented">
                            <label><input class="d-none" type="radio" name="ladder[safe]" value="SI" <?= ($ladder['safe'] ?? 'SI') === 'SI' ? 'checked' : '' ?>>SÍ</label>
                            <label class="seg-no"><input class="d-none" type="radio" name="ladder[safe]" value="NO" <?= ($ladder['safe'] ?? 'SI') === 'NO' ? 'checked' : '' ?>>NO</label>
                        </div>
                    </div>
                </div>
                <label for="ladder_observations" class="form-label small fw-semibold mb-1">Observaciones escalera</label>
                <input type="text" class="form-control" id="ladder_observations" name="ladder[observations]" value="<?= esc($ladder['observations'] ?? '') ?>">
            </div>

            <!-- EPIs y MEP -->
            <div class="mb-3">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <h6 class="small fw-semibold text-primary mb-0">EPIs y medidas MEP</h6>
                    <span id="badge-epis-summary" class="badge bg-primary-subtle text-primary fs-2 fw-semibold"><?= count($epis) ?> EPIs · MEP OK</span>
                </div>
                <div class="pole-epi-grid mb-2">
                    <?php foreach (PoleReportCatalog::EPIS as $eKey => $eLabel): ?>
                        <label class="pole-epi-item" for="epi_<?= esc($eKey) ?>">
                            <input class="form-check-input m-0 flex-shrink-0" type="checkbox" id="epi_<?= esc($eKey) ?>" name="epis[]" value="<?= esc($eKey) ?>" <?= in_array($eKey, $epis, true) ? 'checked' : '' ?>>
                            <span class="small"><?= esc($eLabel) ?></span>
                        </label>
                    <?php endforeach; ?>
                </div>
                <div class="mb-2">
                    <label for="epis_other" class="form-label small fw-semibold mb-1">Otros EPIs</label>
                    <input type="text" class="form-control" id="epis_other" name="epis_other" value="<?= old('epis_other', esc($checklist['epis_other'] ?? '')) ?>">
                </div>
                <div class="border rounded-2 mb-2">
                    <div class="pole-ladder-row">
                        <div class="pole-ladder-text small">Se conocen y cumplen las medidas de prevención (MEP).</div>
                        <div class="pole-segmented">
                            <label><input class="d-none" type="radio" name="mep[mep_known]" value="SI" <?= ($mep['mep_known'] ?? 'SI') === 'SI' ? 'checked' : '' ?>>SÍ</label>
                            <label class="seg-no"><input class="d-none" type="radio" name="mep[mep_known]" value="NO" <?= ($mep['mep_known'] ?? 'SI') === 'NO' ? 'checked' : '' ?>>NO</label>
                        </div>
                    </div>
                    <div class="pole-ladder-row">
                        <div class="pole-ladder-text small">Medidas adoptadas ante descompensación de tensiones.</div>
                        <div class="pole-segmented">
                            <label><input class="d-none" type="radio" name="mep[tension_measures]" value="SI" <?= ($mep['tension_measures'] ?? 'SI') === 'SI' ? 'checked' : '' ?>>SÍ</label>
                            <label class="seg-no"><input class="d-none" type="radio" name="mep[tension_measures]" value="NO" <?= ($mep['tension_measures'] ?? 'SI') === 'NO' ? 'checked' : '' ?>>NO</label>
                        </div>
                    </div>
                    <div class="pole-ladder-row">
                        <div class="pole-ladder-text small">Equipos de protección adecuados para el trabajo.</div>
                        <div class="pole-segmented">
                            <label><input class="d-none" type="radio" name="mep[ppe_adequate]" value="SI" <?= ($mep['ppe_adequate'] ?? 'SI') === 'SI' ? 'checked' : '' ?>>SÍ</label>
                            <label class="seg-no"><input class="d-none" type="radio" name="mep[ppe_adequate]" value="NO" <?= ($mep['ppe_adequate'] ?? 'SI') === 'NO' ? 'checked' : '' ?>>NO</label>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Trabajadores (edición detallada / manual) -->
            <div class="mb-3">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <h6 class="small fw-semibold text-primary mb-0">Detalle de trabajadores</h6>
                    <button type="button" id="btn-add-worker" class="btn btn-sm btn-outline-primary py-0 px-2">
                        <i class="ti ti-plus me-1" aria-hidden="true"></i>Manual
                    </button>
                </div>
                <div id="workers-container">
                    <?php foreach ($workersList as $idx => $w):
                        $matchedId = $findTechId($w, $technicians);
                    ?>
                        <div class="pole-worker-row mb-2" <?= $matchedId !== null ? 'data-auto-worker="1"' : '' ?>>
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <span class="small fw-semibold text-primary">Trabajador #<?= $idx + 1 ?></span>
                                <button type="button" class="btn btn-sm btn-outline-danger py-0 px-2 btn-remove-worker" aria-label="Quitar trabajador">
                                    <i class="ti ti-trash" aria-hidden="true"></i>
                                </button>
                            </div>
                            <div class="row g-2">
                                <div class="col-12 col-md-5">
                                    <label class="form-label small fw-semibold mb-1" for="w_name_<?= $idx ?>">Nombre y apellidos</label>
                                    <input type="text" class="form-control" id="w_name_<?= $idx ?>" name="workers[<?= $idx ?>][name]" value="<?= esc($w['name'] ?? '') ?>">
                                </div>
                                <div class="col-6 col-md-3">
                                    <label class="form-label small fw-semibold mb-1" for="w_dni_<?= $idx ?>">DNI / NIF</label>
                                    <input type="text" class="form-control text-uppercase" id="w_dni_<?= $idx ?>" name="workers[<?= $idx ?>][dni]" value="<?= esc($w['dni'] ?? '') ?>" autocapitalize="characters" spellcheck="false">
                                </div>
                                <div class="col-6 col-md-2">
                                    <label class="form-label small fw-semibold mb-1" for="w_code_<?= $idx ?>">Código</label>
                                    <input type="text" class="form-control" id="w_code_<?= $idx ?>" name="workers[<?= $idx ?>][code]" value="<?= esc($w['code'] ?? '') ?>">
                                </div>
                                <div class="col-12 col-md-2">
                                    <label class="form-label small fw-semibold mb-1" for="w_cat_<?= $idx ?>">Categoría</label>
                                    <input type="text" class="form-control" id="w_cat_<?= $idx ?>" name="workers[<?= $idx ?>][category]" value="<?= esc($w['category'] ?? 'I+M') ?>">
                                </div>
                            </div>
                            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 pt-2 mt-2 border-top">
                                <div class="d-flex align-items-center gap-2">
                                    <span class="small text-muted">Formación</span>
                                    <div class="pole-segmented">
                                        <label><input class="d-none" type="radio" name="workers[<?= $idx ?>][adequate_training]" value="SI" <?= ($w['adequate_training'] ?? 'SI') === 'SI' ? 'checked' : '' ?>>SÍ</label>
                                        <label class="seg-no"><input class="d-none" type="radio" name="workers[<?= $idx ?>][adequate_training]" value="NO" <?= ($w['adequate_training'] ?? 'SI') === 'NO' ? 'checked' : '' ?>>NO</label>
                                    </div>
                                </div>
                                <div class="d-flex align-items-center gap-2">
                                    <span class="small text-muted">Riesgos</span>
                                    <div class="pole-segmented">
                                        <label><input class="d-none" type="radio" name="workers[<?= $idx ?>][knows_risks]" value="SI" <?= ($w['knows_risks'] ?? 'SI') === 'SI' ? 'checked' : '' ?>>SÍ</label>
                                        <label class="seg-no"><input class="d-none" type="radio" name="workers[<?= $idx ?>][knows_risks]" value="NO" <?= ($w['knows_risks'] ?? 'SI') === 'NO' ? 'checked' : '' ?>>NO</label>
                                    </div>
                                </div>
                                <div class="form-check form-switch mb-0">
                                    <input class="form-check-input" type="checkbox" role="switch" id="w_rp_<?= $idx ?>" name="workers[<?= $idx ?>][is_rp]" value="1" <?= !empty($w['is_rp']) ? 'checked' : '' ?>>
                                    <label class="form-check-label small fw-semibold" for="w_rp_<?= $idx ?>">Es RP</label>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- Observaciones, Emergencias y Datos RP -->
            <h6 class="small fw-semibold text-primary mb-2">Observaciones, emergencias y pie del parte</h6>
            <div class="row g-2 mb-3">
                <div class="col-12">
                    <label for="pr_observations" class="form-label small fw-semibold mb-1">Observaciones generales</label>
                    <textarea class="form-control" id="pr_observations" name="pr_observations" rows="2"><?= old('pr_observations', esc($report['pr_observations'] ?? '')) ?></textarea>
                </div>
                <div class="col-8 col-md-8">
                    <label for="pr_emergency_service" class="form-label small fw-semibold mb-1">Servicio de emergencias</label>
                    <input type="text" class="form-control" id="pr_emergency_service" name="pr_emergency_service" value="<?= old('pr_emergency_service', esc($report['pr_emergency_service'] ?? 'Servicio de Ambulancias / Emergencias')) ?>">
                </div>
                <div class="col-4 col-md-4">
                    <label for="pr_emergency_phone" class="form-label small fw-semibold mb-1">Teléfono</label>
                    <input type="tel" class="form-control" id="pr_emergency_phone" name="pr_emergency_phone" value="<?= old('pr_emergency_phone', esc($report['pr_emergency_phone'] ?? '112')) ?>">
                </div>
                <div class="col-12 col-md-5">
                    <label for="pr_signer_name" class="form-label small fw-semibold mb-1">Nombre RP (pie de parte)</label>
                    <input type="text" class="form-control" id="pr_signer_name" name="pr_signer_name" value="<?= old('pr_signer_name', esc($report['pr_signer_name'] ?? '')) ?>">
                </div>
                <div class="col-6 col-md-3">
                    <label for="pr_signer_dni" class="form-label small fw-semibold mb-1">DNI / NIF</label>
                    <input type="text" class="form-control text-uppercase" id="pr_signer_dni" name="pr_signer_dni" value="<?= old('pr_signer_dni', esc($report['pr_signer_dni'] ?? '')) ?>" autocapitalize="characters" spellcheck="false">
                </div>
                <div class="col-6 col-md-4">
                    <label for="pr_sign_place" class="form-label small fw-semibold mb-1">Lugar</label>
                    <input type="text" class="form-control" id="pr_sign_place" name="pr_sign_place" value="<?= old('pr_sign_place', esc($report['pr_sign_place'] ?? '')) ?>">
                </div>
            </div>

            <div class="form-check form-switch">
                <input class="form-check-input switch-custom-size" type="checkbox" role="switch" id="pr_include_instructions" name="pr_include_instructions" value="1" <?= old('pr_include_instructions', $report['pr_include_instructions'] ?? 1) ? 'checked' : '' ?>>
                <label class="form-check-label small fw-semibold ms-2" for="pr_include_instructions">
                    Incluir reverso de medidas preventivas (pág. 2) en el PDF
                </label>
            </div>
        </div>
    </details>

    <!-- ACCIONES FINALES DEL PARTE -->
    <div class="pole-form-actions mb-4">
        <div class="pole-form-actions-grid d-md-flex align-items-center justify-content-center gap-2">
            <a href="<?= !empty($linkedOrder) ? site_url('orders/edit/' . $linkedOrder['ot_id']) : site_url('orders') ?>" class="btn btn-sm btn-dark px-3 d-inline-flex align-items-center justify-content-center gap-1">
                <i class="ti ti-x" aria-hidden="true"></i>
                <span>Cancelar</span>
            </a>
            <?php if ($isEdit): ?>
                <button type="submit" form="delete-pole-report-form" class="btn btn-sm btn-danger px-3 d-inline-flex align-items-center justify-content-center gap-1">
                    <i class="ti ti-trash" aria-hidden="true"></i>
                    <span>Eliminar</span>
                </button>
            <?php endif; ?>
            <button type="submit" class="btn btn-sm btn-outline-primary px-3 d-inline-flex align-items-center justify-content-center gap-1" data-save-action="save_and_next">
                <i class="ti ti-copy" aria-hidden="true"></i>
                <span>Guardar y +1 poste</span>
            </button>
            <button type="submit" class="btn btn-sm btn-primary px-4 pole-btn-primary-full d-inline-flex align-items-center justify-content-center gap-1" data-save-action="save">
                <i class="ti ti-device-floppy" aria-hidden="true"></i>
                <span><?= $isEdit ? 'Guardar cambios' : 'Guardar parte' ?></span>
            </button>
        </div>
    </div>
</form>

<?php if ($isEdit): ?>
<form id="delete-pole-report-form" action="<?= site_url('pole-reports/delete/' . $report['pr_id']) ?>" method="POST" class="d-none" data-confirm="¿Eliminar este parte de postes permanentemente?">
    <?= csrf_field() ?>
</form>
<?php endif; ?>

<script src="<?= base_url('assets/libs/leaflet/leaflet.js') ?>"></script>
<script>
    window.POLE_REPORT_CONFIG = {
        tileBaseUrl: <?= json_encode(site_url('pole-reports/map-tile'), JSON_UNESCAPED_SLASHES) ?>,
        geocodeUrl: <?= json_encode(site_url('pole-reports/geocode'), JSON_UNESCAPED_SLASHES) ?>,
        technicians: <?= json_encode($technicians, JSON_UNESCAPED_UNICODE) ?>
    };
</script>
<script src="<?= base_url('assets/js/pole-report-editor.js') ?>?v=<?= filemtime(FCPATH . 'assets/js/pole-report-editor.js') ?>"></script>
