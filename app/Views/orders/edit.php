<?php
    $logoFile   = \App\Libraries\OrderCatalog::operatorLogoFile($order['ot_operadora'] ?? null);
    $editStatus = \App\Libraries\OrderCatalog::statusInfo($order['ot_estado'] ?? null);
?>
<!-- =====================================================================
     FICHA UNIFICADA DE ORDEN DE TRABAJO (EDICIÓN + PARTES + EVIDENCIAS)
     ===================================================================== -->
<div class="card mb-4">
    <div class="card-header bg-primary-subtle d-flex justify-content-between align-items-center flex-wrap gap-2">
        <div class="d-flex align-items-center gap-2">
            <?php if ($logoFile): ?>
                <img src="<?= base_url('assets/images/operators/' . $logoFile) ?>" alt="<?= esc($order['ot_operadora']) ?>" class="operator-icon-sm" title="<?= esc($order['ot_operadora']) ?>">
            <?php endif; ?>
            <h5 class="mb-0 text-primary fw-semibold">OT <?= esc($order['ot_numero']) ?></h5>
            <span class="badge <?= $editStatus['badge'] ?> fs-2 fw-semibold"><?= esc($editStatus['label']) ?></span>
        </div>
        <div class="d-flex align-items-center gap-2">
            <?php if (!empty($prevOrder)): ?>
                <a href="<?= site_url('orders/edit/' . $prevOrder['ot_id']) ?>" class="btn btn-sm btn-outline-primary" title="Anterior (OT <?= esc($prevOrder['ot_numero']) ?>)" aria-label="Orden anterior">
                    <i class="ti ti-chevron-left fs-4" aria-hidden="true"></i>
                </a>
            <?php endif; ?>
            <?php if (!empty($nextOrder)): ?>
                <a href="<?= site_url('orders/edit/' . $nextOrder['ot_id']) ?>" class="btn btn-sm btn-outline-primary" title="Siguiente (OT <?= esc($nextOrder['ot_numero']) ?>)" aria-label="Orden siguiente">
                    <i class="ti ti-chevron-right fs-4" aria-hidden="true"></i>
                </a>
            <?php endif; ?>
            <a href="<?= site_url('orders') ?>" class="btn btn-sm btn-outline-primary">
                <i class="ti ti-arrow-left me-1" aria-hidden="true"></i>Volver
            </a>
        </div>
    </div>
    <div class="card-body">
        <form action="<?= site_url('orders/update/' . $order['ot_id']) ?>" method="post" autocomplete="off" id="orderForm">
            <?= csrf_field() ?>
            <div class="row">
                <div class="col-md-4 mb-3">
                    <label for="ot_operadora" class="form-label">Operadora</label>
                    <select class="form-select" id="ot_operadora" name="ot_operadora">
                        <option value="">Seleccione...</option>
                        <?php $selected_op = old('ot_operadora', $order['ot_operadora']); ?>
                        <?php foreach (\App\Libraries\OrderCatalog::operators() as $op): ?>
                            <option value="<?= $op ?>" <?= ($selected_op == $op) ? 'selected' : '' ?>><?= $op ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-4 mb-3">
                    <label for="ot_numero" class="form-label">Número de Orden</label>
                    <input type="text" class="form-control" id="ot_numero" name="ot_numero" value="<?= old('ot_numero', $order['ot_numero']) ?>">
                    <div id="ot_numero_feedback" class="text-primary mt-1 d-none feedback-sm"></div>
                </div>
                <div class="col-md-4 mb-3">
                    <label for="ot_tipo" class="form-label">Tipo de Trabajo</label>
                    <select class="form-select" id="ot_tipo" name="ot_tipo">
                        <?php $selected_tipo = old('ot_tipo', $order['ot_tipo']); ?>
                        <?php foreach (\App\Libraries\OrderCatalog::workTypes() as $val => $label): ?>
                            <option value="<?= $val ?>" <?= ($selected_tipo == $val) ? 'selected' : '' ?>><?= esc($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-md-4 mb-3">
                    <label for="ot_cliente" class="form-label">Cliente</label>
                    <input type="text" class="form-control" id="ot_cliente" name="ot_cliente" value="<?= old('ot_cliente', $order['ot_cliente']) ?>">
                </div>
                <div class="col-md-4 mb-3">
                    <label for="ot_direccion" class="form-label">Dirección</label>
                    <div class="input-group">
                        <input type="text" class="form-control" id="ot_direccion" name="ot_direccion" value="<?= old('ot_direccion', $order['ot_direccion']) ?>">
                        <?php if (!empty($order['ot_direccion'])): ?>
                            <a href="https://www.google.es/maps?q=<?= urlencode($order['ot_direccion']) ?>" target="_blank" class="btn bg-primary-subtle text-primary d-flex align-items-center justify-content-center" title="Ver en Google Maps" aria-label="Ver dirección en Google Maps">
                                <i class="ti ti-map-pin" aria-hidden="true"></i>
                            </a>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="col-md-4 mb-3">
                    <label for="ot_contacto" class="form-label">Teléfono</label>
                    <div class="input-group">
                        <input type="tel" class="form-control" id="ot_contacto" name="ot_contacto" value="<?= old('ot_contacto', $order['ot_contacto'] ?? '') ?>">
                        <?php if (!empty($order['ot_contacto'])): ?>
                            <a href="tel:<?= esc($order['ot_contacto'], 'attr') ?>" class="btn bg-primary-subtle text-primary d-flex align-items-center justify-content-center" title="Llamar al cliente" aria-label="Llamar al cliente">
                                <i class="ti ti-phone" aria-hidden="true"></i>
                            </a>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="col-md-4 mb-3">
                    <label for="ot_estado" class="form-label">Estado de la Orden</label>
                    <?php $estado = old('ot_estado', $order['ot_estado']); ?>
                    <select class="form-select" id="ot_estado" name="ot_estado">
                        <option value="1" <?= ($estado == 1) ? 'selected' : '' ?>>Finalizada</option>
                        <option value="2" <?= ($estado == 2) ? 'selected' : '' ?>>Escalada</option>
                        <option value="3" <?= ($estado == 3) ? 'selected' : '' ?>>Incidencia</option>
                        <option value="4" <?= ($estado == 4) ? 'selected' : '' ?>>Anulada</option>
                    </select>
                </div>
                <div class="col-md-4 mb-3">
                    <label for="ot_fecha" class="form-label">Fecha de Orden</label>
                    <input type="text" class="form-control mydatepicker" id="ot_fecha" name="ot_fecha" placeholder="Seleccione fecha..." value="<?= old('ot_fecha', isset($order['ot_fecha']) ? date('d/m/Y', strtotime($order['ot_fecha'])) : date('d/m/Y')) ?>">
                </div>
                <div class="col-md-4 mb-3">
                    <label for="template_selector" class="form-label">Plantilla de Comentarios</label>
                    <select class="form-select" id="template_selector" onchange="insertTemplate()">
                        <option value="">Seleccione una plantilla...</option>
                        <?php if (!empty($templates)): ?>
                            <?php foreach ($templates as $tpl): ?>
                                <option value="<?= htmlspecialchars($tpl['plantilla_txt']) ?>"><?= esc($tpl['plantilla_nombre']) ?></option>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </select>
                </div>

                <div class="col-12 mb-4">
                    <div class="d-flex justify-content-between align-items-end mb-2">
                        <label for="ot_txt" class="form-label mb-0">Comentarios Técnicos</label>
                        <div class="d-flex gap-2 align-items-center">
                            <button type="button" class="btn btn-sm btn-outline-primary" onclick="openScanner('ot_txt')">
                                <i class="ti ti-barcode" aria-hidden="true"></i><span class="d-none d-sm-inline ms-1">Escanear</span>
                            </button>
                            <button type="button" class="btn btn-sm btn-primary" onclick="convertToUppercase()">
                                <i class="ti ti-letter-case-upper" aria-hidden="true"></i><span class="d-none d-sm-inline ms-1">Mayúsculas</span>
                            </button>
                        </div>
                    </div>
                    <textarea class="form-control" id="ot_txt" name="ot_txt" rows="6"><?= old('ot_txt', str_replace("<br />", "", $order['ot_txt'])) ?></textarea>
                </div>

                <div class="col-12 mb-4">
                    <div class="form-check form-switch px-4 py-3">
                        <input class="form-check-input switch-custom-size" type="checkbox" role="switch" id="ot_imputada" name="ot_imputada" value="1" <?= (old('ot_imputada', $order['ot_imputada']) == 1) ? 'checked' : '' ?>>
                        <label class="form-check-label text-body ms-2 pt-0 fw-semibold cursor-pointer" for="ot_imputada">
                            Orden Imputada en Almacén
                        </label>
                    </div>
                </div>

                <?php if (!empty($canReassignTechnician)): ?>
                <div class="col-md-6 mb-3">
                    <label for="ot_usr" class="form-label">Técnico asignado</label>
                    <select class="form-select" id="ot_usr" name="ot_usr">
                        <?php $selectedTech = (int) old('ot_usr', $order['ot_usr']); ?>
                        <?php foreach ($users as $usr): ?>
                            <option value="<?= (int) $usr->id ?>" <?= $selectedTech === (int) $usr->id ? 'selected' : '' ?>>
                                <?= esc($usr->username) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-6 mb-3">
                    <label for="ot_precio" class="form-label">Importe (€)</label>
                    <input type="text" inputmode="decimal" class="form-control" id="ot_precio" name="ot_precio" value="<?= old('ot_precio', number_format($order['ot_precio'], 2, '.', '')) ?>">
                </div>
                <?php else: ?>
                <div class="col-12 mb-3">
                    <label for="ot_precio" class="form-label">Importe (€)</label>
                    <input type="text" inputmode="decimal" class="form-control" id="ot_precio" name="ot_precio" value="<?= old('ot_precio', number_format($order['ot_precio'], 2, '.', '')) ?>">
                </div>
                <?php endif; ?>
            </div>

            <div class="d-flex justify-content-center flex-wrap mt-4 gap-2 border-top pt-4 action-btn-group-mobile">
                <a href="<?= site_url('orders') ?>" class="btn btn-sm btn-dark px-3 d-inline-flex align-items-center justify-content-center gap-1">
                    <i class="ti ti-x fs-4" aria-hidden="true"></i>
                    <span>Cancelar</span>
                </a>
                <button type="submit" class="btn btn-sm btn-primary px-3 d-inline-flex align-items-center justify-content-center gap-1">
                    <i class="ti ti-device-floppy fs-4" aria-hidden="true"></i>
                    <span>Guardar</span>
                </button>
                <a href="<?= site_url('pole-reports/create?order_id=' . $order['ot_id']) ?>" class="btn btn-sm btn-outline-primary px-3 d-inline-flex align-items-center justify-content-center gap-1" title="Crear parte de seguridad en postes">
                    <i class="ti ti-shield-check fs-4" aria-hidden="true"></i>
                    <span>Parte de postes</span>
                </a>
                <button type="button" class="btn btn-sm btn-outline-primary px-3 d-inline-flex align-items-center justify-content-center gap-1" data-bs-toggle="modal" data-bs-target="#uploadImagesModal" title="Subir evidencias fotográficas">
                    <i class="ti ti-photo fs-4" aria-hidden="true"></i>
                    <span>Subir archivo</span>
                </button>
                <button type="button" class="btn btn-sm btn-outline-primary px-3 d-inline-flex align-items-center justify-content-center gap-1" onclick="confirmarEnvioCorreo()" title="Enviar orden por correo">
                    <i class="ti ti-mail fs-4" aria-hidden="true"></i>
                    <span>Enviar correo</span>
                </button>
                <button type="button" onclick="confirmarEliminacion(<?= (int) $order['ot_id'] ?>)" class="btn btn-sm btn-danger px-3 d-inline-flex align-items-center justify-content-center gap-1">
                    <i class="ti ti-trash fs-4" aria-hidden="true"></i>
                    <span>Eliminar</span>
                </button>
            </div>
        </form>
    </div>
</div>

<!-- =====================================================================
     PARTES DE SEGURIDAD EN POSTES ASOCIADOS A LA ORDEN
     ===================================================================== -->
<?php if (!empty($poleReports)): ?>
<div class="card mb-4">
    <div class="card-header bg-primary-subtle d-flex justify-content-between align-items-center flex-wrap gap-2">
        <div class="d-flex align-items-center gap-2">
            <i class="ti ti-shield-check fs-5 text-primary" aria-hidden="true"></i>
            <h5 class="mb-0 text-primary fw-semibold">Partes de seguridad en postes (<?= count($poleReports) ?>)</h5>
        </div>
        <div class="pole-card-header-actions d-md-flex align-items-center gap-2">
            <a href="<?= site_url('orders/' . $order['ot_id'] . '/pole-reports/pdf') ?>" class="btn btn-sm btn-primary d-inline-flex align-items-center justify-content-center gap-1">
                <i class="ti ti-file-download fs-4" aria-hidden="true"></i>
                <span>PDF completo</span>
            </a>
            <a href="<?= site_url('pole-reports/create?order_id=' . $order['ot_id']) ?>" class="btn btn-sm btn-outline-primary d-inline-flex align-items-center justify-content-center gap-1">
                <i class="ti ti-plus fs-4" aria-hidden="true"></i>
                <span>Añadir poste</span>
            </a>
        </div>
    </div>
    <div class="card-body">
        <!-- Vista Escritorio -->
        <div class="table-responsive border rounded-1 d-none d-md-block">
            <table class="table table-sm mb-0 align-middle table-hover">
                <thead>
                    <tr>
                        <th>Poste</th>
                        <th>Tipo</th>
                        <th>Empresa</th>
                        <th>Fecha</th>
                        <th class="text-center">Estado</th>
                        <th class="text-center">Mapa</th>
                        <th class="text-end pe-3">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($poleReports as $pr):
                        $prStatus = \App\Libraries\PoleReportCatalog::poleStatusInfo((string) ($pr['pr_pole_status'] ?? 'BUENO'));
                        $prHasMap = !empty($pr['pr_map_image_file']) || !empty($pr['pr_map_data_json']);
                    ?>
                        <tr onclick="window.location='<?= site_url('pole-reports/edit/' . $pr['pr_id']) ?>'" class="cursor-pointer">
                            <td class="fw-semibold text-primary">Poste <?= esc($pr['pr_pole_number']) ?></td>
                            <td><?= esc(str_replace('Poste de ', '', \App\Libraries\PoleReportCatalog::poleTypeLabel((string) $pr['pr_pole_type']))) ?></td>
                            <td><?= esc($pr['pr_company']) ?></td>
                            <td class="text-muted small"><?= esc(\App\Libraries\OrderCatalog::formatDisplayDate($pr['pr_date'] ?? null)) ?></td>
                            <td class="text-center">
                                <span class="badge <?= esc($prStatus['badge']) ?> fs-2 fw-semibold"><?= esc($prStatus['label']) ?></span>
                            </td>
                            <td class="text-center">
                                <?php if ($prHasMap): ?>
                                    <span class="badge bg-info-subtle text-info border border-info-subtle"><i class="ti ti-map-2" aria-hidden="true"></i></span>
                                <?php else: ?>
                                    <span class="text-muted small">—</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-end pe-3" onclick="event.stopPropagation();">
                                <div class="dropdown dropstart d-inline-block">
                                    <button class="btn btn-link text-muted p-1 d-inline-block border-0 shadow-none text-decoration-none" type="button" data-bs-toggle="dropdown" data-bs-popper-config='{"strategy":"fixed"}' aria-expanded="false" title="Acciones" aria-label="Acciones">
                                        <i class="ti ti-dots-vertical fs-5" aria-hidden="true"></i>
                                    </button>
                                    <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                                        <li>
                                            <a href="<?= site_url('pole-reports/pdf/' . $pr['pr_id']) ?>" class="dropdown-item d-flex align-items-center gap-2">
                                                <i class="ti ti-file-download fs-5 text-primary" aria-hidden="true"></i> Descargar PDF
                                            </a>
                                        </li>
                                        <li>
                                            <a href="<?= site_url('pole-reports/pdf/' . $pr['pr_id'] . '?inline=1') ?>" target="_blank" class="dropdown-item d-flex align-items-center gap-2">
                                                <i class="ti ti-eye fs-5" aria-hidden="true"></i> Previsualizar PDF
                                            </a>
                                        </li>
                                        <li>
                                            <button type="button" class="dropdown-item d-flex align-items-center gap-2 w-100 border-0 bg-transparent text-start" onclick="enviarPartePosteCorreo(<?= (int) $pr['pr_id'] ?>, '<?= esc($pr['pr_pole_number'], 'js') ?>')">
                                                <i class="ti ti-mail fs-5" aria-hidden="true"></i> Enviar PDF por correo
                                            </button>
                                        </li>
                                        <li>
                                            <a href="<?= site_url('pole-reports/create?clone_from=' . $pr['pr_id']) ?>" class="dropdown-item d-flex align-items-center gap-2">
                                                <i class="ti ti-copy fs-5" aria-hidden="true"></i> Añadir siguiente poste
                                            </a>
                                        </li>
                                        <li>
                                            <a href="<?= site_url('pole-reports/edit/' . $pr['pr_id']) ?>" class="dropdown-item d-flex align-items-center gap-2">
                                                <i class="ti ti-pencil fs-5" aria-hidden="true"></i> Editar parte
                                            </a>
                                        </li>
                                        <li><hr class="dropdown-divider"></li>
                                        <li>
                                            <form action="<?= site_url('pole-reports/delete/' . $pr['pr_id']) ?>" method="POST" data-confirm="¿Eliminar el parte del Poste <?= esc($pr['pr_pole_number']) ?>?">
                                                <?= csrf_field() ?>
                                                <button type="submit" class="dropdown-item d-flex align-items-center gap-2 text-danger w-100 border-0 bg-transparent text-start">
                                                    <i class="ti ti-trash fs-5" aria-hidden="true"></i> Eliminar
                                                </button>
                                            </form>
                                        </li>
                                    </ul>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <!-- Vista Móvil (Tarjetas) -->
        <div class="d-flex flex-column gap-2 d-md-none">
            <?php foreach ($poleReports as $pr):
                $prStatus = \App\Libraries\PoleReportCatalog::poleStatusInfo((string) ($pr['pr_pole_status'] ?? 'BUENO'));
                $prHasMap = !empty($pr['pr_map_image_file']) || !empty($pr['pr_map_data_json']);
                $prType   = str_replace('Poste de ', '', \App\Libraries\PoleReportCatalog::poleTypeLabel((string) $pr['pr_pole_type']));
            ?>
                <article class="pole-order-mobile-card cursor-pointer" onclick="window.location='<?= site_url('pole-reports/edit/' . $pr['pr_id']) ?>'">
                    <div class="d-flex justify-content-between align-items-start gap-2">
                        <div class="min-w-0 flex-grow-1">
                            <div class="fw-semibold text-primary fs-4 lh-sm mb-1">
                                Poste <?= esc($pr['pr_pole_number']) ?>
                            </div>
                            <div class="small text-muted text-truncate">
                                <?= esc($pr['pr_company']) ?> · <?= esc($prType) ?>
                            </div>
                        </div>
                        <div class="flex-shrink-0" onclick="event.stopPropagation();">
                            <div class="dropdown dropstart">
                                <button class="btn btn-link text-muted p-1 border-0 shadow-none text-decoration-none" type="button" data-bs-toggle="dropdown" data-bs-popper-config='{"strategy":"fixed"}' aria-expanded="false" aria-label="Acciones">
                                    <i class="ti ti-dots-vertical fs-5" aria-hidden="true"></i>
                                </button>
                                <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                                    <li>
                                        <a href="<?= site_url('pole-reports/pdf/' . $pr['pr_id']) ?>" class="dropdown-item d-flex align-items-center gap-2">
                                            <i class="ti ti-file-download fs-5 text-primary" aria-hidden="true"></i> Descargar PDF
                                        </a>
                                    </li>
                                    <li>
                                        <a href="<?= site_url('pole-reports/pdf/' . $pr['pr_id'] . '?inline=1') ?>" target="_blank" class="dropdown-item d-flex align-items-center gap-2">
                                            <i class="ti ti-eye fs-5" aria-hidden="true"></i> Previsualizar PDF
                                        </a>
                                    </li>
                                    <li>
                                        <button type="button" class="dropdown-item d-flex align-items-center gap-2 w-100 border-0 bg-transparent text-start" onclick="enviarPartePosteCorreo(<?= (int) $pr['pr_id'] ?>, '<?= esc($pr['pr_pole_number'], 'js') ?>')">
                                            <i class="ti ti-mail fs-5" aria-hidden="true"></i> Enviar PDF por correo
                                        </button>
                                    </li>
                                    <li>
                                        <a href="<?= site_url('pole-reports/create?clone_from=' . $pr['pr_id']) ?>" class="dropdown-item d-flex align-items-center gap-2">
                                            <i class="ti ti-copy fs-5" aria-hidden="true"></i> +1 poste
                                        </a>
                                    </li>
                                    <li>
                                        <a href="<?= site_url('pole-reports/edit/' . $pr['pr_id']) ?>" class="dropdown-item d-flex align-items-center gap-2">
                                            <i class="ti ti-pencil fs-5" aria-hidden="true"></i> Editar
                                        </a>
                                    </li>
                                    <li><hr class="dropdown-divider"></li>
                                    <li>
                                        <form action="<?= site_url('pole-reports/delete/' . $pr['pr_id']) ?>" method="POST" data-confirm="¿Eliminar el parte del Poste <?= esc($pr['pr_pole_number']) ?>?">
                                            <?= csrf_field() ?>
                                            <button type="submit" class="dropdown-item d-flex align-items-center gap-2 text-danger w-100 border-0 bg-transparent text-start">
                                                <i class="ti ti-trash fs-5" aria-hidden="true"></i> Eliminar
                                            </button>
                                        </form>
                                    </li>
                                </ul>
                            </div>
                        </div>
                    </div>

                    <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 pole-order-mobile-footer">
                        <div class="d-flex align-items-center gap-1 flex-wrap">
                            <span class="badge <?= esc($prStatus['badge']) ?> fs-2 fw-semibold"><?= esc($prStatus['label']) ?></span>
                            <?php if ($prHasMap): ?>
                                <span class="badge bg-info-subtle text-info border border-info-subtle fs-2">
                                    <i class="ti ti-map-2 me-1" aria-hidden="true"></i>Mapa
                                </span>
                            <?php endif; ?>
                        </div>
                        <span class="text-muted small d-inline-flex align-items-center gap-1 text-nowrap">
                            <i class="ti ti-calendar fs-4" aria-hidden="true"></i>
                            <span><?= esc(\App\Libraries\OrderCatalog::formatDisplayDate($pr['pr_date'] ?? null)) ?></span>
                        </span>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- =====================================================================
     GALERÍA DE EVIDENCIAS FOTOGRÁFICAS
     ===================================================================== -->
<?php if (!empty($images)): ?>
<div class="card mb-4">
    <div class="card-header bg-primary-subtle d-flex justify-content-between align-items-center">
        <h5 class="mb-0 text-primary fw-semibold">Evidencias fotográficas (<?= count($images) ?>)</h5>
    </div>
    <div class="card-body">
        <div class="row g-3">
            <?php foreach ($images as $img): ?>
                <div class="col-6 col-md-4 col-lg-3 position-relative">
                    <a href="<?= base_url('uploads/orders/' . $img['img_nombre']) ?>" target="_blank" class="d-block overflow-hidden rounded border h-150px">
                        <img src="<?= base_url('uploads/orders/' . $img['img_nombre']) ?>" alt="Evidencia" class="img-fluid w-100 h-100 object-fit-cover hover-zoom">
                    </a>
                    <button type="button" onclick="eliminarImagen(<?= (int) $img['img_id'] ?>, <?= (int) $order['ot_id'] ?>)" class="btn btn-sm btn-danger position-absolute top-0 end-0 mt-2 me-3 p-0 rounded-circle shadow delete-img-btn" title="Eliminar imagen" aria-label="Eliminar imagen">
                        <i class="ti ti-x delete-img-icon" aria-hidden="true"></i>
                    </button>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- Formulario oculto para envío del correo -->
<form id="emailForm" action="<?= site_url('orders/email/' . $order['ot_id']) ?>" method="POST" class="d-none">
    <?= csrf_field() ?>
    <input type="hidden" name="recipient_email" id="recipient_email">
</form>

<!-- Formulario oculto para envío de parte de postes por correo -->
<form id="poleReportEmailForm" action="" method="POST" class="d-none">
    <?= csrf_field() ?>
    <input type="hidden" name="recipient_email" id="pole_recipient_email">
</form>

<!-- Modal Subir Imágenes (Dropzone) -->
<div class="modal fade" id="uploadImagesModal" tabindex="-1" aria-labelledby="uploadImagesModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header border-0 pb-0">
                <h5 class="modal-title" id="uploadImagesModalLabel">Adjuntar Imágenes</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <form action="<?= site_url('images/store') ?>" method="post" enctype="multipart/form-data" class="dropzone dropzone-custom" id="imagesDropzone" autocomplete="off">
                <?= csrf_field() ?>
                <input type="hidden" name="ot_id" value="<?= (int) $order['ot_id'] ?>">
                <div class="dz-message needsclick text-center p-4">
                    <i class="ti ti-upload fs-1 text-primary mb-3" aria-hidden="true"></i>
                    <h6 class="mb-2">Arrastra los archivos aquí o haz clic para subir</h6>
                    <span class="text-muted fs-3">Solo archivos de imagen permitidos</span>
                </div>
                <div class="fallback">
                    <input name="imagen" type="file" multiple accept="image/*" />
                </div>
            </form>
            <div class="modal-footer border-0 pt-0 justify-content-center gap-2 mt-3">
                <button type="button" class="btn btn-sm btn-dark px-3" data-bs-dismiss="modal">Cancelar</button>
                <button type="button" id="submitDropzone" class="btn btn-sm btn-primary px-3 d-inline-flex align-items-center gap-1">
                    <i class="ti ti-cloud-upload" aria-hidden="true"></i> Subir archivos
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Dropzone JS/CSS -->
<link rel="stylesheet" href="<?= base_url('assets/libs/dropzone/dist/min/dropzone.min.css') ?>">
<script src="<?= base_url('assets/libs/dropzone/dist/min/dropzone.min.js') ?>"></script>

<script>
function confirmarEliminacion(id) {
    Swal.fire({
        title: '¿Deseas eliminar la orden?',
        text: "¡ATENCIÓN! Se eliminarán también todas las imágenes y partes de postes asociados. Esta acción no se puede deshacer.",
        icon: 'warning',
        showCancelButton: true,
        reverseButtons: true,
        customClass: {
            confirmButton: 'btn btn-danger ms-2',
            cancelButton: 'btn btn-dark'
        },
        buttonsStyling: false,
        confirmButtonText: 'Sí, eliminar',
        cancelButtonText: 'Cancelar',
        background: 'var(--bs-card-bg)',
        color: 'var(--bs-heading-color)'
    }).then((result) => {
        if (result.isConfirmed) {
            const form = document.createElement('form');
            form.method = 'POST';
            form.action = "<?= site_url('orders/delete') ?>/" + id;

            const csrfInput = document.createElement('input');
            csrfInput.type = 'hidden';
            csrfInput.name = '<?= csrf_token() ?>';
            csrfInput.value = '<?= csrf_hash() ?>';

            form.appendChild(csrfInput);
            document.body.appendChild(form);
            form.submit();
        }
    });
}

function confirmarEnvioCorreo() {
    Swal.fire({
        title: 'Enviar Orden de Trabajo',
        text: 'Introduce la dirección de correo a la que deseas enviar los detalles de la orden Nº <?= esc($order['ot_numero'], 'js') ?>:',
        input: 'email',
        inputPlaceholder: 'correo@ejemplo.com',
        inputValue: '<?= esc(auth()->user()->getIdentities()[0]->secret ?? '', 'js') ?>',
        showCancelButton: true,
        confirmButtonText: 'Enviar',
        cancelButtonText: 'Cancelar',
        reverseButtons: true,
        customClass: {
            confirmButton: 'btn btn-primary ms-2',
            cancelButton: 'btn btn-dark'
        },
        buttonsStyling: false,
        background: 'var(--bs-card-bg)',
        color: 'var(--bs-heading-color)'
    }).then((result) => {
        if (result.isConfirmed && result.value) {
            document.getElementById('recipient_email').value = result.value;
            document.getElementById('emailForm').submit();
        }
    });
}

function enviarPartePosteCorreo(prId, poleNumber) {
    Swal.fire({
        title: 'Enviar Parte de Postes en PDF',
        text: 'Introduce el correo destinatario para enviar el PDF del Poste ' + poleNumber + ':',
        input: 'email',
        inputPlaceholder: 'correo@empresa.com',
        inputValue: '<?= esc(auth()->user()->getIdentities()[0]->secret ?? '', 'js') ?>',
        showCancelButton: true,
        confirmButtonText: 'Enviar PDF',
        cancelButtonText: 'Cancelar',
        reverseButtons: true,
        customClass: {
            confirmButton: 'btn btn-primary ms-2',
            cancelButton: 'btn btn-dark'
        },
        buttonsStyling: false,
        background: 'var(--bs-card-bg)',
        color: 'var(--bs-heading-color)'
    }).then((result) => {
        if (result.isConfirmed && result.value) {
            const form = document.getElementById('poleReportEmailForm');
            form.action = "<?= site_url('pole-reports/email') ?>/" + prId;
            document.getElementById('pole_recipient_email').value = result.value;
            form.submit();
        }
    });
}

function eliminarImagen(imgId, otId) {
    Swal.fire({
        title: '¿Eliminar imagen?',
        text: "Esta acción no se puede deshacer.",
        icon: 'warning',
        showCancelButton: true,
        reverseButtons: true,
        customClass: {
            confirmButton: 'btn btn-danger ms-2',
            cancelButton: 'btn btn-dark'
        },
        buttonsStyling: false,
        confirmButtonText: 'Sí, eliminar',
        cancelButtonText: 'Cancelar',
        background: 'var(--bs-card-bg)',
        color: 'var(--bs-heading-color)'
    }).then((result) => {
        if (result.isConfirmed) {
            const form = document.createElement('form');
            form.method = 'POST';
            form.action = "<?= site_url('images/delete') ?>/" + imgId;

            const csrfInput = document.createElement('input');
            csrfInput.type = 'hidden';
            csrfInput.name = '<?= csrf_token() ?>';
            csrfInput.value = '<?= csrf_hash() ?>';

            form.appendChild(csrfInput);
            document.body.appendChild(form);
            form.submit();
        }
    });
}

function convertToUppercase() {
    const textarea = document.getElementById('ot_txt');
    const start = textarea.selectionStart;
    const end = textarea.selectionEnd;

    const text = textarea.value;
    const urlRegex = /(https?:\/\/[^\s]+)/g;
    const parts = text.split(urlRegex);
    const result = parts.map(part => {
        if (part.match(urlRegex)) return part;
        return part.toUpperCase();
    }).join('');

    textarea.value = result;
    textarea.setSelectionRange(start, end);
    textarea.focus();
    if (typeof autoResizeTextarea === 'function') autoResizeTextarea(textarea);
}

function insertTemplate() {
    const selector = document.getElementById('template_selector');
    const textarea = document.getElementById('ot_txt');
    if (selector.value) {
        if (textarea.value.trim() !== '') {
            textarea.value += '\n' + selector.value;
        } else {
            textarea.value = selector.value;
        }
        selector.value = '';
        if (typeof autoResizeTextarea === 'function') autoResizeTextarea(textarea);
    }
}

function autoResizeTextarea(el) {
    el.style.overflow = 'hidden';
    el.style.height = 'auto';
    el.style.height = el.scrollHeight + 'px';
}

Dropzone.autoDiscover = false;

document.addEventListener('DOMContentLoaded', function() {
    const orderForm = document.getElementById('orderForm');
    if (orderForm) {
        orderForm.addEventListener('submit', function(e) {
            const textarea = document.getElementById('ot_txt');
            if (textarea && textarea.value.trim() !== '') {
                e.preventDefault();
                navigator.clipboard.writeText(textarea.value).finally(() => {
                    orderForm.submit();
                });
            }
        });
    }

    const tx = document.getElementById('ot_txt');
    if (tx) {
        tx.addEventListener('input', function() { autoResizeTextarea(this); });
        setTimeout(() => autoResizeTextarea(tx), 100);
    }

    // Dropzone para evidencias fotográficas
    if (document.getElementById('imagesDropzone')) {
        var myDropzone = new Dropzone('#imagesDropzone', {
            paramName: 'imagen',
            autoProcessQueue: false,
            uploadMultiple: false,
            parallelUploads: 5,
            maxFiles: 20,
            acceptedFiles: 'image/*',
            addRemoveLinks: true,
            dictRemoveFile: 'Quitar',
            dictCancelUpload: 'Cancelar',
            init: function() {
                var submitButton = document.querySelector('#submitDropzone');
                var dz = this;

                submitButton.addEventListener('click', function() {
                    if (dz.getQueuedFiles().length > 0) {
                        dz.processQueue();
                    } else {
                        Swal.fire({
                            title: 'Atención',
                            text: 'No has seleccionado ningún archivo.',
                            icon: 'info',
                            buttonsStyling: false,
                            customClass: { confirmButton: 'btn btn-primary' },
                            background: 'var(--bs-card-bg)',
                            color: 'var(--bs-heading-color)'
                        });
                    }
                });

                this.on('queuecomplete', function() {
                    location.reload();
                });

                this.on('error', function(file, response) {
                    if (typeof response === 'object' && response.error) {
                        Swal.fire({
                            title: 'Error',
                            text: response.error,
                            icon: 'error',
                            buttonsStyling: false,
                            customClass: { confirmButton: 'btn btn-primary' },
                            background: 'var(--bs-card-bg)',
                            color: 'var(--bs-heading-color)'
                        });
                    }
                });
            }
        });
    }

    // Validación de número de orden duplicado en tiempo real
    const inputNumero = document.getElementById('ot_numero');
    const feedback = document.getElementById('ot_numero_feedback');
    const submitBtn = orderForm ? orderForm.querySelector('button[type="submit"]') : null;
    const otId = '<?= (int) $order['ot_id'] ?>';
    let timeout = null;
    let currentCsrf = '<?= csrf_hash() ?>';

    if (inputNumero) {
        inputNumero.addEventListener('input', function() {
            clearTimeout(timeout);
            const numero = this.value.trim();

            if (numero.length < 3) {
                inputNumero.style.borderColor = '';
                if (feedback) feedback.classList.add('d-none');
                if (submitBtn) submitBtn.disabled = false;
                return;
            }

            timeout = setTimeout(() => {
                fetch('<?= site_url('orders/check-numero') ?>', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    body: new URLSearchParams({
                        '<?= csrf_token() ?>': currentCsrf,
                        'ot_numero': numero,
                        'ot_id': otId
                    })
                })
                .then(response => response.json())
                .then(data => {
                    if (data.csrfToken) {
                        currentCsrf = data.csrfToken;
                    }
                    if (data.status === 'error') {
                        inputNumero.style.borderColor = 'var(--bs-primary)';
                        if (feedback) {
                            if (data.order_id) {
                                feedback.innerHTML = `<a href="<?= site_url('orders/edit/') ?>${data.order_id}" class="text-primary text-decoration-none">${data.message}</a>`;
                            } else {
                                feedback.innerHTML = `<span class="text-danger">${data.message}</span>`;
                            }
                            feedback.classList.remove('d-none');
                        }
                        if (submitBtn) submitBtn.disabled = true;
                    } else {
                        inputNumero.style.borderColor = '';
                        if (feedback) feedback.classList.add('d-none');
                        if (submitBtn) submitBtn.disabled = false;
                    }
                })
                .catch(error => console.error('Error:', error));
            }, 500);
        });
    }
});
</script>
