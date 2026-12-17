<?php
use App\Libraries\AuditLogger;
$hasActiveFilters = $filters['module'] !== '' || $filters['action'] !== '' || $filters['search'] !== '';
?>
<!-- =====================================================================
     REGISTRO DE AUDITORÍA (Estilo PACSLine / Modernize)
     ===================================================================== -->
<div class="card mb-4">
    <div class="card-header bg-primary-subtle d-flex flex-wrap justify-content-between align-items-center gap-2">
        <h5 class="mb-0 text-primary fw-semibold">
            <i class="ti ti-history me-1"></i>Registro de actividad
        </h5>
        <form action="<?= base_url('settings/audit/purge') ?>" method="POST" data-confirm="¿Eliminar los registros de auditoría con más de 90 días de antigüedad?">
            <?= csrf_field() ?>
            <button type="submit" class="btn btn-sm btn-danger">
                <i class="ti ti-trash me-1"></i>Purgar &gt; 90 días
            </button>
        </form>
    </div>
    <div class="card-body">
        <form action="<?= base_url('settings/audit') ?>" method="GET" id="auditFilterForm" autocomplete="off" class="row g-2 align-items-end mb-4">
            <div class="col-md-5">
                <label for="audit_search" class="form-label fs-2 fw-semibold">Buscar</label>
                <div class="input-group flex-nowrap">
                    <span class="input-group-text"><i class="ti ti-search"></i></span>
                    <input type="text" name="search" id="audit_search" class="form-control" value="<?= esc($filters['search']) ?>" placeholder="Usuario, detalle o IP...">
                    <a href="<?= base_url('settings/audit') ?>" id="audit-clear-filters" class="input-group-text text-muted text-decoration-none <?= $hasActiveFilters ? '' : 'd-none' ?>" title="Limpiar filtros" aria-label="Limpiar filtros">
                        <i class="ti ti-x"></i>
                    </a>
                </div>
            </div>
            <div class="col-md-4">
                <label for="audit_module" class="form-label fs-2 fw-semibold">Módulo</label>
                <select name="module" id="audit_module" class="form-select audit-filter-select">
                    <option value="">Todos los módulos</option>
                    <?php foreach ($modules as $key => $label): ?>
                        <option value="<?= esc($key) ?>" <?= ($filters['module'] === $key) ? 'selected' : '' ?>>
                            <?= esc($label) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3">
                <label for="audit_action" class="form-label fs-2 fw-semibold">Acción</label>
                <select name="action" id="audit_action" class="form-select audit-filter-select">
                    <option value="">Todas las acciones</option>
                    <?php foreach ($actions as $key => $label): ?>
                        <option value="<?= esc($key) ?>" <?= ($filters['action'] === $key) ? 'selected' : '' ?>>
                            <?= esc($label) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
        </form>

        <div id="audit-list-container">
            <?php if (empty($logs)): ?>
                <div class="text-center py-5 text-muted">
                    <i class="ti ti-clipboard-off fs-8 d-block mb-2"></i>
                    <p class="mb-0">No hay registros de actividad que coincidan con los filtros seleccionados.</p>
                </div>
            <?php else: ?>
                <div class="border rounded-1 table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead>
                            <tr>
                                <th>Fecha</th>
                                <th>Usuario</th>
                                <th class="text-center">Acción</th>
                                <th>Detalle</th>
                                <th>IP</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($logs as $log): ?>
                                <tr>
                                    <td class="text-nowrap small text-muted">
                                        <?= esc(date('d/m/Y H:i:s', strtotime((string) $log['created_at']))) ?>
                                    </td>
                                    <td class="text-nowrap fw-semibold">
                                        <?= esc($log['username'] ?? 'Sistema') ?>
                                    </td>
                                    <td class="text-nowrap text-center">
                                        <span class="badge fs-2 fw-semibold audit-action-badge <?= esc(AuditLogger::actionBadgeClass((string) $log['action'])) ?>">
                                            <?= esc(AuditLogger::actionLabel((string) $log['action'])) ?>
                                        </span>
                                    </td>
                                    <td>
                                        <div class="text-truncate audit-summary-truncate" title="<?= esc($log['summary']) ?>">
                                            <?= esc($log['summary']) ?>
                                        </div>
                                    </td>
                                    <td class="text-nowrap small text-muted">
                                        <?= esc($log['ip_address'] ?? '—') ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <?php if ($pager && $pager->getPageCount() > 1): ?>
                    <div class="mt-4 d-flex justify-content-center">
                        <?= $pager->links('default', 'bootstrap_pager') ?>
                    </div>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const form = document.getElementById('auditFilterForm');
    const container = document.getElementById('audit-list-container');
    const searchInput = document.getElementById('audit_search');
    const clearBtn = document.getElementById('audit-clear-filters');
    if (!form || !container) {
        return;
    }

    const baseActionUrl = form.getAttribute('action') || window.location.pathname;
    let debounceTimer = null;

    function toggleClearButton() {
        if (!clearBtn) {
            return;
        }
        const formData = new FormData(form);
        let active = false;
        for (const value of formData.values()) {
            if (String(value).trim() !== '') {
                active = true;
                break;
            }
        }
        clearBtn.classList.toggle('d-none', !active);
    }

    function fetchAudit(targetUrl) {
        const url = targetUrl
            ? new URL(targetUrl, window.location.origin)
            : new URL(baseActionUrl, window.location.origin);
        if (!targetUrl) {
            const params = new URLSearchParams();
            const formData = new FormData(form);
            formData.forEach(function (val, key) {
                const clean = String(val).trim();
                if (clean !== '') {
                    params.set(key, clean);
                }
            });
            url.search = params.toString();
        }

        toggleClearButton();
        container.classList.add('opacity-50');

        fetch(url.toString(), {
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        })
            .then(function (response) { return response.text(); })
            .then(function (html) {
                const doc = new DOMParser().parseFromString(html, 'text/html');
                const nextContainer = doc.getElementById('audit-list-container');
                if (nextContainer) {
                    container.innerHTML = nextContainer.innerHTML;
                    window.history.replaceState({}, '', url.toString());
                }
            })
            .finally(function () {
                container.classList.remove('opacity-50');
            });
    }

    form.addEventListener('submit', function (e) {
        e.preventDefault();
        fetchAudit(null);
    });

    form.querySelectorAll('.audit-filter-select').forEach(function (select) {
        select.addEventListener('change', function () {
            fetchAudit(null);
        });
    });

    if (searchInput) {
        searchInput.addEventListener('input', function () {
            clearTimeout(debounceTimer);
            debounceTimer = setTimeout(function () {
                fetchAudit(null);
            }, 300);
        });
    }

    if (clearBtn) {
        clearBtn.addEventListener('click', function (e) {
            e.preventDefault();
            form.reset();
            if (searchInput) {
                searchInput.value = '';
            }
            form.querySelectorAll('.audit-filter-select').forEach(function (sel) {
                sel.value = '';
            });
            fetchAudit(baseActionUrl);
        });
    }

    container.addEventListener('click', function (e) {
        const link = e.target.closest('.pagination a.page-link');
        if (link && link.href) {
            e.preventDefault();
            fetchAudit(link.href);
        }
    });
});
</script>
