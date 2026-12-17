<!-- =====================================================================
     FACTURACIÓN E INSTALACIONES (Estilo PACSLine / Modernize)
     ===================================================================== -->
<div class="card">
    <div class="card-header bg-primary-subtle d-flex justify-content-between align-items-center flex-wrap gap-2">
        <h5 class="mb-0 text-primary fw-semibold">Facturación e instalaciones</h5>
        <div class="d-flex align-items-center gap-2">
            <a href="<?= site_url('orders/billing/pdf?mes=' . $mes . '&year=' . $year . ($canViewAll && !empty($selectedUserId) ? '&user_id=' . $selectedUserId : '')) ?>" class="btn btn-sm btn-outline-primary" title="Descargar PDF">
                <i class="ti ti-file-type-pdf fs-4"></i> <span class="d-none d-md-inline ms-1">Descargar PDF</span>
            </a>
            <button type="button" onclick="confirmarEnvioCorreo()" class="btn btn-sm btn-primary" title="Enviar por correo">
                <i class="ti ti-mail fs-4"></i> <span class="d-none d-md-inline ms-1">Enviar por correo</span>
            </button>
        </div>
    </div>

    <div class="card-body">
        <!-- Filtros automáticos -->
        <?php $colClass = $canViewAll ? 'col-md-4' : 'col-md-6'; ?>
        <form id="billingFilterForm" action="<?= site_url('orders/billing') ?>" method="get" class="row g-3 mb-4">
            <div class="<?= $colClass ?>">
                <label for="year" class="form-label fs-2 fw-semibold">Año</label>
                <select class="form-select billing-auto-submit" id="year" name="year">
                    <?php
                    $currentYear = date('Y');
                    for ($y = $currentYear; $y >= $currentYear - 5; $y--):
                    ?>
                        <option value="<?= $y ?>" <?= ($year == $y) ? 'selected' : '' ?>><?= $y ?></option>
                    <?php endfor; ?>
                </select>
            </div>
            <div class="<?= $colClass ?>">
                <label for="mes" class="form-label fs-2 fw-semibold">Mes</label>
                <select class="form-select billing-auto-submit" id="mes" name="mes">
                    <?php foreach (\App\Libraries\OrderCatalog::months() as $key => $val): ?>
                        <option value="<?= $key ?>" <?= ($mes == $key) ? 'selected' : '' ?>><?= $val ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <?php if ($canViewAll): ?>
            <div class="col-md-4">
                <label for="user_id" class="form-label fs-2 fw-semibold">Técnico</label>
                <select class="form-select billing-auto-submit" id="user_id" name="user_id">
                    <option value="">Todos los técnicos</option>
                    <?php foreach ($users as $u): ?>
                        <option value="<?= $u->id ?>" <?= (!empty($selectedUserId) && $selectedUserId == $u->id) ? 'selected' : '' ?>><?= esc($u->username) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <?php endif; ?>
        </form>

        <!-- KPIs Resumen Financiero -->
        <div class="row g-3 mb-4">
            <div class="col-6 col-lg-3">
                <div class="card border shadow-sm h-100 mb-0">
                    <div class="card-body p-3">
                        <span class="text-muted fs-2 d-block mb-1">Total OTs del mes</span>
                        <h4 class="fw-bold mb-0 text-body"><?= count($orders) ?></h4>
                    </div>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="card border shadow-sm h-100 mb-0">
                    <div class="card-body p-3">
                        <span class="text-muted fs-2 d-block mb-1">Base imponible</span>
                        <h4 class="fw-bold mb-0 text-body"><?= number_format($subtotal, 2, ',', '.') ?> €</h4>
                    </div>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="card border shadow-sm h-100 mb-0">
                    <div class="card-body p-3">
                        <span class="text-muted fs-2 d-block mb-1">IVA (21%)</span>
                        <h4 class="fw-bold mb-0 text-body"><?= number_format($iva, 2, ',', '.') ?> €</h4>
                    </div>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="card border shadow-sm h-100 mb-0">
                    <div class="card-body p-3">
                        <span class="text-muted fs-2 d-block mb-1">Total facturado</span>
                        <h4 class="fw-bold mb-0 text-primary"><?= number_format($total, 2, ',', '.') ?> €</h4>
                    </div>
                </div>
            </div>
        </div>

        <!-- Vista Escritorio -->
        <div class="mb-4 border rounded-1 table-responsive d-none d-md-block">
            <table class="table text-nowrap mb-0 align-middle table-hover" id="billing-table">
                <thead>
                    <tr>
                        <th>Fecha</th>
                        <th>Número OT</th>
                        <th class="text-center">Operadora</th>
                        <th class="text-center">Tipo</th>
                        <th>Cliente</th>
                        <th class="text-end pe-3">Importe (€)</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($orders)): ?>
                        <?php foreach ($orders as $ord): ?>
                            <tr onclick="window.location='<?= site_url('orders/show/' . $ord['ot_id']) ?>'" class="cursor-pointer">
                                <td class="text-muted"><?= date('d/m/Y', strtotime($ord['ot_fecha'])) ?></td>
                                <td>
                                    <strong class="fw-semibold text-primary"><?= esc($ord['ot_numero']) ?></strong>
                                </td>
                                <td class="text-center text-muted">
                                    <?= esc($ord['ot_operadora'] ?: 'N/D') ?>
                                </td>
                                <td class="text-center">
                                    <span class="badge bg-primary-subtle text-primary border border-primary-subtle fs-2 fw-semibold"><?= esc($ord['ot_tipo']) ?></span>
                                </td>
                                <td class="text-muted">
                                    <div class="text-truncate billing-client-truncate" title="<?= esc($ord['ot_cliente']) ?>">
                                        <?= esc($ord['ot_cliente']) ?>
                                    </div>
                                </td>
                                <td class="text-end pe-3 fw-semibold text-body">
                                    <?= number_format($ord['ot_precio'], 2, ',', '.') ?> €
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="6" class="text-center py-4 text-muted">
                                <div class="py-3">
                                    <i class="ti ti-receipt-2 d-block mb-2 text-muted opacity-75 fs-2-5rem"></i>
                                    <span>No se encontraron instalaciones registradas en el mes seleccionado.</span>
                                </div>
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <!-- Vista Móvil (Tarjetas) -->
        <div class="d-block d-md-none" id="billing-cards">
            <?php if (empty($orders)): ?>
                <div class="text-center py-4 text-muted">
                    <i class="ti ti-receipt-2 d-block mb-2 text-muted opacity-75 fs-2-5rem"></i>
                    <span>No se encontraron instalaciones registradas en el mes seleccionado.</span>
                </div>
            <?php else: ?>
                <?php foreach ($orders as $ord): ?>
                <article class="card border shadow-sm mb-3 mobile-card-item order-mobile-card cursor-pointer" onclick="window.location='<?= site_url('orders/show/' . $ord['ot_id']) ?>'">
                    <div class="card-body p-3">
                        <div class="d-flex align-items-start justify-content-between gap-2">
                            <div class="min-w-0 flex-grow-1">
                                <div class="fw-semibold text-primary mb-1"><?= esc($ord['ot_numero']) ?></div>
                                <div class="text-muted small text-truncate"><?= esc($ord['ot_cliente']) ?></div>
                            </div>
                            <span class="fw-bold text-body text-nowrap"><?= number_format($ord['ot_precio'], 2, ',', '.') ?> €</span>
                        </div>
                        <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 order-mobile-footer">
                            <div class="d-flex align-items-center gap-2">
                                <span class="badge bg-primary-subtle text-primary border border-primary-subtle fs-2 fw-semibold"><?= esc($ord['ot_tipo']) ?></span>
                                <span class="text-muted small"><?= esc($ord['ot_operadora'] ?: 'N/D') ?></span>
                            </div>
                            <span class="text-muted small d-inline-flex align-items-center gap-1 text-nowrap">
                                <i class="ti ti-calendar fs-4"></i>
                                <span><?= date('d/m/Y', strtotime($ord['ot_fecha'])) ?></span>
                            </span>
                        </div>
                    </div>
                </article>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Formulario oculto para el envío del correo -->
<form id="emailForm" action="<?= site_url('orders/billing/email') ?>" method="post" class="d-none">
    <?= csrf_field() ?>
    <input type="hidden" name="mes" value="<?= esc($mes) ?>">
    <input type="hidden" name="year" value="<?= esc($year) ?>">
    <input type="hidden" name="email_destino" id="emailDestinoInput">
    <?php if ($canViewAll && !empty($selectedUserId)): ?>
        <input type="hidden" name="user_id" value="<?= esc($selectedUserId) ?>">
    <?php endif; ?>
</form>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const form = document.getElementById('billingFilterForm');
    document.querySelectorAll('.billing-auto-submit').forEach(function(select) {
        select.addEventListener('change', function() {
            form.submit();
        });
    });
});

function confirmarEnvioCorreo() {
    const isDark = document.documentElement.getAttribute('data-bs-theme') === 'dark';
    Swal.fire({
        title: 'Enviar Reporte Mensual',
        text: 'Introduce la dirección de correo a la que deseas enviar la facturación mensual de este periodo (PDF adjunto):',
        input: 'email',
        inputPlaceholder: 'correo@ejemplo.com',
        inputValue: '<?= esc(auth()->user()->getIdentities()[0]->secret ?? '', 'js') ?>',
        showCancelButton: true,
        confirmButtonText: 'Enviar',
        cancelButtonText: 'Cancelar',
        reverseButtons: true,
        background: isDark ? '#0b1114' : '#f8f9fa',
        color: isDark ? '#ffffff' : '#0b1114',
        customClass: {
            confirmButton: 'btn btn-primary ms-2',
            cancelButton: 'btn btn-dark'
        },
        buttonsStyling: false,
        inputValidator: (value) => {
            if (!value) {
                return '¡Debes escribir un correo electrónico!';
            }
            const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            if (!emailRegex.test(value)) {
                return 'Por favor, introduce un correo electrónico válido.';
            }
        }
    }).then((result) => {
        if (result.isConfirmed && result.value) {
            Swal.fire({
                title: 'Enviando Reporte...',
                text: 'Por favor, espera un momento.',
                allowOutsideClick: false,
                background: isDark ? '#0b1114' : '#f8f9fa',
                color: isDark ? '#ffffff' : '#0b1114',
                didOpen: () => {
                    Swal.showLoading();
                }
            });
            document.getElementById('emailDestinoInput').value = result.value;
            document.getElementById('emailForm').submit();
        }
    });
}
</script>
