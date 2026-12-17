<?php
use App\Libraries\OrderCatalog;
use App\Libraries\PoleReportCatalog;

$chk = static function (bool $checked): string {
    return $checked
        ? '<span class="chk chk-on">X</span>'
        : '<span class="chk">&nbsp;</span>';
};
?>
<?php foreach ($items as $itemIndex => $item):
    $report       = $item['report'];
    $workers      = $item['workers'];
    $checklist    = $item['checklist'];
    $mapData      = $item['mapData'];
    $safetyAlerts = $item['safetyAlerts'];
    $sigUri       = $item['signatureDataUri'];
    $mapUri       = $item['mapImageDataUri'];
    $opLogoUri    = $item['operatorLogoDataUri'];

    $wood      = $checklist['wood'] ?? [];
    $ladder    = $checklist['ladder'] ?? [];
    $episSel   = $checklist['epis'] ?? [];
    $episOther = $checklist['epis_other'] ?? '';
    $mep       = $checklist['mep'] ?? [];

    $poleType   = (string) ($report['pr_pole_type'] ?? 'madera');
    $poleStatus = (string) ($report['pr_pole_status'] ?? 'BUENO');
    $method     = (string) ($report['pr_access_method'] ?? 'ESCALERA_PATAS');
    $hasMap     = !empty($mapUri) || !empty($mapData['points']) || !empty($mapData['route']);
    $hasReverse = !empty($report['pr_include_instructions']);

    $totalPages = 1 + ($hasReverse ? 1 : 0) + ($hasMap ? 1 : 0);

    $dateFormatted = OrderCatalog::formatDisplayDate($report['pr_date'] ?? null);
    $tsDate        = !empty($report['pr_date']) ? strtotime((string) $report['pr_date']) : time();
    $dayNum        = date('d', $tsDate);
    $monthName     = strtolower(OrderCatalog::monthName(date('m', $tsDate)));
    $yearNum       = date('Y', $tsDate);
?>
<div class="<?= $itemIndex > 0 ? 'page-break' : '' ?>">
    <!-- CABECERA DEL PARTE -->
    <table class="report-header">
        <tr>
            <td class="header-brand">
                <?php if (!empty($opLogoUri)): ?>
                    <img src="<?= $opLogoUri ?>" alt="<?= esc($report['pr_operator'] ?? '') ?>" class="operator-logo"><br>
                <?php endif; ?>
                <div class="brand-company"><?= esc($report['pr_company'] ?: 'Empresa') ?></div>
                <?php if (!empty($report['pr_operator'])): ?>
                    <div class="brand-operator">Operadora: <?= esc($report['pr_operator']) ?></div>
                <?php endif; ?>
            </td>
            <td class="header-title">
                <h1>PARTE DE SEGURIDAD PARA TRABAJOS EN POSTES</h1>
                <div class="header-subtitle">Comprobación previa y autorización de trabajos en altura</div>
            </td>
            <td class="header-meta">
                <div><strong>Fecha:</strong> <?= esc($dateFormatted) ?></div>
                <?php if (!empty($report['pr_actuation_number'])): ?>
                    <div><strong>Actuación:</strong> <?= esc($report['pr_actuation_number']) ?></div>
                <?php endif; ?>
                <div><strong>Página 1 / <?= $totalPages ?></strong></div>
            </td>
        </tr>
    </table>

    <?php if (!empty($safetyAlerts)): ?>
        <div class="alert-banner">
            <?php foreach ($safetyAlerts as $alert): ?>
                <div>! <?= esc($alert) ?></div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <!-- 1. INFORMACIÓN GENERAL -->
    <div class="section-bar">1. Información general</div>
    <table class="grid-table">
        <tr>
            <td colspan="2">
                <span class="lbl">Tipo de poste:</span>
                <?= $chk($poleType === 'madera') ?> Madera &nbsp;&nbsp;
                <?= $chk($poleType === 'hormigon') ?> Hormigón &nbsp;&nbsp;
                <?= $chk($poleType === 'fibra') ?> Fibra (PRFV)
            </td>
            <td class="w-20">
                <span class="lbl">Nº Poste:</span> <span class="val"><?= esc($report['pr_pole_number'] ?? '') ?></span>
            </td>
            <td class="w-20">
                <span class="lbl">Nº Línea:</span> <span class="val"><?= esc($report['pr_line_number'] ?? '—') ?></span>
            </td>
        </tr>
        <tr>
            <td colspan="2">
                <span class="lbl">Dirección:</span> <span class="val"><?= esc($report['pr_address'] ?? '') ?></span>
            </td>
            <td>
                <span class="lbl">Población:</span> <span class="val"><?= esc($report['pr_town'] ?? '—') ?></span>
            </td>
            <td>
                <span class="lbl">Provincia:</span> <span class="val"><?= esc($report['pr_province'] ?? '—') ?></span>
            </td>
        </tr>
        <tr>
            <td class="w-30">
                <span class="lbl">Empresa:</span> <span class="val"><?= esc($report['pr_company'] ?? '') ?></span>
            </td>
            <td class="w-30">
                <span class="lbl">Unidad (PE, I+M):</span> <span class="val"><?= esc($report['pr_unit'] ?? '—') ?></span>
            </td>
            <td colspan="2">
                <span class="lbl">Nº Actuación / OT:</span> <span class="val"><?= esc($report['pr_actuation_number'] ?? '—') ?></span>
            </td>
        </tr>
        <tr>
            <td>
                <span class="lbl">Fecha:</span> <span class="val"><?= esc($dateFormatted) ?></span>
                &nbsp; <span class="lbl">Hora:</span> <span class="val"><?= esc($report['pr_time'] ?? '—') ?></span>
            </td>
            <td>
                <span class="lbl">Climatología adecuada:</span>
                <?= $chk(($report['pr_weather_ok'] ?? 'SI') === 'SI') ?> SÍ &nbsp;
                <?= $chk(($report['pr_weather_ok'] ?? 'SI') === 'NO') ?> NO
            </td>
            <td colspan="2">
                <span class="lbl">Central:</span> <span class="val"><?= esc($report['pr_central'] ?? '—') ?></span>
            </td>
        </tr>
        <tr>
            <td colspan="2">
                <span class="lbl">Trabajo a realizar:</span> <span class="val"><?= esc($report['pr_work_description'] ?? '') ?></span>
            </td>
            <td colspan="2">
                <span class="lbl">Altura aprox. trabajo (punto operación):</span> <span class="val"><?= esc($report['pr_work_height'] ?? '—') ?></span>
            </td>
        </tr>
    </table>

    <!-- 2. PERSONAS TRABAJADORAS -->
    <div class="section-bar">
        2. Información sobre las personas trabajadoras
        <span class="section-bar-note">(Obligatoria la presencia de Recurso Preventivo)</span>
    </div>
    <table class="grid-table">
        <thead>
            <tr>
                <th class="w-40">Nombre y apellidos / Código</th>
                <th class="w-15">DNI / NIF</th>
                <th class="w-12 text-center">Categoría</th>
                <th class="w-12 text-center">Formación adecuada</th>
                <th class="w-12 text-center">Conocen riesgos</th>
                <th class="w-8 text-center">RP</th>
            </tr>
        </thead>
        <tbody>
            <?php if (!empty($workers)): ?>
                <?php foreach ($workers as $w): ?>
                    <tr>
                        <td>
                            <?= esc($w['name'] ?? '') ?>
                            <?php if (!empty($w['code'])): ?>
                                (<?= esc($w['code']) ?>)
                            <?php endif; ?>
                        </td>
                        <td><?= esc($w['dni'] ?? '—') ?></td>
                        <td class="text-center"><?= esc($w['category'] ?? '—') ?></td>
                        <td class="text-center">
                            <?= $chk(($w['adequate_training'] ?? 'SI') === 'SI') ?> SÍ
                            <?= $chk(($w['adequate_training'] ?? 'SI') === 'NO') ?> NO
                        </td>
                        <td class="text-center">
                            <?= $chk(($w['knows_risks'] ?? 'SI') === 'SI') ?> SÍ
                            <?= $chk(($w['knows_risks'] ?? 'SI') === 'NO') ?> NO
                        </td>
                        <td class="text-center"><?= $chk(!empty($w['is_rp'])) ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr>
                    <td colspan="6" class="text-center note-small">Sin trabajadores registrados.</td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>

    <!-- 3, 4 y 5. COMPROBACIONES DEL POSTE SEGÚN TIPO -->
    <?php if ($poleType === 'madera'): ?>
        <div class="section-bar">3. Poste de madera — Comprobaciones previas antes de subir</div>
        <table class="grid-table">
            <tr>
                <td colspan="2">
                    <ol class="checklist-list">
                        <li>
                            <strong>Estado de cable y tirante de riostra, soportes, herrajes y tubos de protección:</strong>
                            <?= $chk(!empty($wood['check_1_riostra'])) ?> Verificado
                        </li>
                        <li>
                            <strong>Longitud enterrada del poste (botón o placa identificativa de fábrica):</strong>
                            ¿Es conforme? <?= $chk(($wood['check_2_buried'] ?? 'SI') === 'SI') ?> SÍ &nbsp;
                            <?= $chk(($wood['check_2_buried'] ?? 'SI') === 'NO') ?> NO
                        </li>
                        <li>
                            <strong>Limpieza del terreno (~3 cm alrededor) e inspección visual del poste:</strong>
                            ¿Es conforme? <?= $chk(($wood['check_3_visual'] ?? 'SI') === 'SI') ?> SÍ &nbsp;
                            <?= $chk(($wood['check_3_visual'] ?? 'SI') === 'NO') ?> NO
                        </li>
                        <li>
                            <strong>Empuje fuerte perpendicular a la línea:</strong>
                            <?= $chk(($wood['check_4_push'] ?? 'buen_estado') === 'buen_estado') ?> No se mueve/no cruje (buen estado) &nbsp;
                            <?= $chk(($wood['check_4_push'] ?? 'buen_estado') === 'deficiente') ?> Se mueve/cruje (deficiente)
                        </li>
                        <li>
                            <strong>Percusión con martillo hasta ~2 m:</strong>
                            <?= $chk(($wood['check_5_hammer'] ?? 'buen_estado') === 'buen_estado') ?> Sonido musical (buen estado) &nbsp;
                            <?= $chk(($wood['check_5_hammer'] ?? 'buen_estado') === 'deficiente') ?> Sonido sordo/apagado (deficiente)
                        </li>
                        <li>
                            <strong>Herramienta punzante (3–4 veces en base):</strong>
                            <?= $chk(($wood['check_6_punch'] ?? 'buen_estado') === 'buen_estado') ?> Opone resistencia (buen estado) &nbsp;
                            <?= $chk(($wood['check_6_punch'] ?? 'buen_estado') === 'deficiente') ?> No opone resistencia (deficiente)
                        </li>
                        <li>
                            Si el poste resulta defectuoso, <strong>BAJO NINGÚN CONCEPTO SE SUBIRÁ AL MISMO</strong>. Señalizar con DISCO ROJO a 1,5 m e informar a la Unidad Responsable.
                        </li>
                    </ol>
                </td>
            </tr>
            <tr>
                <td class="w-50">
                    <span class="lbl">Estado del poste de madera:</span>
                    <?php if ($poleStatus === 'BUENO'): ?>
                        <span class="status-pill-ok">BUENO / ADECUADO</span>
                    <?php else: ?>
                        <span class="status-pill-bad">MALO / DEFECTUOSO (NO SUBIR)</span>
                    <?php endif; ?>
                </td>
                <td class="w-50">
                    <span class="lbl">¿Cambian las condiciones del poste?</span>
                    <?= $chk(($wood['conditions_changed'] ?? 'NO') === 'SI') ?> SÍ &nbsp;
                    <?= $chk(($wood['conditions_changed'] ?? 'NO') === 'NO') ?> NO
                    <span class="note-small">(Si SÍ, repetir pruebas y nuevo parte)</span>
                </td>
            </tr>
            <tr>
                <td colspan="2">
                    <span class="lbl">Medio de acceso elegido (orden de elección):</span><br>
                    <?= $chk($method === 'PEMP') ?> A/ PEMP &nbsp;&nbsp;
                    <?= $chk($method === 'ESCALERA_PATAS') ?> B/ Escalera con patas extensibles estabilizadoras (2) &nbsp;&nbsp;
                    <?= $chk($method === 'ESCALERA') ?> C/ Escalera (2)(3) &nbsp;&nbsp;
                    <?= $chk($method === 'TREPADORES') ?> D/ Trepadores (3)
                    <div class="note-small">Nota: Prohibido subir a poste de madera tipo H, excepto con PEMP o escalera con patas extensibles estabilizadoras.</div>
                </td>
            </tr>
        </table>
    <?php elseif ($poleType === 'hormigon'): ?>
        <div class="section-bar">4. Poste de hormigón — Comprobaciones previas</div>
        <table class="grid-table">
            <tr>
                <td class="w-40">
                    <span class="lbl">Estado del poste:</span>
                    <?php if ($poleStatus === 'BUENO'): ?>
                        <span class="status-pill-ok">BUENO / ADECUADO</span>
                    <?php else: ?>
                        <span class="status-pill-bad">MALO / DEFECTUOSO (NO SUBIR)</span>
                    <?php endif; ?>
                </td>
                <td class="w-60">
                    <span class="lbl">Medio de acceso elegido:</span><br>
                    <?= $chk($method === 'PEMP') ?> A/ PEMP &nbsp;
                    <?= $chk($method === 'ESCALERA_PATAS') ?> B/ Escalera patas estabilizadoras (2) &nbsp;
                    <?= $chk($method === 'ESCALERA') ?> C/ Escalera (2)(3) &nbsp;
                    <?= $chk($method === 'ESTRIBOS') ?> D/ Estribos (3)
                </td>
            </tr>
        </table>
    <?php else: ?>
        <div class="section-bar">5. Poste de fibra (PRFV) — Comprobaciones previas</div>
        <table class="grid-table">
            <tr>
                <td class="w-40">
                    <span class="lbl">Estado del poste:</span>
                    <?php if ($poleStatus === 'BUENO'): ?>
                        <span class="status-pill-ok">BUENO / ADECUADO</span>
                    <?php else: ?>
                        <span class="status-pill-bad">MALO / DEFECTUOSO (NO SUBIR)</span>
                    <?php endif; ?>
                </td>
                <td class="w-60">
                    <span class="lbl">Medio de acceso elegido:</span><br>
                    <?= $chk($method === 'PEMP') ?> A/ PEMP &nbsp;
                    <?= $chk($method === 'ESCALERA_PATAS') ?> B/ Escalera patas estabilizadoras (2) &nbsp;
                    <?= $chk($method === 'ESCALERA') ?> C/ Escalera (2)(3) &nbsp;
                    <?= $chk($method === 'HERRAMIENTA_ESPECIAL') ?> D/ Herramienta especial / peldaños (3)
                </td>
            </tr>
        </table>
    <?php endif; ?>

    <!-- 6. JUSTIFICACIÓN DEL MEDIO DE ACCESO -->
    <div class="section-bar">6. Justificación del medio de acceso a utilizar</div>
    <table class="grid-table">
        <tr>
            <td>
                <?= !empty($report['pr_access_justification']) ? nl2br(esc($report['pr_access_justification'])) : '<span class="note-small">Sin observaciones adicionales (medio elegido: ' . esc(PoleReportCatalog::accessMethodLabel($method)) . ').</span>' ?>
            </td>
        </tr>
    </table>

    <!-- 7. CHECK VERIFICACIÓN PARA TRABAJOS SEGUROS CON ESCALERA -->
    <div class="section-bar">7. Check verificación para trabajos seguros con escalera</div>
    <table class="grid-table">
        <thead>
            <tr>
                <th>Comprobación</th>
                <th class="w-8 text-center">SÍ</th>
                <th class="w-8 text-center">NO</th>
                <th class="w-8 text-center">N/A</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach (PoleReportCatalog::LADDER_CHECKS as $key => $text):
                $val = $ladder[$key] ?? 'SI';
            ?>
                <tr>
                    <td><strong><?= esc($key) ?>)</strong> <?= esc($text) ?></td>
                    <td class="text-center"><?= $chk($val === 'SI') ?></td>
                    <td class="text-center"><?= $chk($val === 'NO') ?></td>
                    <td class="text-center"><?= $chk($val === 'NA') ?></td>
                </tr>
            <?php endforeach; ?>
            <?php if (!empty($ladder['observations'])): ?>
                <tr>
                    <td colspan="4">
                        <span class="lbl">Observaciones escalera:</span> <?= esc($ladder['observations']) ?>
                    </td>
                </tr>
            <?php endif; ?>
            <tr>
                <td colspan="2" class="warning-box">
                    Con una respuesta negativa o circunstancia insegura, <strong>SE PROHÍBE EL USO DE ESCALERA</strong>. Contactar con el responsable para medio alternativo (PEMP).
                </td>
                <td colspan="2" class="text-center">
                    <div class="lbl">¿Uso seguro de escalera?</div>
                    <?= $chk(($ladder['safe'] ?? 'SI') === 'SI') ?> SÍ &nbsp;&nbsp;
                    <?= $chk(($ladder['safe'] ?? 'SI') === 'NO') ?> NO
                </td>
            </tr>
        </tbody>
    </table>

    <!-- 8. EQUIPOS DE SEGURIDAD Y PROTECCIÓN PERSONAL (EPIs) -->
    <div class="section-bar">8. Equipos de seguridad y protección personal (EPIs)</div>
    <table class="grid-table">
        <?php
            $epiItems = array_chunk(PoleReportCatalog::EPIS, 3, true);
            foreach ($epiItems as $row):
        ?>
            <tr>
                <?php foreach ($row as $epiKey => $epiLabel): ?>
                    <td class="w-33">
                        <?= $chk(in_array($epiKey, $episSel, true)) ?> <?= esc($epiLabel) ?>
                    </td>
                <?php endforeach; ?>
                <?php for ($pad = count($row); $pad < 3; $pad++): ?>
                    <td class="w-33">
                        <?php if ($pad === 2): ?>
                            <span class="lbl">Otros:</span> <?= esc($episOther !== '' ? $episOther : '—') ?>
                        <?php endif; ?>
                    </td>
                <?php endfor; ?>
            </tr>
        <?php endforeach; ?>
    </table>

    <!-- 9. OBSERVACIONES Y MEP -->
    <div class="section-bar">9. Observaciones y cumplimiento MEP</div>
    <table class="grid-table">
        <tr>
            <td class="w-60">
                <div>
                    Se conocen y cumplen las medidas de prevención (MEP):
                    <?= $chk(($mep['mep_known'] ?? 'SI') === 'SI') ?> SÍ &nbsp;
                    <?= $chk(($mep['mep_known'] ?? 'SI') === 'NO') ?> NO
                </div>
                <div>
                    En caso de descompensación de tensiones se han adoptado medidas:
                    <?= $chk(($mep['tension_measures'] ?? 'SI') === 'SI') ?> SÍ &nbsp;
                    <?= $chk(($mep['tension_measures'] ?? 'SI') === 'NO') ?> NO
                </div>
                <div>
                    Se utilizan los equipos de protección adecuados para el trabajo:
                    <?= $chk(($mep['ppe_adequate'] ?? 'SI') === 'SI') ?> SÍ &nbsp;
                    <?= $chk(($mep['ppe_adequate'] ?? 'SI') === 'NO') ?> NO
                </div>
            </td>
            <td class="w-40">
                <span class="lbl">Observaciones:</span><br>
                <?= !empty($report['pr_observations']) ? nl2br(esc($report['pr_observations'])) : '<span class="note-small">Sin observaciones.</span>' ?>
            </td>
        </tr>
    </table>

    <!-- 10. SERVICIOS DE EMERGENCIA -->
    <div class="section-bar">10. Servicios de emergencia</div>
    <table class="grid-table">
        <tr>
            <td class="w-70">
                <span class="lbl">Servicio:</span> <?= esc($report['pr_emergency_service'] ?: 'Servicio de Ambulancias / Emergencias') ?>
            </td>
            <td class="w-30">
                <span class="lbl">Teléfono:</span> <strong><?= esc($report['pr_emergency_phone'] ?: '112') ?></strong>
            </td>
        </tr>
    </table>

    <!-- CUMPLIMENTADO Y FIRMADO -->
    <div class="section-bar">Cumplimentado y firmado por el Recurso Preventivo</div>
    <table class="sign-box">
        <tr>
            <td class="w-60">
                <div>
                    En <strong><?= esc($report['pr_sign_place'] ?: ($report['pr_town'] ?: '__________________')) ?></strong>,
                    a <strong><?= esc($dayNum) ?></strong> de <strong><?= esc($monthName) ?></strong> de <strong><?= esc($yearNum) ?></strong>
                </div>
                <div class="note-small">&nbsp;</div>
                <div><span class="lbl">Nombre y apellidos:</span> <?= esc($report['pr_signer_name'] ?: '—') ?></div>
                <div><span class="lbl">DNI / NIF / Matrícula:</span> <?= esc($report['pr_signer_dni'] ?: '—') ?></div>
            </td>
            <td class="w-40 text-center">
                <div class="lbl">Firma del Recurso Preventivo</div>
                <?php if (!empty($sigUri)): ?>
                    <img src="<?= $sigUri ?>" alt="Firma" class="signature-img">
                <?php elseif (!empty($report['pr_signer_name'])): ?>
                    <div class="signature-name"><?= esc($report['pr_signer_name']) ?></div>
                <?php else: ?>
                    <div class="signature-space">&nbsp;</div>
                <?php endif; ?>
            </td>
        </tr>
    </table>

    <div class="doc-footer">
        Nota: Cumplimentar el parte antes de la realización de los trabajos. Documento generado automáticamente por OtGest.
    </div>
</div>

<?php if ($hasReverse): ?>
<!-- PÁGINA 2: REVERSO DE MEDIDAS PREVENTIVAS -->
<div class="page-break">
    <table class="report-header">
        <tr>
            <td class="header-brand">
                <div class="brand-company"><?= esc($report['pr_company'] ?: 'Empresa') ?></div>
                <?php if (!empty($report['pr_operator'])): ?>
                    <div class="brand-operator">Operadora: <?= esc($report['pr_operator']) ?></div>
                <?php endif; ?>
            </td>
            <td class="header-title">
                <h1>PARTE DE SEGURIDAD PARA TRABAJOS EN POSTES</h1>
                <div class="header-subtitle">Reverso — Medidas específicas de prevención</div>
            </td>
            <td class="header-meta">
                <div><strong>Poste:</strong> <?= esc($report['pr_pole_number'] ?? '—') ?></div>
                <div><strong>Página 2 / <?= $totalPages ?></strong></div>
            </td>
        </tr>
    </table>

    <div class="instructions-card">
        <h3>Trabajos en altura en postes</h3>
        <p>En todos los trabajos en altura en poste de madera, poste de poliéster reforzado con fibra de vidrio (PRFV) y poste de hormigón se deberán cumplir las medidas específicas de prevención vigentes:</p>
        <ul>
            <li><strong>Sistema anticaídas obligatorio:</strong> En cualquier trabajo en altura con escalera de exterior (con o sin patas extensibles estabilizadoras), el trabajador contará al menos con arnés de seguridad y línea de vida debidamente anclada a un punto seguro.</li>
            <li><strong>Postes tipo H:</strong> Prohibido subir a poste de madera tipo H, excepto mediante PEMP o escalera con patas extensibles estabilizadoras.</li>
            <li><strong>Recurso Preventivo:</strong> Es obligatoria la presencia de Recurso Preventivo en todos los trabajos con subida a poste, debiendo verificar y firmar el parte antes del inicio.</li>
        </ul>
    </div>

    <div class="instructions-card">
        <h3>Orden de elección de medios para subida a postes</h3>
        <ol>
            <li><strong>A/ PEMP</strong> (Plataforma Elevadora de Personal).</li>
            <li><strong>B/ Escalera de exterior con patas extensibles estabilizadoras.</strong></li>
            <li><strong>Medios excepcionales</strong> (solo cuando sea imposible usar A o B, con justificación argumentada en el apartado 6): escalera extensible sin patas (nunca en poste madera tipo H), trepadores en madera, estribos/barras pasantes en hormigón y peldaños especiales en PRFV.</li>
        </ol>
    </div>

    <div class="instructions-card">
        <h3>Comprobación previa obligatoria en postes de madera</h3>
        <ol>
            <li>Verificar el estado del cable y tirante de riostra, soportes, herrajes y tubos de protección de riostras.</li>
            <li>Comprobar la longitud enterrada del poste tomando como referencia la altura del botón, placa o etiqueta identificativa. En caso de duda, no subir.</li>
            <li>Limpiar el terreno alrededor de la base (~3 cm) e inspeccionar visualmente desde el suelo hasta la cogolla buscando ataques de insectos, pájaros, grietas o daños estructurales.</li>
            <li>Empujar fuerte y repetidamente en dirección perpendicular a la línea: si se mueve o cruje a nivel de suelo, el poste está defectuoso.</li>
            <li>Golpear vigorosamente con martillo hasta unos 2 m de altura: un poste sano produce choque duro y sonido claro/vibratorio; uno deteriorado produce sonido amortiguado/apagado.</li>
            <li>Comprobar con elemento punzante (mín. 12 cm) en la base tras semidescalce (5–20 cm) verificando la resistencia a la penetración.</li>
            <li>Si resulta defectuoso, <strong>no subir bajo ningún concepto</strong>, señalizar a 1,50 m del suelo con disco rojo y avisar a la unidad responsable.</li>
        </ol>
        <p><strong>Nota:</strong> Ante descompensación de tensiones (retirada de cables o riostras) o si se abandona el puesto y se vuelve a subir, deberán repetirse las comprobaciones y rellenar un nuevo parte.</p>
    </div>
</div>
<?php endif; ?>

<?php if ($hasMap):
    $mapPageNum = $totalPages;
    $points     = $mapData['points'] ?? [];
    $distance   = (float) ($mapData['distance_meters'] ?? 0);
    $layerName  = PoleReportCatalog::MAP_LAYERS[$mapData['layer'] ?? 'ign'] ?? 'Mapa';
?>
<!-- ANEXO FINAL: CROQUIS DE RECORRIDO DE LA ACOMETIDA -->
<div class="page-break">
    <table class="report-header">
        <tr>
            <td class="header-brand">
                <div class="brand-company"><?= esc($report['pr_company'] ?: 'Empresa') ?></div>
                <?php if (!empty($report['pr_actuation_number'])): ?>
                    <div class="brand-operator">Actuación: <?= esc($report['pr_actuation_number']) ?></div>
                <?php endif; ?>
            </td>
            <td class="header-title">
                <h1>CROQUIS DE RECORRIDO DE LA ACOMETIDA</h1>
                <div class="header-subtitle">Anexo cartográfico — <?= esc($report['pr_address'] ?? '') ?></div>
            </td>
            <td class="header-meta">
                <div><strong>Poste:</strong> <?= esc($report['pr_pole_number'] ?? '—') ?></div>
                <div><strong>Página <?= $mapPageNum ?> / <?= $totalPages ?></strong></div>
            </td>
        </tr>
    </table>

    <table class="grid-table">
        <tr>
            <td class="w-33">
                <span class="lbl">Distancia estimada trazado:</span>
                <strong><?= $distance > 0 ? number_format($distance, 1, ',', '.') . ' m' : 'No trazada' ?></strong>
            </td>
            <td class="w-33">
                <span class="lbl">Puntos señalados:</span> <strong><?= count($points) ?></strong>
            </td>
            <td class="w-33">
                <span class="lbl">Capa base:</span> <?= esc($layerName) ?>
            </td>
        </tr>
    </table>

    <?php if (!empty($mapUri)): ?>
        <div class="map-wrapper">
            <img src="<?= $mapUri ?>" alt="Croquis del recorrido de la acometida" class="map-image">
        </div>
    <?php endif; ?>

    <?php if (!empty($points)): ?>
        <div class="section-bar">Leyenda de puntos marcados</div>
        <table class="grid-table">
            <thead>
                <tr>
                    <th class="w-10 text-center">#</th>
                    <th class="w-25">Tipo</th>
                    <th class="w-35">Etiqueta</th>
                    <th class="w-30">Coordenadas (Lat, Lng)</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($points as $idx => $pt):
                    $ptType  = (string) ($pt['type'] ?? 'pole');
                    $ptMeta  = PoleReportCatalog::MAP_POINT_TYPES[$ptType] ?? PoleReportCatalog::MAP_POINT_TYPES['pole'];
                    $dotCls  = 'dot-' . (in_array($ptType, ['cto', 'pole', 'defect', 'client'], true) ? $ptType : 'pole');
                ?>
                    <tr>
                        <td class="text-center"><?= $idx + 1 ?></td>
                        <td><span class="map-dot <?= $dotCls ?>"></span><?= esc($ptMeta['label']) ?></td>
                        <td><?= esc($pt['label'] !== '' ? $pt['label'] : $ptMeta['label']) ?></td>
                        <td><?= esc(number_format((float) $pt['lat'], 6, '.', '')) ?>, <?= esc(number_format((float) $pt['lng'], 6, '.', '')) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>

    <?php if (!empty($report['pr_map_notes'])): ?>
        <div class="section-bar">Notas del recorrido</div>
        <table class="grid-table">
            <tr>
                <td><?= nl2br(esc($report['pr_map_notes'])) ?></td>
            </tr>
        </table>
    <?php endif; ?>

    <div class="doc-footer">
        Anexo cartográfico adjunto al Parte de Seguridad para Trabajos en Postes — Generado por OtGest.
    </div>
</div>
<?php endif; ?>
<?php endforeach; ?>
