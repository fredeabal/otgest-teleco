<!-- =====================================================================
     LISTADO DE ÓRDENES DE TRABAJO (Estilo PACSLine / Modernize)
     ===================================================================== -->
<?php
$hasActiveFilters = !empty($search) || !empty($operadora) || (isset($estado) && $estado !== '') || (isset($imputada) && $imputada !== '') || !empty($tipo) || !empty($fecha_desde) || !empty($fecha_hasta) || !empty($usuario);
$hasAdvancedFilters = !empty($operadora) || (isset($estado) && $estado !== '') || (isset($imputada) && $imputada !== '') || !empty($tipo) || !empty($fecha_desde) || !empty($fecha_hasta) || !empty($usuario);
?>

<div class="card">
    <div class="card-header bg-primary-subtle d-flex justify-content-between align-items-center">
        <h5 class="mb-0 text-primary fw-semibold">Listado de órdenes de trabajo</h5>
        <a href="<?= site_url('orders/create') ?>" class="btn btn-sm btn-primary" title="Nueva orden">
            <i class="ti ti-plus fs-4"></i> <span class="d-none d-md-inline ms-1">Nueva orden</span>
        </a>
    </div>

    <div class="card-body">
        <form method="GET" action="<?= site_url('orders') ?>" id="ordersFilterForm" autocomplete="off">
            <div class="input-group flex-nowrap mb-3">
                <span class="input-group-text"><i class="ti ti-search"></i></span>
                <input type="text" name="search" id="search-orders" class="form-control" placeholder="Buscar por nº OT, cliente, operadora o teléfono..." value="<?= isset($search) ? esc($search) : '' ?>">
                <button type="button" class="input-group-text text-muted" data-bs-toggle="collapse" data-bs-target="#advancedFilters" aria-expanded="<?= $hasAdvancedFilters ? 'true' : 'false' ?>" aria-controls="advancedFilters" title="Filtros avanzados">
                    <i class="ti ti-adjustments-horizontal"></i>
                </button>
                <?php if ($hasActiveFilters): ?>
                    <a href="<?= site_url('orders') ?>" class="input-group-text text-muted text-decoration-none" title="Limpiar filtros" aria-label="Limpiar filtros">
                        <i class="ti ti-x"></i>
                    </a>
                <?php endif; ?>
            </div>

            <!-- Filtros Avanzados -->
            <div class="collapse <?= $hasAdvancedFilters ? 'show' : '' ?> mb-4" id="advancedFilters">
                <div class="row g-3">
                    <div class="col-md-3">
                        <label class="form-label fs-2 fw-semibold" for="filter-operadora">Operadora</label>
                        <select class="form-select filter-select" id="filter-operadora" name="operadora">
                            <option value="">Todas las operadoras</option>
                            <?php foreach (\App\Libraries\OrderCatalog::operators() as $op): ?>
                                <option value="<?= $op ?>" <?= (isset($operadora) && $operadora == $op) ? 'selected' : '' ?>><?= $op ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label fs-2 fw-semibold" for="filter-estado">Estado</label>
                        <select class="form-select filter-select" id="filter-estado" name="estado">
                            <option value="">Todos los estados</option>
                            <?php foreach (\App\Libraries\OrderCatalog::statuses() as $code => $info): ?>
                                <option value="<?= $code ?>" <?= (isset($estado) && $estado === (string) $code) ? 'selected' : '' ?>><?= esc($info['label']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label fs-2 fw-semibold" for="filter-imputada">Imputación</label>
                        <select class="form-select filter-select" id="filter-imputada" name="imputada">
                            <option value="">Todas</option>
                            <option value="1" <?= (isset($imputada) && $imputada === '1') ? 'selected' : '' ?>>Imputadas</option>
                            <option value="0" <?= (isset($imputada) && $imputada === '0') ? 'selected' : '' ?>>Sin imputar</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label fs-2 fw-semibold" for="filter-tipo">Tipo</label>
                        <select class="form-select filter-select" id="filter-tipo" name="tipo">
                            <option value="">Todos los tipos</option>
                            <?php foreach (\App\Libraries\OrderCatalog::workTypes() as $val => $label): ?>
                                <option value="<?= $val ?>" <?= (isset($tipo) && $tipo == $val) ? 'selected' : '' ?>><?= esc($label) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <?php $dateColClass = auth()->user()->can('orders.view_all') ? 'col-md-4' : 'col-md-6'; ?>
                    <div class="<?= $dateColClass ?>">
                        <label class="form-label fs-2 fw-semibold" for="filter-fecha-desde">Fecha desde</label>
                        <div class="input-group flex-nowrap">
                            <span class="input-group-text"><i class="ti ti-calendar"></i></span>
                            <input type="text" class="form-control filter-input datepicker-input" id="filter-fecha-desde" name="fecha_desde" placeholder="dd/mm/aaaa" value="<?= isset($fecha_desde) ? esc($fecha_desde) : '' ?>" autocomplete="off">
                        </div>
                    </div>
                    <div class="<?= $dateColClass ?>">
                        <label class="form-label fs-2 fw-semibold" for="filter-fecha-hasta">Fecha hasta</label>
                        <div class="input-group flex-nowrap">
                            <span class="input-group-text"><i class="ti ti-calendar"></i></span>
                            <input type="text" class="form-control filter-input datepicker-input" id="filter-fecha-hasta" name="fecha_hasta" placeholder="dd/mm/aaaa" value="<?= isset($fecha_hasta) ? esc($fecha_hasta) : '' ?>" autocomplete="off">
                        </div>
                    </div>
                    <?php if (auth()->user()->can('orders.view_all')): ?>
                        <div class="col-md-4">
                            <label class="form-label fs-2 fw-semibold" for="filter-usuario">Técnico</label>
                            <select class="form-select filter-select" id="filter-usuario" name="usuario">
                                <option value="">Todos los técnicos</option>
                                <?php foreach ($users as $usr): ?>
                                    <option value="<?= $usr->id ?>" <?= (isset($usuario) && $usuario == $usr->id) ? 'selected' : '' ?>><?= esc($usr->username) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </form>

        <div id="orders-list-container">
            <?php $colSpan = auth()->user()->can('orders.view_all') ? 7 : 6; ?>

            <!-- Vista Escritorio -->
            <div class="mb-4 border rounded-1 table-responsive d-none d-md-block">
                <table class="table text-nowrap mb-0 align-middle table-hover" id="orders-table">
                    <thead>
                        <tr>
                            <th>Fecha</th>
                            <th>Nº OT</th>
                            <th class="text-center">Tipo</th>
                            <?php if (auth()->user()->can('orders.view_all')): ?>
                                <th>Técnico</th>
                            <?php endif; ?>
                            <th>Cliente</th>
                            <th class="text-center">Estado</th>
                            <th class="text-end pe-3">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($orders)): ?>
                            <tr>
                                <td colspan="<?= $colSpan ?>" class="text-center py-4 text-muted">
                                    <div class="py-3">
                                        <i class="ti ti-briefcase d-block mb-2 text-muted opacity-75 fs-2-5rem"></i>
                                        <span><?= !empty($search) ? 'No se encontraron órdenes para tu búsqueda.' : 'No se encontraron órdenes de trabajo.' ?></span>
                                    </div>
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($orders as $order):
                                $logoFile    = \App\Libraries\OrderCatalog::operatorLogoFile($order['ot_operadora'] ?? null);
                                $statusInfo  = \App\Libraries\OrderCatalog::statusInfo($order['ot_estado'] ?? null);
                                $statusBadge = $statusInfo['badge'];
                                $statusText  = $statusInfo['label'];
                            ?>
                            <tr onclick="window.location='<?= site_url('orders/edit/' . $order['ot_id']) ?>'" class="cursor-pointer">
                                <td class="text-muted"><?= esc(date('d/m/Y', strtotime($order['ot_fecha']))) ?></td>
                                <td>
                                    <div class="d-flex align-items-center gap-2">
                                        <?php if ($logoFile): ?>
                                            <img src="<?= base_url('assets/images/operators/' . $logoFile) ?>" alt="<?= esc($order['ot_operadora']) ?>" class="operator-icon-sm" title="<?= esc($order['ot_operadora']) ?>">
                                        <?php endif; ?>
                                        <strong class="fw-semibold text-body"><?= esc($order['ot_numero']) ?></strong>
                                    </div>
                                </td>
                                <td class="text-center">
                                    <span class="badge bg-primary-subtle text-primary border border-primary-subtle fs-2 fw-semibold"><?= esc($order['ot_tipo']) ?></span>
                                </td>
                                <?php if (auth()->user()->can('orders.view_all')): ?>
                                    <td class="text-muted"><?= esc($order['username'] ?? 'Sistema') ?></td>
                                <?php endif; ?>
                                <td class="text-muted">
                                    <div class="text-truncate order-client-truncate" title="<?= esc($order['ot_cliente']) ?>">
                                        <?= esc($order['ot_cliente']) ?>
                                    </div>
                                </td>
                                <td class="text-center">
                                    <span class="badge <?= $statusBadge ?> fs-2 fw-semibold"><?= $statusText ?></span>
                                </td>
                                <td class="text-end pe-3" onclick="event.stopPropagation();">
                                    <div class="dropdown dropstart d-inline-block">
                                        <button class="btn btn-link text-muted p-1 d-inline-block border-0 shadow-none text-decoration-none" type="button" data-bs-toggle="dropdown" aria-expanded="false" data-bs-popper-config='{"strategy":"fixed"}' title="Acciones" aria-label="Acciones">
                                            <i class="ti ti-dots-vertical fs-6"></i>
                                        </button>
                                        <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                                            <li>
                                                <a class="dropdown-item d-flex align-items-center gap-2" href="<?= site_url('orders/edit/' . $order['ot_id']) ?>">
                                                    <i class="ti ti-pencil fs-5"></i> Abrir / Editar
                                                </a>
                                            </li>
                                            <li>
                                                <a class="dropdown-item d-flex align-items-center gap-2" href="<?= site_url('pole-reports/create?order_id=' . $order['ot_id']) ?>">
                                                    <i class="ti ti-shield-check fs-5"></i> Parte de postes
                                                </a>
                                            </li>
                                        </ul>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <!-- Vista Móvil (Tarjetas) -->
            <div class="d-block d-md-none" id="orders-cards">
                <?php if (empty($orders)): ?>
                    <div class="text-center py-4 text-muted">
                        <i class="ti ti-briefcase d-block mb-2 text-muted opacity-75 fs-2-5rem"></i>
                        <span><?= !empty($search) ? 'No se encontraron órdenes para tu búsqueda.' : 'No se encontraron órdenes de trabajo.' ?></span>
                    </div>
                <?php else: ?>
                    <?php foreach ($orders as $order):
                        $logoFile    = \App\Libraries\OrderCatalog::operatorLogoFile($order['ot_operadora'] ?? null);
                        $statusInfo  = \App\Libraries\OrderCatalog::statusInfo($order['ot_estado'] ?? null);
                        $statusBadge = $statusInfo['badge'];
                        $statusText  = $statusInfo['label'];
                    ?>
                    <article class="card border shadow-sm mb-3 mobile-card-item order-mobile-card cursor-pointer" onclick="window.location='<?= site_url('orders/edit/' . $order['ot_id']) ?>'">
                        <div class="card-body p-3">
                            <div class="d-flex align-items-start justify-content-between gap-2">
                                <div class="min-w-0 flex-grow-1">
                                    <div class="d-flex align-items-center gap-2 mb-1">
                                        <?php if ($logoFile): ?>
                                            <img src="<?= base_url('assets/images/operators/' . $logoFile) ?>" alt="<?= esc($order['ot_operadora']) ?>" class="operator-icon-sm">
                                        <?php endif; ?>
                                        <span class="fw-semibold text-body"><?= esc($order['ot_numero']) ?></span>
                                    </div>
                                    <div class="text-muted small text-truncate"><?= esc($order['ot_cliente']) ?></div>
                                    <?php if (auth()->user()->can('orders.view_all')): ?>
                                        <div class="text-muted text-xs mt-1">
                                            <i class="ti ti-user me-1"></i><?= esc($order['username'] ?? 'Sistema') ?>
                                        </div>
                                    <?php endif; ?>
                                </div>
                                <div class="d-flex align-items-center gap-1 flex-shrink-0" onclick="event.stopPropagation();">
                                    <div class="dropdown dropstart">
                                        <button type="button" class="btn btn-link text-muted p-1 d-inline-flex align-items-center justify-content-center border-0 shadow-none text-decoration-none" data-bs-toggle="dropdown" data-bs-popper-config='{"strategy":"fixed"}' aria-expanded="false" aria-label="Acciones">
                                            <i class="ti ti-dots-vertical fs-6"></i>
                                        </button>
                                        <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                                            <li>
                                                <a class="dropdown-item d-flex align-items-center gap-2" href="<?= site_url('orders/edit/' . $order['ot_id']) ?>">
                                                    <i class="ti ti-pencil fs-5"></i> Abrir / Editar
                                                </a>
                                            </li>
                                            <li>
                                                <a class="dropdown-item d-flex align-items-center gap-2" href="<?= site_url('pole-reports/create?order_id=' . $order['ot_id']) ?>">
                                                    <i class="ti ti-shield-check fs-5"></i> Parte de postes
                                                </a>
                                            </li>
                                        </ul>
                                    </div>
                                </div>
                            </div>

                            <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 order-mobile-footer">
                                <div class="d-flex align-items-center gap-2 flex-wrap">
                                    <span class="badge bg-primary-subtle text-primary border border-primary-subtle fs-2 fw-semibold"><?= esc($order['ot_tipo']) ?></span>
                                    <span class="badge <?= $statusBadge ?> fs-2 fw-semibold"><?= $statusText ?></span>
                                </div>
                                <span class="text-muted small d-inline-flex align-items-center gap-1 text-nowrap">
                                    <i class="ti ti-calendar fs-4"></i>
                                    <span><?= esc(date('d/m/Y', strtotime($order['ot_fecha']))) ?></span>
                                </span>
                            </div>
                        </div>
                    </article>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>

            <?php if (isset($pager) && $pager->getPageCount() > 1): ?>
                <?= $pager->links() ?>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const searchInput = document.getElementById('search-orders');
    const filterSelects = document.querySelectorAll('.filter-select, .filter-input');
    const form = document.getElementById('ordersFilterForm');
    const container = document.getElementById('orders-list-container');
    let debounceTimer;

    form.addEventListener('submit', function(e) {
        e.preventDefault();
        performSearch();
    });

    searchInput.addEventListener('input', function() {
        clearTimeout(debounceTimer);
        debounceTimer = setTimeout(performSearch, 350);
    });

    filterSelects.forEach(function(el) {
        el.addEventListener('change', performSearch);
    });

    function performSearch() {
        const query = searchInput.value;
        const operadora = document.getElementById('filter-operadora').value;
        const estado = document.getElementById('filter-estado').value;
        const tipo = document.getElementById('filter-tipo').value;
        const imputada = document.getElementById('filter-imputada').value;
        const fechaDesde = document.getElementById('filter-fecha-desde').value;
        const fechaHasta = document.getElementById('filter-fecha-hasta').value;
        const usuarioEl = document.getElementById('filter-usuario');
        const usuario = usuarioEl ? usuarioEl.value : '';

        const url = new URL(form.action);
        const params = {
            search: query.trim(),
            operadora: operadora,
            estado: estado,
            tipo: tipo,
            imputada: imputada,
            fecha_desde: fechaDesde,
            fecha_hasta: fechaHasta,
            usuario: usuario
        };

        Object.keys(params).forEach(function(key) {
            if (params[key] !== '') {
                url.searchParams.set(key, params[key]);
            } else {
                url.searchParams.delete(key);
            }
        });

        container.style.opacity = '0.5';
        container.style.pointerEvents = 'none';

        fetch(url.toString(), {
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        })
        .then(response => response.text())
        .then(html => {
            const parser = new DOMParser();
            const doc = parser.parseFromString(html, 'text/html');
            const newContainer = doc.getElementById('orders-list-container');
            if (newContainer) {
                container.innerHTML = newContainer.innerHTML;
            }
            window.history.replaceState({}, '', url.toString());
        })
        .catch(err => console.error('Error en búsqueda AJAX:', err))
        .finally(() => {
            container.style.opacity = '1';
            container.style.pointerEvents = 'auto';
        });
    }
});
</script>
