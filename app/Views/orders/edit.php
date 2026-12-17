<!-- =====================================================================
     FORMULARIO DE EDICIÓN DE ORDEN (Estilo PACSLine / Modernize)
     ===================================================================== -->
<div class="card">
    <div class="card-header bg-primary-subtle d-flex justify-content-between align-items-center flex-wrap gap-2">
        <div class="d-flex align-items-center gap-2">
            <h5 class="mb-0 text-primary fw-semibold">Editar orden <?= esc($order['ot_numero']) ?></h5>
            <?php $editStatus = \App\Libraries\OrderCatalog::statusInfo($order['ot_estado'] ?? null); ?>
            <span class="badge <?= $editStatus['badge'] ?> fs-2 fw-semibold"><?= esc($editStatus['label']) ?></span>
        </div>
        <a href="<?= site_url('orders') ?>" class="btn btn-sm btn-outline-primary">
            <i class="ti ti-arrow-left me-1"></i>Volver
        </a>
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
                            <input type="text" class="form-control" id="ot_direccion" name="ot_direccion" value="<?= old('ot_direccion', $order['ot_direccion']) ?>">
                        </div>
                        <div class="col-md-4 mb-3">
                            <label for="ot_contacto" class="form-label">Teléfono</label>
                            <input type="tel" class="form-control" id="ot_contacto" name="ot_contacto" value="<?= old('ot_contacto', $order['ot_contacto'] ?? '') ?>">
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
                                    <?php foreach($templates as $tpl): ?>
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
                                        <i class="ti ti-barcode"></i><span class="d-none d-sm-inline ms-1">Escanear</span>
                                    </button>
                                    <button type="button" class="btn btn-sm btn-primary" onclick="convertToUppercase()">
                                        <i class="ti ti-letter-case-upper"></i><span class="d-none d-sm-inline ms-1">Mayúsculas</span>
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
                            <input type="number" step="0.01" class="form-control" id="ot_precio" name="ot_precio" value="<?= old('ot_precio', number_format($order['ot_precio'], 2, '.', '')) ?>">
                        </div>
                        <?php else: ?>
                        <div class="col-12 mb-3">
                            <label for="ot_precio" class="form-label">Importe (€)</label>
                            <input type="number" step="0.01" class="form-control" id="ot_precio" name="ot_precio" value="<?= old('ot_precio', number_format($order['ot_precio'], 2, '.', '')) ?>">
                        </div>
                        <?php endif; ?>
                    </div>

                    <div class="d-flex justify-content-center mt-4 gap-2 border-top pt-4">
                        <a href="<?= site_url('orders') ?>" class="btn btn-sm btn-dark px-3">
                            <i class="ti ti-x me-1"></i>Cancelar
                        </a>
                        <button type="button" onclick="confirmarEliminacion(<?= (int) $order['ot_id'] ?>)" class="btn btn-sm btn-danger px-3">
                            <i class="ti ti-trash me-1"></i>Eliminar
                        </button>
                        <button type="submit" class="btn btn-sm btn-primary px-3">
                            <i class="ti ti-device-floppy me-1"></i>Guardar
                        </button>
                    </div>
                </form>
    </div>
</div>

<script>
function confirmarEliminacion(id) {
    Swal.fire({
        title: '¿Deseas eliminar la orden?',
        text: "¡ATENCIÓN! Se eliminarán también todas las imágenes asociadas. Esta acción no se puede deshacer.",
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
    if(typeof autoResizeTextarea === 'function') autoResizeTextarea(textarea);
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
        selector.value = ''; // Reset
        if(typeof autoResizeTextarea === 'function') autoResizeTextarea(textarea);
    }
}

// Auto-resize para el textarea de comentarios
function autoResizeTextarea(el) {
    el.style.overflow = 'hidden';
    el.style.height = 'auto';
    el.style.height = el.scrollHeight + 'px';
}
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
        // Ajuste inicial si hay contenido cargado
        setTimeout(() => autoResizeTextarea(tx), 100);
    }

    // Validación de número de orden duplicado en tiempo real
    const inputNumero = document.getElementById('ot_numero');
    const feedback = document.getElementById('ot_numero_feedback');
    const submitBtn = document.querySelector('button[type="submit"]');
    const otId = '<?= $order['ot_id'] ?>';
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
                                feedback.innerHTML = `<a href="<?= site_url('orders/show/') ?>${data.order_id}" class="text-primary text-decoration-none">${data.message}</a>`;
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
            }, 500); // 500ms debounce
        });
    }
});
</script>
