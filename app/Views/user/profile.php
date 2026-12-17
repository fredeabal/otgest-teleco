<!-- =====================================================================
     MI PERFIL (Estilo PACSLine / Modernize)
     ===================================================================== -->
<div class="card">
    <div class="card-header bg-primary-subtle d-flex justify-content-between align-items-center">
        <h5 class="mb-0 text-primary fw-semibold">Mi perfil</h5>
        <a href="<?= base_url('dashboard') ?>" class="btn btn-sm btn-outline-primary">
            <i class="ti ti-arrow-left me-1"></i>Volver
        </a>
    </div>

    <div class="card-body">
        <form action="<?= base_url('profile/update') ?>" method="POST" enctype="multipart/form-data" autocomplete="off">
            <?= csrf_field() ?>

            <div class="text-center mb-4">
                <?php $avatarUrl = !empty($user->profile_pic) ? base_url('uploads/profile/' . $user->profile_pic) : base_url('assets/images/profile/user-default.png'); ?>
                <img src="<?= $avatarUrl ?>" class="rounded-circle border border-2 border-primary mb-3 shadow-sm object-fit-cover" width="120" height="120" alt="Avatar" id="avatar-preview" />

                <div class="mt-2">
                    <label for="profile_pic" class="btn btn-primary btn-sm rounded-pill px-3 shadow-sm">
                        <i class="ti ti-upload me-1"></i> Seleccionar nueva foto
                    </label>
                    <input class="form-control d-none" type="file" id="profile_pic" name="profile_pic" accept="image/*" onchange="previewImage(event)">
                    <div class="form-text mt-2 opacity-75">Formatos: JPG, PNG, WEBP. Máx. 2MB.</div>
                </div>
            </div>

            <hr class="my-4 opacity-25">

            <div class="row g-3">
                <div class="col-md-6">
                    <label for="username" class="form-label fw-semibold">Nombre de usuario (Apodo)</label>
                    <input type="text" class="form-control" id="username" name="username" value="<?= old('username', esc($user->username)) ?>">
                </div>

                <div class="col-md-6">
                    <label for="name" class="form-label fw-semibold">Nombre completo</label>
                    <input type="text" class="form-control" id="name" name="name" value="<?= old('name', esc($user->name ?? '')) ?>" placeholder="Ej: Juan Pérez">
                </div>

                <div class="col-md-6">
                    <label for="email" class="form-label fw-semibold">Correo electrónico</label>
                    <input type="email" class="form-control" id="email" name="email" value="<?= old('email', esc($user->getIdentities()[0]->secret ?? '')) ?>">
                    <div class="form-text opacity-75">Se usa para iniciar sesión.</div>
                </div>

                <div class="col-md-6">
                    <label for="phone" class="form-label fw-semibold">Número de teléfono</label>
                    <input type="text" class="form-control" id="phone" name="phone" value="<?= old('phone', esc($user->phone ?? '')) ?>" placeholder="Ej: +34 600123456">
                </div>

                <div class="col-md-6">
                    <label for="dni" class="form-label fw-semibold">DNI / NIF</label>
                    <input type="text" class="form-control text-uppercase" id="dni" name="dni" value="<?= old('dni', esc($user->dni ?? '')) ?>" placeholder="Ej: 12345678A" autocomplete="off" spellcheck="false">
                    <div class="form-text opacity-75">Se usará automáticamente al rellenar partes de seguridad en postes.</div>
                </div>

                <div class="col-md-6">
                    <label for="theme" class="form-label fw-semibold">Tema (Apariencia)</label>
                    <select class="form-select" id="theme" name="theme">
                        <option value="system" <?= old('theme', esc($user->theme ?? 'system')) === 'system' ? 'selected' : '' ?>>Automático (Sistema)</option>
                        <option value="dark" <?= old('theme', esc($user->theme ?? 'system')) === 'dark' ? 'selected' : '' ?>>Tema Oscuro</option>
                        <option value="light" <?= old('theme', esc($user->theme ?? 'system')) === 'light' ? 'selected' : '' ?>>Tema Claro</option>
                    </select>
                </div>

                <div class="col-md-6">
                    <label for="password" class="form-label fw-semibold">Nueva contraseña</label>
                    <div class="position-relative">
                        <input type="password" class="form-control pe-5" id="password" name="password" placeholder="Dejar vacío si no deseas cambiarla">
                        <button class="btn border-0 bg-transparent text-muted position-absolute top-50 end-0 translate-middle-y pe-3 shadow-none" type="button" id="toggle-password" aria-label="Mostrar contraseña">
                            <i class="ti ti-eye fs-5"></i>
                        </button>
                    </div>
                </div>

                <div class="col-md-6">
                    <label for="password_confirm" class="form-label fw-semibold">Confirmar contraseña</label>
                    <div class="position-relative">
                        <input type="password" class="form-control pe-5" id="password_confirm" name="password_confirm" placeholder="Repite la nueva contraseña">
                        <button class="btn border-0 bg-transparent text-muted position-absolute top-50 end-0 translate-middle-y pe-3 shadow-none" type="button" id="toggle-password-confirm" aria-label="Mostrar confirmación de contraseña">
                            <i class="ti ti-eye fs-5"></i>
                        </button>
                    </div>
                </div>
            </div>

            <div class="d-flex justify-content-center gap-2 mt-4">
                <a href="<?= base_url('dashboard') ?>" class="btn btn-sm btn-dark px-3">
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
  function previewImage(event) {
    const reader = new FileReader();
    reader.onload = function(){
      const output = document.getElementById('avatar-preview');
      output.src = reader.result;
    };
    reader.readAsDataURL(event.target.files[0]);
  }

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
    const passwordConfirmInput = document.getElementById('password_confirm');
    if (togglePasswordConfirm && passwordConfirmInput) {
      togglePasswordConfirm.addEventListener('click', function () {
        const type = passwordConfirmInput.getAttribute('type') === 'password' ? 'text' : 'password';
        passwordConfirmInput.setAttribute('type', type);
        this.innerHTML = type === 'password' ? '<i class="ti ti-eye fs-5"></i>' : '<i class="ti ti-eye-off fs-5"></i>';
      });
    }
  });
</script>
