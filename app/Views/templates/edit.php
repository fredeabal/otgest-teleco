<!-- =====================================================================
     FORMULARIO DE EDICIÓN DE PLANTILLA (Estilo PACSLine / Modernize)
     ===================================================================== -->
<div class="card">
    <div class="card-header bg-primary-subtle d-flex justify-content-between align-items-center">
        <h5 class="mb-0 text-primary fw-semibold">Editar plantilla</h5>
        <a href="<?= site_url('templates') ?>" class="btn btn-sm btn-outline-primary">
            <i class="ti ti-arrow-left me-1"></i>Volver
        </a>
    </div>

    <div class="card-body">
        <form action="<?= site_url('templates/update/' . $template['plantilla_id']) ?>" method="post" autocomplete="off">
            <?= csrf_field() ?>
            <div class="mb-3">
                <label for="plantilla_nombre" class="form-label fw-semibold">Nombre de la plantilla</label>
                <input type="text" class="form-control" id="plantilla_nombre" name="plantilla_nombre" placeholder="Ej. Cambio de CM" value="<?= old('plantilla_nombre', $template['plantilla_nombre']) ?>">
            </div>
            <div class="mb-4">
                <div class="d-flex justify-content-between align-items-end mb-2">
                    <label for="plantilla_txt" class="form-label fw-semibold mb-0">Contenido de la plantilla</label>
                    <button type="button" class="btn btn-sm btn-outline-primary" onclick="convertToUppercase()">
                        <i class="ti ti-letter-case-upper me-1"></i>Mayúsculas
                    </button>
                </div>
                <textarea class="form-control font-monospace" id="plantilla_txt" name="plantilla_txt" rows="8" placeholder="Escribe el texto de la plantilla..."><?= old('plantilla_txt', $template['plantilla_txt']) ?></textarea>
            </div>
            <div class="d-flex justify-content-center gap-2 mt-4 border-top pt-4">
                <a href="<?= site_url('templates') ?>" class="btn btn-sm btn-dark px-3">
                    <i class="ti ti-x me-1"></i>Cancelar
                </a>
                <button type="button" onclick="confirmarEliminacion(<?= (int) $template['plantilla_id'] ?>)" class="btn btn-sm btn-danger px-3">
                    <i class="ti ti-trash me-1"></i>Eliminar
                </button>
                <button type="submit" class="btn btn-sm btn-primary px-3">
                    <i class="ti ti-device-floppy me-1"></i>Guardar cambios
                </button>
            </div>
        </form>
    </div>
</div>

<script>
function confirmarEliminacion(id) {
    const isDark = document.documentElement.getAttribute('data-bs-theme') === 'dark';
    Swal.fire({
        title: '¿Deseas eliminar la plantilla?',
        text: 'Esta acción no se puede deshacer.',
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
        background: isDark ? '#0b1114' : '#f8f9fa',
        color: isDark ? '#ffffff' : '#0b1114'
    }).then((result) => {
        if (result.isConfirmed) {
            const form = document.createElement('form');
            form.method = 'POST';
            form.action = "<?= site_url('templates/delete') ?>/" + id;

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
    const txtArea = document.getElementById('plantilla_txt');
    if (txtArea) {
        txtArea.value = txtArea.value.toUpperCase();
    }
}
</script>
