<!-- =====================================================================
     CABECERA Y BREADCRUMB (NAVEGACIÓN)
     ===================================================================== -->
<div class="card border shadow-none position-relative overflow-hidden mb-4">
  <div class="card-body px-4 py-3">
    <div class="row align-items-center">
      <div class="col-12">
        <h4 class="fw-semibold mb-8">Nueva Orden</h4>
        <nav aria-label="breadcrumb">
          <ol class="breadcrumb">
            <li class="breadcrumb-item">
              <a class="text-muted text-decoration-none" href="<?= site_url() ?>">Inicio</a>
            </li>
            <li class="breadcrumb-item">
              <a class="text-muted text-decoration-none" href="<?= site_url('orders') ?>">Órdenes</a>
            </li>
            <li class="breadcrumb-item" aria-current="page">Crear</li>
          </ol>
        </nav>
      </div>
    </div>
  </div>
</div>

<!-- =====================================================================
     FORMULARIO DE CREACIÓN DE ORDEN
     ===================================================================== -->
<div class="row">
    <div class="col-12">
        <div class="card">
            <div class="card-body">
                <form action="<?= site_url('orders/store') ?>" method="post" autocomplete="off" id="orderForm">
                    <?= csrf_field() ?>
                    <div class="row">
                        <div class="col-md-4 mb-3">
                            <label for="ot_operadora" class="form-label">Operadora</label>
                            <select class="form-select" id="ot_operadora" name="ot_operadora">
                                <option value="">Seleccione...</option>
                                <?php 
                                    $operadoras = ['DIGI', 'FINETWORK', 'JAZZTEL', 'LOWI', 'MASMOVIL', 'MOVISTAR', 'O2', 'ORANGE', 'PEPEPHONE', 'R-CABLE', 'VIRGIN', 'VODAFONE', 'YOIGO'];
                                    $selected_op = old('ot_operadora');
                                    foreach($operadoras as $op): 
                                ?>
                                    <option value="<?= $op ?>" <?= ($selected_op == $op) ? 'selected' : '' ?>><?= $op ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label for="ot_numero" class="form-label">Número de Orden</label>
                            <input type="text" class="form-control" id="ot_numero" name="ot_numero" value="<?= old('ot_numero') ?>">
                            <div id="ot_numero_feedback" class="text-primary mt-1 d-none feedback-sm"></div>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label for="ot_tipo" class="form-label">Tipo de Trabajo</label>
                            <select class="form-select" id="ot_tipo" name="ot_tipo">
                                <option value="">Seleccione...</option>
                                <?php 
                                    $tipos = [
                                        'INSTALACION' => 'Instalación', 
                                        'AVERIA' => 'Avería', 
                                        'MODIFICACION' => 'Modificación', 
                                        'TRASLADO' => 'Traslado', 
                                        'BAJA' => 'Baja', 
                                        'AUDITORIA' => 'Auditoría', 
                                        'PORTABILIDAD' => 'Portabilidad'
                                    ];
                                    $selected_tipo = old('ot_tipo');
                                    foreach($tipos as $val => $label): 
                                ?>
                                    <option value="<?= $val ?>" <?= ($selected_tipo == $val) ? 'selected' : '' ?>><?= $label ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="col-md-4 mb-3">
                            <label for="ot_cliente" class="form-label">Cliente</label>
                            <input type="text" class="form-control" id="ot_cliente" name="ot_cliente" value="<?= old('ot_cliente') ?>">
                        </div>
                        <div class="col-md-4 mb-3">
                            <label for="ot_direccion" class="form-label">Dirección</label>
                            <input type="text" class="form-control" id="ot_direccion" name="ot_direccion" value="<?= old('ot_direccion') ?>">
                        </div>
                        <div class="col-md-4 mb-3">
                            <label for="ot_contacto" class="form-label">Teléfono</label>
                            <input type="tel" class="form-control" id="ot_contacto" name="ot_contacto" value="<?= old('ot_contacto') ?>">
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label for="ot_estado" class="form-label">Estado de la Orden</label>
                            <?php $estado = old('ot_estado', 1); ?>
                            <select class="form-select" id="ot_estado" name="ot_estado">
                                <option value="1" <?= ($estado == 1) ? 'selected' : '' ?>>Finalizada</option>
                                <option value="2" <?= ($estado == 2) ? 'selected' : '' ?>>Escalada</option>
                                <option value="3" <?= ($estado == 3) ? 'selected' : '' ?>>Incidencia</option>
                                <option value="4" <?= ($estado == 4) ? 'selected' : '' ?>>Anulada</option>
                            </select>
                        </div>
                        <div class="col-md-6 mb-3">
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
                            <textarea class="form-control font-monospace" id="ot_txt" name="ot_txt" rows="6"><?= old('ot_txt') ?></textarea>
                        </div>

                        <div class="col-12 mb-4">
                            <div class="form-check form-switch px-4 py-3">
                                <input class="form-check-input switch-custom-size" type="checkbox" role="switch" id="ot_imputada" name="ot_imputada" value="1" <?= (old('ot_imputada') == 1) ? 'checked' : '' ?>>
                                <label class="form-check-label text-body ms-2 pt-0 fw-semibold cursor-pointer" for="ot_imputada">
                                    Orden Imputada en Almacén
                                </label>
                            </div>
                        </div>

                        <div class="col-md-4 mb-3">
                            <label for="ot_precio" class="form-label">Importe (€)</label>
                            <input type="number" step="0.01" min="0" class="form-control" id="ot_precio" name="ot_precio" value="<?= old('ot_precio', '0.00') ?>">
                        </div>
                    </div>

                    <div class="d-flex justify-content-center mt-4 gap-2 border-top pt-4">
                        <a href="<?= site_url('orders') ?>" class="btn btn-outline-primary px-4">
                            <i class="ti ti-arrow-left"></i><span class="d-none d-sm-inline ms-1">Cancelar</span>
                        </a>
                        <button type="submit" class="btn btn-primary px-4">
                            <i class="ti ti-device-floppy"></i><span class="d-none d-sm-inline ms-1">Guardar</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
/**
 * Convierte el texto del textarea de comentarios a mayúsculas, 
 * exceptuando las URLs para no romper los enlaces.
 */
function convertToUppercase() {
    const textarea = document.getElementById('ot_txt');
    const start = textarea.selectionStart; // Guardar posición del cursor
    const end = textarea.selectionEnd;

    const text = textarea.value;
    // Expresión regular para identificar URLs
    const urlRegex = /(https?:\/\/[^\s]+)/g;
    const parts = text.split(urlRegex);
    
    // Procesar cada parte: si es URL se mantiene, si no, se pasa a mayúsculas
    const result = parts.map(part => {
        if (part.match(urlRegex)) return part;
        return part.toUpperCase();
    }).join('');

    textarea.value = result;
    // Restaurar posición del cursor
    textarea.setSelectionRange(start, end);
    textarea.focus();
    
    // Auto-ajustar altura después del cambio
    if(typeof autoResizeTextarea === 'function') autoResizeTextarea(textarea);
}

/**
 * Inserta el contenido de la plantilla seleccionada en el textarea de comentarios.
 * Si ya hay texto, lo añade en una nueva línea.
 */
function insertTemplate() {
    const selector = document.getElementById('template_selector');
    const textarea = document.getElementById('ot_txt');
    
    if (selector.value) {
        // Añadir con salto de línea si el textarea no está vacío
        if (textarea.value.trim() !== '') {
            textarea.value += '\n' + selector.value;
        } else {
            textarea.value = selector.value;
        }
        selector.value = ''; // Resetear el selector
        
        // Auto-ajustar altura
        if(typeof autoResizeTextarea === 'function') autoResizeTextarea(textarea);
    }
}

/**
 * Ajusta dinámicamente la altura del textarea según su contenido (auto-resize).
 * @param {HTMLElement} el El elemento textarea
 */
function autoResizeTextarea(el) {
    el.style.overflow = 'hidden';
    el.style.height = 'auto';
    el.style.height = el.scrollHeight + 'px';
}

document.addEventListener('DOMContentLoaded', function() {
    // ---------------------------------------------------------------------
    // Copiar comentarios al portapapeles antes de enviar el formulario
    // ---------------------------------------------------------------------
    const orderForm = document.getElementById('orderForm');
    if (orderForm) {
        orderForm.addEventListener('submit', function(e) {
            const textarea = document.getElementById('ot_txt');
            if (textarea && textarea.value.trim() !== '') {
                e.preventDefault(); // Pausar el envío nativo
                // Intentar copiar al portapapeles y luego enviar el formulario
                navigator.clipboard.writeText(textarea.value).finally(() => {
                    orderForm.submit();
                });
            }
        });
    }

    // ---------------------------------------------------------------------
    // Inicialización del auto-resize para el textarea de comentarios
    // ---------------------------------------------------------------------
    const tx = document.getElementById('ot_txt');
    if (tx) {
        tx.addEventListener('input', function() { autoResizeTextarea(this); });
        // Ajuste inicial por si hay contenido pre-cargado (ej. validation old data)
        setTimeout(() => autoResizeTextarea(tx), 100);
    }

    // ---------------------------------------------------------------------
    // Validación de número de orden duplicado mediante AJAX (tiempo real)
    // ---------------------------------------------------------------------
    const inputNumero = document.getElementById('ot_numero');
    const feedback = document.getElementById('ot_numero_feedback');
    const submitBtn = document.querySelector('button[type="submit"]');
    let timeout = null;
    let currentCsrf = '<?= csrf_hash() ?>'; // Token inicial CSRF

    if (inputNumero) {
        inputNumero.addEventListener('input', function() {
            clearTimeout(timeout);
            const numero = this.value.trim();
            
            // Si tiene menos de 3 caracteres, limpiar estados de error
            if (numero.length < 3) {
                inputNumero.style.borderColor = '';
                if (feedback) feedback.classList.add('d-none');
                if (submitBtn) submitBtn.disabled = false;
                return;
            }

            // Debounce de 500ms para evitar múltiples peticiones seguidas
            timeout = setTimeout(() => {
                fetch('<?= site_url('orders/check-numero') ?>', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    body: new URLSearchParams({
                        '<?= csrf_token() ?>': currentCsrf,
                        'ot_numero': numero
                    })
                })
                .then(response => response.json())
                .then(data => {
                    // Actualizamos el token para la siguiente llamada AJAX si se proporcionó uno nuevo
                    if (data.csrfToken) {
                        currentCsrf = data.csrfToken; 
                    }
                    
                    if (data.status === 'error') {
                        // Número de orden duplicado: marcar error y bloquear submit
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
                        // Número de orden válido: limpiar estado de error y desbloquear submit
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
