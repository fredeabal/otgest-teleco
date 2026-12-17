<!-- =====================================================================
     CABECERA PRINCIPAL (HEADER)
     ===================================================================== -->
<!DOCTYPE html>
<html lang="es" dir="ltr" data-bs-theme="light" data-color-theme="Blue_Theme" data-layout="vertical" data-sidebartype="full" data-sidebar-position="fixed" data-header-position="fixed">
<?php
  $currentUser = auth()->user();
  $avatarUrl = base_url('assets/images/profile/user-default.png');
  if ($currentUser && !empty($currentUser->profile_pic)) {
      $avatarUrl = base_url('uploads/profile/' . $currentUser->profile_pic);
  }
  $displayName = $currentUser ? (!empty($currentUser->name) ? $currentUser->name : $currentUser->username) : 'Usuario';
  $displayEmail = $currentUser ? ($currentUser->getIdentities()[0]->secret ?? '') : '';
  $rawTheme = $currentUser->theme ?? 'system';
  $userTheme = in_array($rawTheme, ['light', 'dark', 'system'], true) ? $rawTheme : 'system';
  $userGroups = $currentUser ? $currentUser->getGroups() : [];
  $displayRole = !empty($userGroups) ? (config('AuthGroups')->groups[$userGroups[0]]['title'] ?? ucfirst($userGroups[0])) : 'Usuario';

  // Contadores de alertas pendientes delegados a OrderAnalytics
  $headerAlerts       = (new \App\Libraries\OrderAnalytics())->getHeaderAlertCounts($currentUser);
  $pendingImputations = $headerAlerts['pending_imputations'];
  $pendingTodosCount  = $headerAlerts['pending_todos'];
?>
<script>
  // Tema DB > localStorage > preferencia del sistema
  (function() {
    var dbTheme = '<?= esc($userTheme, 'js') ?>';
    var saved = localStorage.getItem('theme');
    var theme = 'light';

    if (saved === 'dark' || saved === 'light') {
        theme = saved;
    } else if (dbTheme === 'dark' || dbTheme === 'light') {
        theme = dbTheme;
        localStorage.setItem('theme', dbTheme);
    } else {
        theme = window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
    }

    document.documentElement.setAttribute('data-bs-theme', theme);
    try { localStorage.setItem('i18nextLng', 'es'); } catch (e) {}
  })();
</script>

<head>
  <!-- Etiquetas meta requeridas y SEO -->
  <meta charset="UTF-8" />
  <meta http-equiv="X-UA-Compatible" content="IE=edge" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover" />
  <meta name="description" content="OtGest - Plataforma avanzada de gestión." />
  <meta name="keywords" content="OtGest, Gestión, Órdenes de Trabajo" />
  <meta name="author" content="OtGest" />

  <!-- Icono Favicon -->
  <link rel="shortcut icon" type="image/png" href="<?= base_url('assets/images/logos/favicon.png') ?>" />

  <!-- CSS Principal y Librerías (Estándar PACSLine / Modernize) -->
  <link rel="stylesheet" href="<?= base_url('assets/css/styles.css') ?>?v=<?= filemtime(FCPATH . 'assets/css/styles.css') ?>" />
  <link rel="stylesheet" href="<?= base_url('assets/libs/sweetalert2/dist/sweetalert2.min.css') ?>" />
  <link rel="stylesheet" href="<?= base_url('assets/libs/select2/dist/css/select2.min.css') ?>" />
  <link rel="stylesheet" href="<?= base_url('assets/libs/bootstrap-datepicker/dist/css/bootstrap-datepicker.min.css') ?>" />
  <link rel="stylesheet" href="<?= base_url('assets/libs/daterangepicker/daterangepicker.css') ?>" />
  <link rel="stylesheet" href="<?= base_url('assets/libs/@claviska/jquery-minicolors/jquery.minicolors.css') ?>" />
  <link rel="stylesheet" href="<?= base_url('assets/css/custom.css') ?>?v=<?= filemtime(FCPATH . 'assets/css/custom.css') ?>" />

  <title><?= isset($title) ? esc($title) . ' | OtGest' : 'OtGest | Sistema de Gestión' ?></title>
</head>

<body>
  <div id="main-wrapper">
    <?= view('template/aside') ?>
    <!-- Inicio de la Cabecera -->
    <header class="topbar">
      <div class="with-vertical">
        <nav class="navbar navbar-expand-lg p-0">
          <ul class="navbar-nav">
            <li class="nav-item nav-icon-hover-bg rounded-circle ms-n2">
              <button type="button" class="nav-link sidebartoggler btn border-0 bg-transparent shadow-none" id="headerCollapse" aria-label="Alternar menú lateral">
                <i class="ti ti-menu-2"></i>
              </button>
            </li>
          </ul>

          <div class="d-block d-lg-none py-3">
            <a href="<?= base_url() ?>" class="text-nowrap logo-img text-decoration-none d-flex align-items-center">
              <img src="<?= base_url('assets/images/logos/dark-logo.svg') ?>" class="dark-logo" alt="OtGest" />
              <img src="<?= base_url('assets/images/logos/light-logo.svg') ?>" class="light-logo" alt="OtGest" />
            </a>
          </div>

          <div class="d-flex align-items-center justify-content-end ms-auto" id="navbarNav">
            <ul class="navbar-nav flex-row ms-auto align-items-center justify-content-center gap-2">
              <!-- Alternar tema claro / oscuro -->
              <li class="nav-item nav-icon-hover-bg rounded-circle">
                <button type="button" class="nav-link dark-layout btn border-0 bg-transparent shadow-none" title="Modo oscuro" aria-label="Cambiar a modo oscuro">
                  <i class="ti ti-moon fs-6"></i>
                </button>
                <button type="button" class="nav-link light-layout btn border-0 bg-transparent shadow-none d-none" title="Modo claro" aria-label="Cambiar a modo claro">
                  <i class="ti ti-sun fs-6"></i>
                </button>
              </li>

              <?php
              $totalAlerts = $pendingImputations + $pendingTodosCount;
              if ($totalAlerts > 0):
              ?>
              <li class="nav-item dropdown nav-icon-hover-bg rounded-circle">
                <button type="button" class="nav-link position-relative btn border-0 bg-transparent shadow-none" id="dropNotifications" data-bs-toggle="dropdown" aria-expanded="false" title="Tienes <?= $totalAlerts ?> notificaciones pendientes" aria-label="Notificaciones">
                  <i class="ti ti-bell-ringing text-danger fs-6"></i>
                  <span class="badge rounded-pill bg-danger header-notification-badge">
                    <?= $totalAlerts ?>
                  </span>
                </button>
                <div class="dropdown-menu dropdown-menu-end dropdown-menu-animate-up py-3 px-3 notification-dropdown-width" aria-labelledby="dropNotifications">
                  <h6 class="mb-3 fw-semibold">Notificaciones</h6>
                  <div class="message-body">
                    <?php if ($pendingImputations > 0): ?>
                    <a href="<?= base_url('orders?imputada=0') ?>" class="d-flex align-items-center gap-3 py-2 text-decoration-none dropdown-item rounded-2">
                      <span class="d-flex align-items-center justify-content-center bg-danger-subtle rounded-circle p-2 text-danger">
                        <i class="ti ti-alert-triangle fs-5"></i>
                      </span>
                      <div class="w-100">
                        <h6 class="mb-0 fs-3 fw-semibold">Órdenes sin imputar</h6>
                        <span class="fs-2 d-block text-muted">Tienes <?= $pendingImputations ?> órdenes sin imputar</span>
                      </div>
                    </a>
                    <?php endif; ?>

                    <?php if ($pendingTodosCount > 0): ?>
                    <a href="<?= base_url('todos') ?>" class="d-flex align-items-center gap-3 py-2 text-decoration-none dropdown-item rounded-2">
                      <span class="d-flex align-items-center justify-content-center bg-warning-subtle rounded-circle p-2 text-warning">
                        <i class="ti ti-list-check fs-5"></i>
                      </span>
                      <div class="w-100">
                        <h6 class="mb-0 fs-3 fw-semibold">Tareas pendientes</h6>
                        <span class="fs-2 d-block text-muted">Tienes <?= $pendingTodosCount ?> tareas pendientes</span>
                      </div>
                    </a>
                    <?php endif; ?>
                  </div>
                </div>
              </li>
              <?php endif; ?>

              <!-- Menú de Cuenta -->
              <li class="nav-item dropdown">
                <button type="button" class="nav-link pe-0 btn border-0 bg-transparent shadow-none" id="drop1" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Menú de cuenta">
                  <div class="d-flex align-items-center">
                    <div class="user-profile-img">
                      <img src="<?= esc($avatarUrl) ?>" class="rounded-circle object-fit-cover" width="35" height="35" alt="Avatar" />
                    </div>
                  </div>
                </button>
                <div class="dropdown-menu content-dd dropdown-menu-end dropdown-menu-animate-up" aria-labelledby="drop1">
                  <div class="profile-dropdown position-relative" data-simplebar>
                    <div class="py-3 px-7 pb-0">
                      <h5 class="mb-0 fs-5 fw-semibold">Mi Cuenta</h5>
                    </div>
                    <div class="d-flex align-items-center py-9 mx-7 border-bottom">
                      <img src="<?= esc($avatarUrl) ?>" class="rounded-circle object-fit-cover" width="64" height="64" alt="Avatar" />
                      <div class="ms-3">
                        <h5 class="mb-1 fs-3"><?= esc($displayName) ?></h5>
                        <span class="mb-1 d-block text-muted"><?= esc($displayRole) ?></span>
                        <p class="mb-0 d-flex align-items-center gap-2 fs-2 text-muted">
                          <i class="ti ti-mail fs-4"></i> <?= esc($displayEmail) ?>
                        </p>
                      </div>
                    </div>
                    <div class="d-grid gap-2 py-4 px-7 pt-4">
                      <a href="<?= base_url('profile') ?>" class="btn btn-sm btn-primary w-100">Mi Perfil</a>
                      <a href="<?= url_to('logout') ?>" class="btn btn-sm btn-outline-primary w-100">Cerrar Sesión</a>
                      <div class="text-center mt-2 fs-2 text-muted">
                        <small>OtGest - 2.0</small>
                      </div>
                    </div>
                  </div>
                </div>
              </li>
            </ul>
          </div>
        </nav>
      </div>
    </header>
    <!-- Fin de la Cabecera -->
    <div class="body-wrapper">
      <div class="container-fluid">
