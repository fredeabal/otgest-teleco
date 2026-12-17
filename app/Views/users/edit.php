<!-- =====================================================================
     FORMULARIO DE EDICIÓN DE USUARIO (Estilo PACSLine / Modernize)
     ===================================================================== -->
<div class="card">
    <div class="card-header bg-primary-subtle d-flex justify-content-between align-items-center">
        <h5 class="mb-0 text-primary fw-semibold">Editar usuario</h5>
        <a href="<?= url_to('\App\Controllers\UsersController::index') ?>" class="btn btn-sm btn-outline-primary">
            <i class="ti ti-arrow-left me-1"></i>Volver
        </a>
    </div>

    <div class="card-body">
        <form action="<?= url_to('\App\Controllers\UsersController::update', $user->id) ?>" method="post" autocomplete="off">
            <?= csrf_field() ?>
            <div class="row g-3">
                <div class="col-md-6">
                    <label for="username" class="form-label fw-semibold">Nombre de usuario</label>
                    <input type="text" class="form-control" id="username" name="username" value="<?= old('username', esc($user->username)) ?>">
                </div>
                <div class="col-md-6">
                    <label for="name" class="form-label fw-semibold">Nombre completo</label>
                    <input type="text" class="form-control" id="name" name="name" value="<?= old('name', esc($user->name ?? '')) ?>" placeholder="Ej: Juan Carlos Blanco Correa">
                </div>
                <div class="col-md-6">
                    <label for="dni" class="form-label fw-semibold">DNI / NIF</label>
                    <input type="text" class="form-control text-uppercase" id="dni" name="dni" value="<?= old('dni', esc($user->dni ?? '')) ?>" placeholder="Ej: 12345678A" autocomplete="off" spellcheck="false">
                </div>
                <div class="col-md-6">
                    <label for="email" class="form-label fw-semibold">Correo electrónico</label>
                    <input type="email" class="form-control" id="email" name="email" value="<?= old('email', esc($user->email)) ?>">
                </div>
                <div class="col-md-6">
                    <label for="phone" class="form-label fw-semibold">Teléfono</label>
                    <input type="tel" class="form-control" id="phone" name="phone" value="<?= old('phone', esc($user->phone ?? '')) ?>">
                </div>
                <div class="col-md-6">
                    <label for="group" class="form-label fw-semibold">Rol / Grupo</label>
                    <select class="form-select" id="group" name="group">
                        <option value="">Selecciona un rol...</option>
                        <?php $userGroup = !empty($user->getGroups()) ? $user->getGroups()[0] : ''; ?>
                        <?php foreach ($groups as $key => $group): ?>
                            <option value="<?= esc($key) ?>" <?= old('group', $userGroup) == $key ? 'selected' : '' ?>><?= esc($group['title']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-6">
                    <label for="password" class="form-label fw-semibold">Contraseña (dejar en blanco para no cambiar)</label>
                    <div class="position-relative">
                        <input type="password" class="form-control pe-5" id="password" name="password">
                        <button class="btn border-0 bg-transparent text-muted position-absolute top-50 end-0 translate-middle-y pe-3 shadow-none" type="button" id="toggle-password" aria-label="Mostrar contraseña">
                            <i class="ti ti-eye fs-5"></i>
                        </button>
                    </div>
                </div>
                <div class="col-md-6">
                    <label for="pass_confirm" class="form-label fw-semibold">Confirmar contraseña</label>
                    <div class="position-relative">
                        <input type="password" class="form-control pe-5" id="pass_confirm" name="pass_confirm">
                        <button class="btn border-0 bg-transparent text-muted position-absolute top-50 end-0 translate-middle-y pe-3 shadow-none" type="button" id="toggle-password-confirm" aria-label="Mostrar confirmación de contraseña">
                            <i class="ti ti-eye fs-5"></i>
                        </button>
                    </div>
                </div>
                <div class="col-12">
                    <div class="form-check form-switch mt-2">
                        <input class="form-check-input switch-custom-size" type="checkbox" role="switch" id="active" name="active" value="1" <?= old('active', !$user->isBanned()) ? 'checked' : '' ?>>
                        <label class="form-check-label text-body ms-2 fw-semibold cursor-pointer" for="active">
                            Cuenta activa
                        </label>
                    </div>
                </div>
            </div>

            <div class="d-flex justify-content-center gap-2 mt-4">
                <a href="<?= url_to('\App\Controllers\UsersController::index') ?>" class="btn btn-sm btn-dark px-3">
                    <i class="ti ti-x me-1"></i>Cancelar
                </a>
                <button type="submit" class="btn btn-sm btn-primary px-3">
                    <i class="ti ti-device-floppy me-1"></i>Guardar cambios
                </button>
            </div>
        </form>
    </div>
</div>

<script>
document.addEventListener("DOMContentLoaded", function() {
    const togglePassword = document.getElementById('toggle-password');
    const passwordInput = document.getElementById('password');
    if (togglePassword && passwordInput) {
        togglePassword.addEventListener('click', function () {
            const type = passwordInput.getAttribute('type') === 'password' ? 'text' : 'password';
            passwordInput.setAttribute('type', type);
            this.innerHTML = type === 'password' ? '<i class="ti ti-eye fs-5"></i>' : '<i class="ti ti-eye-off fs-5"></i>';
        });
    }

    const togglePasswordConfirm = document.getElementById('toggle-password-confirm');
    const passwordConfirmInput = document.getElementById('pass_confirm');
    if (togglePasswordConfirm && passwordConfirmInput) {
        togglePasswordConfirm.addEventListener('click', function () {
            const type = passwordConfirmInput.getAttribute('type') === 'password' ? 'text' : 'password';
            passwordConfirmInput.setAttribute('type', type);
            this.innerHTML = type === 'password' ? '<i class="ti ti-eye fs-5"></i>' : '<i class="ti ti-eye-off fs-5"></i>';
        });
    }
});
</script>
