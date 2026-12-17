<!-- =====================================================================
     LISTADO DE PLANTILLAS (Estilo PACSLine / Modernize)
     ===================================================================== -->
<div class="card">
    <div class="card-header bg-primary-subtle d-flex justify-content-between align-items-center">
        <h5 class="mb-0 text-primary fw-semibold">Listado de plantillas</h5>
        <a href="<?= site_url('templates/create') ?>" class="btn btn-sm btn-primary" title="Nueva plantilla">
            <i class="ti ti-plus fs-4"></i> <span class="d-none d-md-inline ms-1">Nueva plantilla</span>
        </a>
    </div>

    <div class="card-body">
        <form method="GET" action="<?= site_url('templates') ?>" id="templatesFilterForm" autocomplete="off">
            <div class="input-group flex-nowrap mb-3">
                <span class="input-group-text"><i class="ti ti-search"></i></span>
                <input type="text" name="search" id="search-templates" class="form-control" placeholder="Buscar plantilla..." value="<?= isset($search) ? esc($search) : '' ?>">
                <?php if (!empty($search)): ?>
                    <a href="<?= site_url('templates') ?>" class="input-group-text text-muted text-decoration-none" title="Limpiar búsqueda" aria-label="Limpiar búsqueda">
                        <i class="ti ti-x"></i>
                    </a>
                <?php endif; ?>
            </div>
        </form>

        <div id="templates-list-container">
            <!-- Vista Escritorio -->
            <div class="mb-4 border rounded-1 table-responsive d-none d-md-block">
                <table class="table text-nowrap mb-0 align-middle table-hover" id="templates-table">
                    <thead>
                        <tr>
                            <th>Nombre</th>
                            <th class="text-end pe-3">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($templates)): ?>
                            <tr>
                                <td colspan="2" class="text-center py-4 text-muted">
                                    <div class="py-3">
                                        <i class="ti ti-file-text d-block mb-2 text-muted opacity-75 fs-2-5rem"></i>
                                        <span><?= !empty($search) ? 'No se encontraron plantillas para tu búsqueda.' : 'No se encontraron plantillas.' ?></span>
                                    </div>
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($templates as $template): ?>
                            <tr onclick="window.location='<?= site_url('templates/edit/' . $template['plantilla_id']) ?>'" class="cursor-pointer">
                                <td>
                                    <strong class="fw-semibold text-body"><?= esc($template['plantilla_nombre']) ?></strong>
                                </td>
                                <td class="text-end pe-3" onclick="event.stopPropagation();">
                                    <div class="dropdown dropstart d-inline-block">
                                        <button class="btn btn-link text-muted p-1 d-inline-block border-0 shadow-none text-decoration-none" type="button" data-bs-toggle="dropdown" aria-expanded="false" data-bs-popper-config='{"strategy":"fixed"}' title="Acciones" aria-label="Acciones">
                                            <i class="ti ti-dots-vertical fs-6"></i>
                                        </button>
                                        <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                                            <li>
                                                <a class="dropdown-item d-flex align-items-center gap-2" href="<?= site_url('templates/edit/' . $template['plantilla_id']) ?>">
                                                    <i class="ti ti-pencil fs-5"></i> Editar
                                                </a>
                                            </li>
                                            <li>
                                                <button class="dropdown-item d-flex align-items-center gap-2 text-danger" type="button" onclick="confirmarEliminacion(<?= (int) $template['plantilla_id'] ?>)">
                                                    <i class="ti ti-trash fs-5"></i> Eliminar
                                                </button>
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
            <div class="d-block d-md-none" id="templates-cards">
                <?php if (empty($templates)): ?>
                    <div class="text-center py-4 text-muted">
                        <i class="ti ti-file-text d-block mb-2 text-muted opacity-75 fs-2-5rem"></i>
                        <span><?= !empty($search) ? 'No se encontraron plantillas para tu búsqueda.' : 'No se encontraron plantillas.' ?></span>
                    </div>
                <?php else: ?>
                    <?php foreach ($templates as $template): ?>
                    <article class="card border shadow-sm mb-3 mobile-card-item cursor-pointer" onclick="window.location='<?= site_url('templates/edit/' . $template['plantilla_id']) ?>'">
                        <div class="card-body p-3">
                            <div class="d-flex align-items-center justify-content-between gap-2">
                                <span class="fw-semibold text-body text-truncate"><?= esc($template['plantilla_nombre']) ?></span>
                                <div class="dropdown dropstart flex-shrink-0" onclick="event.stopPropagation();">
                                    <button type="button" class="btn btn-link text-muted p-1 border-0 shadow-none text-decoration-none" data-bs-toggle="dropdown" data-bs-popper-config='{"strategy":"fixed"}' aria-expanded="false" aria-label="Acciones">
                                        <i class="ti ti-dots-vertical fs-6"></i>
                                    </button>
                                    <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                                        <li>
                                            <a class="dropdown-item d-flex align-items-center gap-2" href="<?= site_url('templates/edit/' . $template['plantilla_id']) ?>">
                                                <i class="ti ti-pencil fs-5"></i> Editar
                                            </a>
                                        </li>
                                        <li>
                                            <button class="dropdown-item d-flex align-items-center gap-2 text-danger" type="button" onclick="confirmarEliminacion(<?= (int) $template['plantilla_id'] ?>)">
                                                <i class="ti ti-trash fs-5"></i> Eliminar
                                            </button>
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
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const searchInput = document.getElementById('search-templates');
    const form = document.getElementById('templatesFilterForm');
    const container = document.getElementById('templates-list-container');
    let debounceTimer;

    form.addEventListener('submit', function(e) {
        e.preventDefault();
        performSearch(searchInput.value);
    });

    searchInput.addEventListener('input', function() {
        clearTimeout(debounceTimer);
        debounceTimer = setTimeout(() => {
            performSearch(this.value);
        }, 350);
    });

    function performSearch(query) {
        const url = new URL(form.action);
        if (query.trim() !== '') {
            url.searchParams.set('search', query);
        } else {
            url.searchParams.delete('search');
        }

        container.style.opacity = '0.5';
        container.style.pointerEvents = 'none';

        fetch(url.toString(), {
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        })
        .then(response => response.text())
        .then(html => {
            const parser = new DOMParser();
            const doc = parser.parseFromString(html, 'text/html');
            const newContainer = doc.getElementById('templates-list-container');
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
</script>
