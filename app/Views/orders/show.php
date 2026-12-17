<!-- =====================================================================
     DETALLE DE LA ORDEN (Estilo PACSLine / Modernize)
     ===================================================================== -->
<div class="card mb-4">
    <div class="card-header bg-primary-subtle d-flex justify-content-between align-items-center flex-wrap gap-2">
        <div class="d-flex align-items-center gap-2">
            <?php
                $logoFile   = \App\Libraries\OrderCatalog::operatorLogoFile($order['ot_operadora'] ?? null);
                $showStatus = \App\Libraries\OrderCatalog::statusInfo($order['ot_estado'] ?? null);
            ?>
            <?php if ($logoFile): ?>
                <img src="<?= base_url('assets/images/operators/' . $logoFile) ?>" alt="<?= esc($order['ot_operadora']) ?>" class="operator-icon-sm" title="<?= esc($order['ot_operadora']) ?>">
            <?php endif; ?>
            <h5 class="mb-0 text-primary fw-semibold">OT <?= esc($order['ot_numero']) ?></h5>
            <span class="badge <?= $showStatus['badge'] ?> fs-2 fw-semibold"><?= esc($showStatus['label']) ?></span>
        </div>

        <div class="d-flex align-items-center gap-2">
            <?php if (!empty($prevOrder)): ?>
                <a href="<?= site_url('orders/show/' . $prevOrder['ot_id']) ?>" class="btn btn-sm btn-outline-primary" title="Anterior (OT <?= esc($prevOrder['ot_numero']) ?>)">
                    <i class="ti ti-chevron-left fs-4"></i>
                </a>
            <?php endif; ?>
            <?php if (!empty($nextOrder)): ?>
                <a href="<?= site_url('orders/show/' . $nextOrder['ot_id']) ?>" class="btn btn-sm btn-outline-primary" title="Siguiente (OT <?= esc($nextOrder['ot_numero']) ?>)">
                    <i class="ti ti-chevron-right fs-4"></i>
                </a>
            <?php endif; ?>
            <a href="<?= site_url('orders') ?>" class="btn btn-sm btn-outline-primary">
                <i class="ti ti-arrow-left me-1"></i>Volver
            </a>
        </div>
    </div>
    <div class="card-body">

                <div class="row">
                    <div class="col-md-4 mb-3">
                        <label class="form-label text-muted font-size-13">Operadora</label>
                        <input type="text" class="form-control" disabled value="<?= htmlspecialchars($order['ot_operadora'] ?? '') ?>">
                    </div>
                    <div class="col-md-4 mb-3">
                        <label class="form-label text-muted font-size-13">Número de Orden</label>
                        <input type="text" class="form-control" disabled value="<?= htmlspecialchars($order['ot_numero']) ?>">
                    </div>
                    <div class="col-md-4 mb-3">
                        <label class="form-label text-muted font-size-13">Tipo de Trabajo</label>
                        <input type="text" class="form-control" disabled value="<?= htmlspecialchars($order['ot_tipo']) ?>">
                    </div>

                    <div class="col-md-4 mb-3">
                        <label class="form-label text-muted font-size-13">Cliente</label>
                        <input type="text" class="form-control" disabled value="<?= htmlspecialchars($order['ot_cliente']) ?>">
                    </div>
                    <div class="col-md-4 mb-3">
                        <label class="form-label text-muted font-size-13">Dirección</label>
                        <div class="input-group">
                            <input type="text" class="form-control" disabled value="<?= htmlspecialchars($order['ot_direccion']) ?>">
                            <a href="https://www.google.es/maps?q=<?= urlencode($order['ot_direccion']) ?>" target="_blank" class="btn bg-primary-subtle text-primary d-flex align-items-center justify-content-center" title="Ver en Maps">
                                <i class="ti ti-map-pin"></i>
                            </a>
                        </div>
                    </div>
                    <div class="col-md-4 mb-3">
                        <label class="form-label text-muted font-size-13">Teléfono</label>
                        <div class="input-group">
                            <input type="text" class="form-control" disabled value="<?= htmlspecialchars($order['ot_contacto'] ?? 'N/D') ?>">
                            <?php if(!empty($order['ot_contacto'])): ?>
                            <a href="tel:<?= htmlspecialchars($order['ot_contacto']) ?>" class="btn bg-primary-subtle text-primary d-flex align-items-center justify-content-center" title="Llamar">
                                <i class="ti ti-phone"></i>
                            </a>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <div class="col-md-4 mb-3">
                        <label class="form-label text-muted font-size-13">Estado de la Orden</label>
                        <input type="text" class="form-control" disabled value="<?= esc($showStatus['label']) ?>">
                    </div>
                    <div class="col-md-4 mb-3">
                        <label class="form-label text-muted font-size-13">Fecha de la Orden</label>
                        <input type="text" class="form-control" disabled value="<?= date('d/m/Y', strtotime($order['ot_fecha'])) ?>">
                    </div>
                    <div class="col-md-4 mb-3">
                        <label class="form-label text-muted font-size-13">Técnico</label>
                        <input type="text" class="form-control" disabled value="<?= htmlspecialchars($tecnico_nombre ?? $order['ot_usr']) ?>">
                    </div>
                    <div class="col-12 mb-4">
                        <label class="form-label text-muted font-size-13">Comentarios Técnicos</label>
                        <textarea class="form-control" disabled rows="6"><?= htmlspecialchars(str_replace("<br />", "\n", $order['ot_txt'])) ?></textarea>
                    </div>

                    <div class="col-12 mb-4">
                        <div class="form-check form-switch px-4 py-3">
                            <input class="form-check-input switch-custom-size" type="checkbox" role="switch" id="ot_imputada" disabled <?= ($order['ot_imputada'] == 1) ? 'checked' : '' ?>>
                            <label class="form-check-label text-body ms-2 pt-0 fw-semibold opacity-80" for="ot_imputada">
                                Orden Imputada en Almacén
                            </label>
                        </div>
                    </div>

                    <div class="col-12 mb-3">
                        <label class="form-label text-muted font-size-13">Importe</label>
                        <input type="text" class="form-control" disabled value="<?= number_format($order['ot_precio'], 2, ',', '.') ?> €">
                    </div>
                </div>

                <?php if (auth()->user()->can('orders.view_all') || $order['ot_usr'] == auth()->user()->id): ?>
                <div class="d-flex justify-content-center mt-4 gap-2 border-top pt-4 action-btn-group-mobile">
                    <a href="<?= site_url('orders/edit/' . $order['ot_id']) ?>" class="btn btn-sm btn-primary d-inline-flex align-items-center justify-content-center gap-1 px-3">
                        <i class="ti ti-pencil fs-4"></i>
                        <span>Editar</span>
                    </a>
                    <button type="button" class="btn btn-sm btn-outline-primary d-inline-flex align-items-center justify-content-center gap-1 px-3" data-bs-toggle="modal" data-bs-target="#uploadImagesModal" title="Subir archivo">
                        <i class="ti ti-photo fs-4"></i>
                        <span>Subir archivo</span>
                    </button>
                    <button type="button" class="btn btn-sm btn-outline-primary d-inline-flex align-items-center justify-content-center gap-1 px-3" onclick="confirmarEnvioCorreo()" title="Enviar por correo">
                        <i class="ti ti-mail fs-4"></i>
                        <span>Enviar correo</span>
                    </button>
                </div>
                <?php endif; ?>
    </div>
</div>

<!-- =====================================================================
     GALERÍA DE IMÁGENES
     ===================================================================== -->
<?php if (!empty($images)): ?>
<div class="card mb-4">
    <div class="card-header bg-primary-subtle d-flex justify-content-between align-items-center">
        <h5 class="mb-0 text-primary fw-semibold">Evidencias fotográficas</h5>
    </div>
    <div class="card-body">
        
        <div class="row g-3">
            <?php foreach($images as $img): ?>
                <div class="col-6 col-md-4 col-lg-3 position-relative">
                    <a href="<?= base_url('uploads/orders/'.$img['img_nombre']) ?>" target="_blank" class="d-block overflow-hidden rounded border h-150px">
                        <img src="<?= base_url('uploads/orders/'.$img['img_nombre']) ?>" alt="Evidencia" class="img-fluid w-100 h-100 object-fit-cover hover-zoom">
                    </a>
                    <?php if (auth()->user()->can('orders.view_all') || $order['ot_usr'] == auth()->user()->id): ?>
                        <button onclick="eliminarImagen(<?= $img['img_id'] ?>, <?= $order['ot_id'] ?>)" class="btn btn-sm btn-danger position-absolute top-0 end-0 mt-2 me-3 p-0 rounded-circle shadow delete-img-btn" title="Eliminar">
                            <i class="ti ti-x delete-img-icon"></i>
                        </button>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- Formulario oculto para el envío del correo -->
<form id="emailForm" action="<?= site_url('orders/email/' . $order['ot_id']) ?>" method="POST" class="d-none">
    <?= csrf_field() ?>
    <input type="hidden" name="recipient_email" id="recipient_email">
</form>

<!-- Modal Upload Images -->
<div class="modal fade" id="uploadImagesModal" tabindex="-1" aria-labelledby="uploadImagesModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header border-0 pb-0">
                <h5 class="modal-title" id="uploadImagesModalLabel">Adjuntar Imágenes</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="<?= site_url('images/store') ?>" method="post" enctype="multipart/form-data" class="dropzone dropzone-custom" id="imagesDropzone" autocomplete="off">
                <?= csrf_field() ?>
                <input type="hidden" name="ot_id" value="<?= $order['ot_id'] ?>">
                <div class="dz-message needsclick text-center p-4">
                    <i class="ti ti-upload fs-1 text-primary mb-3"></i>
                    <h6 class="mb-2">Arrastra los archivos aquí o haz clic para subir</h6>
                    <span class="text-muted fs-3">Solo archivos de imagen permitidos</span>
                </div>
                <div class="fallback">
                    <input name="imagen" type="file" multiple accept="image/*" />
                </div>
            </form>
            <div class="modal-footer border-0 pt-0 justify-content-center gap-2 mt-3">
                <button type="button" class="btn btn-sm btn-dark px-3" data-bs-dismiss="modal">Cancelar</button>
                <button type="button" id="submitDropzone" class="btn btn-sm btn-primary px-3 d-inline-flex align-items-center gap-1"><i class="ti ti-cloud-upload"></i> Subir archivos</button>
            </div>
        </div>
    </div>
</div>


<script>
function confirmarEnvioCorreo() {
    Swal.fire({
        title: 'Enviar Orden de Trabajo',
        text: 'Introduce la dirección de correo a la que deseas enviar los detalles de la orden Nº <?= htmlspecialchars($order['ot_numero']) ?>:',
        input: 'email',
        inputPlaceholder: 'correo@ejemplo.com',
        inputValue: '<?= auth()->user()->getIdentities()[0]->secret ?? "" ?>',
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
</script>

<!-- Dropzone JS/CSS -->
<link rel="stylesheet" href="<?= base_url('assets/libs/dropzone/dist/min/dropzone.min.css') ?>">
<script src="<?= base_url('assets/libs/dropzone/dist/min/dropzone.min.js') ?>"></script>


<script>
Dropzone.autoDiscover = false;

document.addEventListener("DOMContentLoaded", function() {
    if (document.getElementById('imagesDropzone')) {
        var myDropzone = new Dropzone("#imagesDropzone", {
            paramName: "imagen", // El nombre del input esperado por el servidor
            autoProcessQueue: false, // No subir hasta que el usuario clique el botón
            uploadMultiple: false, // Enviamos uno por uno (ImageController::store solo procesa 'imagen')
            parallelUploads: 5,
            maxFiles: 20,
            acceptedFiles: "image/*",
            addRemoveLinks: true,
            dictRemoveFile: "Quitar",
            dictCancelUpload: "Cancelar",
            init: function() {
                var submitButton = document.querySelector("#submitDropzone");
                var dz = this;

                submitButton.addEventListener("click", function() {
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

                this.on("queuecomplete", function(file) {
                    // Cuando todos los archivos se han subido, recargamos la página
                    location.reload();
                });

                this.on("error", function(file, response) {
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
});
</script>
