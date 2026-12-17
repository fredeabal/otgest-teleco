<!-- =====================================================================
     LISTADO DE ROLES Y PERMISOS (Estilo PACSLine / Modernize)
     ===================================================================== -->
<div class="card">
    <div class="card-header bg-primary-subtle d-flex justify-content-between align-items-center">
        <h5 class="mb-0 text-primary fw-semibold">Roles y permisos</h5>
    </div>

    <div class="card-body">
        <div class="input-group flex-nowrap mb-3">
            <span class="input-group-text"><i class="ti ti-search"></i></span>
            <input type="text" class="form-control table-search-input" data-target="#roles-table" data-cards-target="#roles-cards" placeholder="Buscar por rol o descripción...">
        </div>

        <!-- Vista Escritorio -->
        <div class="mb-4 border rounded-1 table-responsive d-none d-md-block">
            <table class="table text-nowrap mb-0 align-middle table-hover" id="roles-table">
                <thead>
                    <tr>
                        <th>Rol</th>
                        <th>Descripción</th>
                        <th class="text-end pe-3">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($groups)): ?>
                        <tr>
                            <td colspan="3" class="text-center py-4 text-muted">
                                <div class="py-3">
                                    <i class="ti ti-shield-lock d-block mb-2 text-muted opacity-75 fs-2-5rem"></i>
                                    <span>No hay roles configurados.</span>
                                </div>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($groups as $key => $group): ?>
                        <tr onclick="window.location='<?= base_url('roles/edit/' . esc($key)) ?>'" class="cursor-pointer">
                            <td>
                                <span class="badge bg-primary-subtle text-primary border border-primary-subtle fs-2 fw-semibold"><?= esc($group['title']) ?></span>
                            </td>
                            <td class="text-muted"><?= esc($group['description']) ?></td>
                            <td class="text-end pe-3" onclick="event.stopPropagation();">
                                <div class="dropdown dropstart d-inline-block">
                                    <button class="btn btn-link text-muted p-1 d-inline-block border-0 shadow-none text-decoration-none" type="button" data-bs-toggle="dropdown" aria-expanded="false" data-bs-popper-config='{"strategy":"fixed"}' title="Acciones" aria-label="Acciones">
                                        <i class="ti ti-dots-vertical fs-6"></i>
                                    </button>
                                    <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                                        <li>
                                            <a href="<?= base_url('roles/edit/' . esc($key)) ?>" class="dropdown-item d-flex align-items-center gap-2">
                                                <i class="ti ti-shield-check fs-5"></i> Gestionar permisos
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
        <div class="d-block d-md-none" id="roles-cards">
            <?php if (empty($groups)): ?>
                <div class="text-center py-4 text-muted">
                    <i class="ti ti-shield-lock d-block mb-2 text-muted opacity-75 fs-2-5rem"></i>
                    <span>No hay roles configurados.</span>
                </div>
            <?php else: ?>
                <?php foreach ($groups as $key => $group): ?>
                <article class="card border shadow-sm mb-3 mobile-card-item cursor-pointer" onclick="window.location='<?= base_url('roles/edit/' . esc($key)) ?>'">
                    <div class="card-body p-3">
                        <div class="d-flex align-items-start justify-content-between gap-2">
                            <div class="min-w-0 flex-grow-1">
                                <span class="badge bg-primary-subtle text-primary border border-primary-subtle fs-2 fw-semibold mb-2"><?= esc($group['title']) ?></span>
                                <p class="text-muted small mb-0"><?= esc($group['description']) ?></p>
                            </div>
                            <div class="dropdown dropstart flex-shrink-0" onclick="event.stopPropagation();">
                                <button type="button" class="btn btn-link text-muted p-1 border-0 shadow-none text-decoration-none" data-bs-toggle="dropdown" data-bs-popper-config='{"strategy":"fixed"}' aria-expanded="false" aria-label="Acciones">
                                    <i class="ti ti-dots-vertical fs-6"></i>
                                </button>
                                <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                                    <li>
                                        <a href="<?= base_url('roles/edit/' . esc($key)) ?>" class="dropdown-item d-flex align-items-center gap-2">
                                            <i class="ti ti-shield-check fs-5"></i> Gestionar permisos
                                        </a>
                                    </li>
                                </ul>
                            </div>
                        </div>
                    </div>
                </article>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</div>
