<!-- =====================================================================
     FORMULARIO DE PERMISOS DE ROL (Estilo PACSLine / Modernize)
     ===================================================================== -->
<form action="<?= base_url('roles/update/' . esc($groupName)) ?>" method="POST" autocomplete="off">
    <?= csrf_field() ?>

    <div class="card">
        <div class="card-header bg-primary-subtle d-flex justify-content-between align-items-center">
            <h5 class="mb-0 text-primary fw-semibold">Permisos del rol: <?= esc($groupInfo['title']) ?></h5>
            <a href="<?= base_url('roles') ?>" class="btn btn-sm btn-outline-primary">
                <i class="ti ti-arrow-left me-1"></i>Volver
            </a>
        </div>

        <div class="card-body">
            <p class="text-muted mb-4"><?= esc($groupInfo['description']) ?></p>

            <?php foreach ($groupedPermissions as $categoryName => $perms): ?>
                <div class="mb-4 border-bottom pb-3">
                    <h6 class="fw-bold mb-3 text-primary"><?= esc($categoryName) ?></h6>
                    <div class="row g-3">
                        <?php foreach ($perms as $perm): ?>
                            <div class="col-md-6 col-lg-3">
                                <div class="form-check form-switch px-4 py-2 border rounded h-100">
                                    <input class="form-check-input ms-0 me-3 switch-custom-size"
                                           type="checkbox"
                                           role="switch"
                                           name="permissions[]"
                                           id="perm_<?= esc(str_replace('.', '_', $perm['key'])) ?>"
                                           value="<?= esc($perm['key']) ?>"
                                           <?= $perm['checked'] ? 'checked' : '' ?>>
                                    <label class="form-check-label fw-medium cursor-pointer"
                                           for="perm_<?= esc(str_replace('.', '_', $perm['key'])) ?>">
                                        <?= esc($perm['friendly']) ?>
                                    </label>
                                    <div class="fs-2 text-muted ms-5 mt-1"><?= esc($perm['description']) ?></div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endforeach; ?>

            <div class="d-flex justify-content-center gap-2 mt-4">
                <a href="<?= base_url('roles') ?>" class="btn btn-sm btn-dark px-3">
                    <i class="ti ti-x me-1"></i>Cancelar
                </a>
                <button type="submit" class="btn btn-sm btn-primary px-3">
                    <i class="ti ti-device-floppy me-1"></i>Guardar
                </button>
            </div>
        </div>
    </div>
</form>
