<!-- =====================================================================
     LISTADO DE USUARIOS (Estilo PACSLine / Modernize)
     ===================================================================== -->
<div class="card">
    <div class="card-header bg-primary-subtle d-flex justify-content-between align-items-center">
        <h5 class="mb-0 text-primary fw-semibold">Listado de usuarios</h5>
        <a href="<?= site_url('users/create') ?>" class="btn btn-sm btn-primary" title="Nuevo usuario">
            <i class="ti ti-user-plus fs-4"></i> <span class="d-none d-md-inline ms-1">Nuevo usuario</span>
        </a>
    </div>

    <div class="card-body">
        <div class="input-group flex-nowrap mb-3">
            <span class="input-group-text"><i class="ti ti-search"></i></span>
            <input type="text" id="search-users" class="form-control table-search-input" data-target="#users-table" data-cards-target="#users-cards" placeholder="Buscar por nombre, DNI, correo o rol...">
        </div>

        <!-- Vista Escritorio -->
        <div class="mb-4 border rounded-1 table-responsive d-none d-md-block">
            <table class="table text-nowrap mb-0 align-middle table-hover" id="users-table">
                <thead>
                    <tr>
                        <th>Usuario</th>
                        <th>DNI / NIF</th>
                        <th>Correo</th>
                        <th class="text-center">Rol</th>
                        <th class="text-center">Estado</th>
                        <th class="text-center">Último acceso</th>
                        <th class="text-end pe-3">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($users)): ?>
                        <tr>
                            <td colspan="7" class="text-center py-4 text-muted">
                                <div class="py-3">
                                    <i class="ti ti-users d-block mb-2 text-muted opacity-75 fs-2-5rem"></i>
                                    <span><?= !empty($search) ? 'No se encontraron usuarios para tu búsqueda.' : 'No hay usuarios registrados en el sistema.' ?></span>
                                </div>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($users as $user):
                            $avatar = !empty($user->profile_pic)
                                ? base_url('uploads/profile/' . esc($user->profile_pic))
                                : base_url('assets/images/profile/user-default.png');
                            $lastAccess = trim(($user->lastLoginDate ?? '') . ' ' . ($user->lastLoginTime ?? ''));
                        ?>
                        <tr onclick="window.location='<?= site_url('users/edit/' . $user->id) ?>'" class="cursor-pointer">
                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    <img src="<?= $avatar ?>" alt="Avatar" class="rounded-circle object-fit-cover flex-shrink-0 round-28" width="28" height="28" />
                                    <div>
                                        <strong class="fw-semibold text-body d-block lh-sm"><?= esc($user->username) ?></strong>
                                        <?php if (!empty($user->name)): ?>
                                            <small class="text-muted"><?= esc($user->name) ?></small>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </td>
                            <td class="text-muted"><?= !empty($user->dni) ? esc($user->dni) : '—' ?></td>
                            <td class="text-muted"><?= esc($user->email) ?></td>
                            <td class="text-center">
                                <span class="badge bg-primary-subtle text-primary border border-primary-subtle fs-2 fw-semibold"><?= esc($user->groupTitle) ?></span>
                            </td>
                            <td class="text-center">
                                <?php if ($user->active): ?>
                                    <div class="d-inline-flex align-items-center justify-content-center rounded-circle bg-success-subtle text-success round-28" title="Activo">
                                        <i class="ti ti-check fs-5"></i>
                                    </div>
                                <?php else: ?>
                                    <div class="d-inline-flex align-items-center justify-content-center rounded-circle bg-danger-subtle text-danger round-28" title="Suspendido">
                                        <i class="ti ti-x fs-5"></i>
                                    </div>
                                <?php endif; ?>
                            </td>
                            <td class="text-center text-muted small">
                                <?= $lastAccess !== '' ? esc($lastAccess) : 'Sin acceso' ?>
                            </td>
                            <td class="text-end pe-3" onclick="event.stopPropagation();">
                                <div class="dropdown dropstart d-inline-block">
                                    <button class="btn btn-link text-muted p-1 d-inline-block border-0 shadow-none text-decoration-none" type="button" data-bs-toggle="dropdown" aria-expanded="false" data-bs-popper-config='{"strategy":"fixed"}' title="Acciones" aria-label="Acciones">
                                        <i class="ti ti-dots-vertical fs-6"></i>
                                    </button>
                                    <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                                        <li>
                                            <a href="<?= site_url('users/edit/' . $user->id) ?>" class="dropdown-item d-flex align-items-center gap-2">
                                                <i class="ti ti-pencil fs-5"></i> Editar
                                            </a>
                                        </li>
                                        <?php if (auth()->user()->can('users.delete') || auth()->user()->inGroup('superadmin')): ?>
                                        <li>
                                            <form action="<?= site_url('users/delete/' . $user->id) ?>" method="post" data-confirm="¿Estás seguro de que deseas eliminar al usuario <?= esc($user->username) ?>?">
                                                <?= csrf_field() ?>
                                                <button type="submit" class="dropdown-item d-flex align-items-center gap-2 text-danger w-100 border-0 bg-transparent text-start">
                                                    <i class="ti ti-trash fs-5"></i> Eliminar
                                                </button>
                                            </form>
                                        </li>
                                        <?php endif; ?>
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
        <div class="d-block d-md-none" id="users-cards">
            <?php if (empty($users)): ?>
                <div class="text-center py-4 text-muted">
                    <i class="ti ti-users d-block mb-2 text-muted opacity-75 fs-2-5rem"></i>
                    <span><?= !empty($search) ? 'No se encontraron usuarios para tu búsqueda.' : 'No hay usuarios registrados en el sistema.' ?></span>
                </div>
            <?php else: ?>
                <?php foreach ($users as $user):
                    $avatar = !empty($user->profile_pic)
                        ? base_url('uploads/profile/' . esc($user->profile_pic))
                        : base_url('assets/images/profile/user-default.png');
                    $lastAccess = trim(($user->lastLoginDate ?? '') . ' ' . ($user->lastLoginTime ?? ''));
                ?>
                <article class="card border shadow-sm mb-3 mobile-card-item user-mobile-card">
                    <div class="card-body p-3">
                        <div class="d-flex align-items-start justify-content-between gap-2">
                            <div class="d-flex align-items-start min-w-0 flex-grow-1 user-mobile-identity">
                                <img src="<?= $avatar ?>" class="rounded-circle object-fit-cover flex-shrink-0" width="38" height="38" alt="" aria-hidden="true" />
                                <div class="min-w-0 flex-grow-1">
                                    <a href="<?= site_url('users/edit/' . $user->id) ?>" class="user-mobile-card-link d-block fw-semibold text-body text-decoration-none lh-sm mb-1 user-mobile-name">
                                        <?= esc($user->username) ?>
                                    </a>
                                    <?php if (!empty($user->dni)): ?>
                                        <span class="text-primary small d-block lh-sm mb-1 fw-medium">DNI: <?= esc($user->dni) ?></span>
                                    <?php endif; ?>
                                    <span class="text-muted small d-block lh-sm user-mobile-email"><?= esc($user->email) ?></span>
                                </div>
                            </div>
                            <div class="d-flex align-items-center gap-1 flex-shrink-0">
                                <?php if ($user->active): ?>
                                    <div class="d-inline-flex align-items-center justify-content-center rounded-circle bg-success-subtle text-success flex-shrink-0 round-28" title="Activo" aria-label="Activo">
                                        <i class="ti ti-check fs-5" aria-hidden="true"></i>
                                    </div>
                                <?php else: ?>
                                    <div class="d-inline-flex align-items-center justify-content-center rounded-circle bg-danger-subtle text-danger flex-shrink-0 round-28" title="Suspendido" aria-label="Suspendido">
                                        <i class="ti ti-x fs-5" aria-hidden="true"></i>
                                    </div>
                                <?php endif; ?>
                                <div class="dropdown dropstart">
                                    <button type="button" class="btn btn-link text-muted p-0 d-inline-flex align-items-center justify-content-center border-0 shadow-none text-decoration-none user-mobile-action-btn" data-bs-toggle="dropdown" data-bs-popper-config='{"strategy":"fixed"}' aria-expanded="false" aria-label="Acciones">
                                        <i class="ti ti-dots-vertical fs-6" aria-hidden="true"></i>
                                    </button>
                                    <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                                        <li>
                                            <a href="<?= site_url('users/edit/' . $user->id) ?>" class="dropdown-item d-flex align-items-center gap-2">
                                                <i class="ti ti-pencil fs-5"></i> Editar
                                            </a>
                                        </li>
                                        <?php if (auth()->user()->can('users.delete') || auth()->user()->inGroup('superadmin')): ?>
                                        <li>
                                            <form action="<?= site_url('users/delete/' . $user->id) ?>" method="post" data-confirm="¿Estás seguro de que deseas eliminar al usuario <?= esc($user->username) ?>?">
                                                <?= csrf_field() ?>
                                                <button type="submit" class="dropdown-item d-flex align-items-center gap-2 text-danger w-100 border-0 bg-transparent text-start">
                                                    <i class="ti ti-trash fs-5"></i> Eliminar
                                                </button>
                                            </form>
                                        </li>
                                        <?php endif; ?>
                                    </ul>
                                </div>
                            </div>
                        </div>

                        <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 user-mobile-footer">
                            <span class="badge bg-primary-subtle text-primary border border-primary-subtle fs-2 fw-semibold"><?= esc($user->groupTitle) ?></span>
                            <span class="text-muted small d-inline-flex align-items-center gap-1 text-nowrap">
                                <i class="ti ti-clock fs-4" aria-hidden="true"></i>
                                <span><?= $lastAccess !== '' ? esc($lastAccess) : 'Sin acceso' ?></span>
                            </span>
                        </div>
                    </div>
                </article>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

        <?php if (isset($pager) && $pager->getPageCount('users') > 1): ?>
            <?= $pager->links('users', 'premium') ?>
        <?php endif; ?>
    </div>
</div>
