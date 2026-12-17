<!-- =====================================================================
     MANTENIMIENTO DEL SISTEMA (Estilo PACSLine / Modernize)
     ===================================================================== -->
<div class="card mb-4">
    <div class="card-header bg-primary-subtle d-flex justify-content-between align-items-center">
        <h5 class="mb-0 text-primary fw-semibold">Mantenimiento y optimización</h5>
    </div>
    <div class="card-body">
        <div class="row g-3">
            <div class="col-md-6">
                <div class="card border shadow-sm h-100 mb-0">
                    <div class="card-body p-3 d-flex flex-column justify-content-between">
                        <div>
                            <div class="d-flex align-items-center gap-2 mb-2">
                                <span class="d-inline-flex align-items-center justify-content-center rounded-circle bg-primary-subtle text-primary round-28">
                                    <i class="ti ti-eraser fs-5"></i>
                                </span>
                                <h6 class="fw-semibold mb-0">Mantenimiento completo</h6>
                            </div>
                            <p class="text-muted small mb-3">Ejecuta todas las acciones de limpieza simultáneamente (sesiones inactivas, debugs y logs).</p>
                        </div>
                        <form action="<?= base_url('settings/maintenance/clear-all') ?>" method="POST">
                            <?= csrf_field() ?>
                            <button type="submit" class="btn btn-sm btn-primary w-100">
                                <i class="ti ti-eraser me-1"></i>Ejecutar mantenimiento completo
                            </button>
                        </form>
                    </div>
                </div>
            </div>

            <div class="col-md-6">
                <div class="card border shadow-sm h-100 mb-0">
                    <div class="card-body p-3 d-flex flex-column justify-content-between">
                        <div>
                            <div class="d-flex align-items-center gap-2 mb-2">
                                <span class="d-inline-flex align-items-center justify-content-center rounded-circle bg-primary-subtle text-primary round-28">
                                    <i class="ti ti-database-export fs-5"></i>
                                </span>
                                <h6 class="fw-semibold mb-0">Optimizar base de datos</h6>
                            </div>
                            <p class="text-muted small mb-3">Desfragmenta y comprime la base de datos SQLite (VACUUM) para liberar espacio y mejorar el rendimiento.</p>
                        </div>
                        <form action="<?= base_url('settings/maintenance/optimize-db') ?>" method="POST">
                            <?= csrf_field() ?>
                            <button type="submit" class="btn btn-sm btn-primary w-100">
                                <i class="ti ti-database-export me-1"></i>Ejecutar optimización
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header bg-primary-subtle d-flex justify-content-between align-items-center">
        <h5 class="mb-0 text-primary fw-semibold">Respaldo y restauración del sistema</h5>
    </div>
    <div class="card-body">
        <p class="text-muted mb-4">Descarga una copia de seguridad completa (base de datos SQLite + fotos y mapas de <code>public/uploads/</code>) o solo la base de datos. <strong>Atención:</strong> Al restaurar una copia, se reemplazarán los datos actuales.</p>

        <div class="row g-3">
            <div class="col-md-6">
                <div class="card border shadow-sm h-100 mb-0">
                    <div class="card-body p-3 d-flex flex-column justify-content-between">
                        <div>
                            <h6 class="fw-semibold mb-2">Crear copia de seguridad</h6>
                            <p class="text-muted small mb-3">La copia completa en <code>.zip</code> incluye la base de datos y todos los archivos adjuntos (fotos de OTs, avatares y mapas de partes de postes).</p>
                        </div>
                        <div class="d-flex flex-wrap gap-2">
                            <a href="<?= base_url('settings/maintenance/backup/download-full') ?>" class="btn btn-sm btn-primary">
                                <i class="ti ti-file-zip me-1"></i>Copia completa (.zip)
                            </a>
                            <a href="<?= base_url('settings/maintenance/backup/download') ?>" class="btn btn-sm btn-outline-primary">
                                <i class="ti ti-database me-1"></i>Solo base de datos (.db)
                            </a>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-md-6">
                <div class="card border shadow-sm h-100 mb-0">
                    <div class="card-body p-3 d-flex flex-column justify-content-between">
                        <div>
                            <h6 class="fw-semibold mb-2">Restaurar copia de seguridad</h6>
                            <p class="text-muted small mb-3">Sube una copia completa (<code>.zip</code>) para restaurar base de datos y archivos adjuntos, o un respaldo SQLite (<code>.db</code> / <code>.sqlite</code>) para restaurar solo la base de datos.</p>
                        </div>
                        <form action="<?= base_url('settings/maintenance/backup/restore') ?>" method="POST" enctype="multipart/form-data" data-confirm="Esta acción es irreversible y reemplazará los datos actuales (y los archivos de public/uploads/ si subes un .zip). ¿Estás seguro de que quieres continuar?">
                            <?= csrf_field() ?>
                            <div class="d-flex flex-wrap align-items-center gap-2">
                                <input type="file" name="backup_file" id="backup_file" class="d-none" accept=".zip,.db,.sqlite">
                                <label for="backup_file" class="btn btn-sm btn-primary mb-0 cursor-pointer">
                                    <i class="ti ti-upload me-1"></i>Seleccionar archivo
                                </label>
                                <span id="file-name" class="text-muted small">Ningún archivo seleccionado</span>
                                <button type="submit" class="btn btn-sm btn-danger d-none" id="btn-submit-restore">
                                    <i class="ti ti-restore me-1"></i>Restaurar
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener("DOMContentLoaded", function() {
    const fileInput = document.getElementById('backup_file');
    const fileNameSpan = document.getElementById('file-name');
    const submitBtn = document.getElementById('btn-submit-restore');

    if (fileInput) {
        fileInput.addEventListener('change', function() {
            if (this.files && this.files.length > 0) {
                fileNameSpan.textContent = this.files[0].name;
                submitBtn.classList.remove('d-none');
            } else {
                fileNameSpan.textContent = 'Ningún archivo seleccionado';
                submitBtn.classList.add('d-none');
            }
        });
    }
});
</script>
