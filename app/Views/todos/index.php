<!-- =====================================================================
     NUEVA TAREA Y LISTADO DE TAREAS (Estilo PACSLine / Modernize)
     ===================================================================== -->
<div class="card mb-4">
    <div class="card-header bg-primary-subtle d-flex justify-content-between align-items-center">
        <h5 class="mb-0 text-primary fw-semibold">Nueva tarea</h5>
    </div>
    <div class="card-body">
        <form action="<?= site_url('todos/store') ?>" method="POST" autocomplete="off">
            <?= csrf_field() ?>
            <div class="input-group flex-nowrap">
                <span class="input-group-text"><i class="ti ti-pencil-plus"></i></span>
                <input type="text" name="todo_title" id="todo_title" class="form-control" placeholder="¿Qué tienes pendiente?..." value="<?= old('todo_title') ?>">
                <button type="submit" class="btn btn-sm btn-primary d-inline-flex align-items-center gap-1 px-3">
                    <i class="ti ti-plus fs-4"></i>
                    <span>Añadir</span>
                </button>
            </div>
        </form>
    </div>
</div>

<div class="card">
    <div class="card-header bg-primary-subtle d-flex justify-content-between align-items-center">
        <h5 class="mb-0 text-primary fw-semibold">Tareas pendientes</h5>
        <span class="badge bg-primary-subtle text-primary border border-primary-subtle fs-2 fw-semibold"><?= count($pendingTodos) ?></span>
    </div>
    <div class="card-body">
        <?php if (empty($pendingTodos)): ?>
            <div class="text-center py-4 text-muted">
                <i class="ti ti-list-check d-block mb-2 text-muted opacity-75 fs-2-5rem"></i>
                <span>¡Buen trabajo! No tienes tareas pendientes.</span>
            </div>
        <?php else: ?>
            <div class="todo-list-container">
                <?php foreach ($pendingTodos as $todo): ?>
                    <div class="todo-item d-flex align-items-center justify-content-between p-3 mb-2 rounded border">
                        <div class="d-flex align-items-center gap-3 flex-grow-1 min-w-0">
                            <form action="<?= site_url('todos/toggle/' . $todo['todo_id']) ?>" method="POST" class="m-0">
                                <?= csrf_field() ?>
                                <button type="submit" class="btn-todo-toggle border-0 bg-transparent p-0 text-muted" title="Marcar como completada" aria-label="Marcar como completada">
                                    <i class="ti ti-square fs-6"></i>
                                </button>
                            </form>
                            <div class="d-flex flex-column flex-sm-row align-items-start align-items-sm-center min-w-0">
                                <span class="todo-text text-body"><?= esc($todo['todo_title']) ?></span>
                                <small class="text-muted ms-sm-2 todo-date-small mt-1 mt-sm-0"><?= date('d/m/Y', strtotime($todo['created_at'])) ?></small>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>
