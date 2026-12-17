<!DOCTYPE html>
<html lang="es" dir="ltr" data-bs-theme="light" data-color-theme="Blue_Theme" data-layout="vertical">
<head>
  <script>
    (function() {
      var saved = localStorage.getItem('theme');
      var theme = saved || (window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light');
      document.documentElement.setAttribute('data-bs-theme', theme);
    })();
  </script>
  <meta charset="UTF-8" />
  <meta http-equiv="X-UA-Compatible" content="IE=edge" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>OtGest | Activa tu cuenta</title>
  <meta name="theme-color" content="#5d87ff" />

  <link rel="shortcut icon" type="image/png" href="<?= base_url('assets/images/logos/favicon.png') ?>" />
  <link rel="stylesheet" href="<?= base_url('assets/css/styles.css') ?>?v=<?= filemtime(FCPATH . 'assets/css/styles.css') ?>" />
  <link rel="stylesheet" href="<?= base_url('assets/css/custom.css') ?>?v=<?= filemtime(FCPATH . 'assets/css/custom.css') ?>" />
  <link rel="stylesheet" href="<?= base_url('assets/libs/sweetalert2/dist/sweetalert2.min.css') ?>" />
</head>
<body>

  <div id="main-wrapper" class="auth-customizer-none">
    <div class="position-relative overflow-hidden min-vh-100 w-100">
      <div class="position-relative z-index-5">
        <div class="row min-vh-100 g-0">
          <div class="col-xl-7 col-xxl-8 d-none d-xl-flex flex-column justify-content-center align-items-center bg-primary-gradient position-relative">
            <div id="particles-js" class="position-absolute w-100 h-100 top-0 start-0 z-index-1"></div>

            <div class="px-5 position-relative z-index-2 text-center text-xl-start mx-auto w-100 auth-hero-copy">
              <h1 class="text-white display-4 fw-bolder mb-3 auth-hero-heading">
                Activa tu cuenta.
              </h1>
              <p class="text-white fs-5 mb-0 opacity-75">
                Introduce el código enviado a tu correo para empezar.
              </p>
            </div>
          </div>

          <div class="col-12 col-xl-5 col-xxl-4 bg-body d-flex justify-content-center align-items-center p-4 min-vh-100">
            <div class="auth-max-width w-100 col-sm-8 col-md-6 col-xl-9 px-4">
              <a href="<?= base_url() ?>" class="text-nowrap logo-img d-flex align-items-center justify-content-center mb-5 text-decoration-none">
                <img src="<?= base_url('assets/images/logos/dark-logo.svg') ?>" class="dark-logo login-logo" alt="OtGest" />
                <img src="<?= base_url('assets/images/logos/light-logo.svg') ?>" class="light-logo login-logo" alt="OtGest" />
              </a>

              <h3 class="mb-1 fw-bolder">Activa tu cuenta</h3>
              <p class="text-muted mb-4">Te hemos enviado un código a tu correo electrónico. Ingrésalo a continuación para activar tu cuenta.</p>

              <form action="<?= url_to('auth-action-verify') ?>" method="post" id="activationForm" novalidate autocomplete="off">
                <?= csrf_field() ?>

                <div class="mb-4">
                  <label for="token" class="form-label fw-semibold">Código de Activación</label>
                  <input type="text" class="form-control text-center fs-5" id="token" name="token" autocomplete="one-time-code" placeholder="000000" inputmode="numeric" value="<?= old('token') ?>" autofocus>
                </div>

                <button type="submit" class="btn btn-primary w-100 py-2 fs-4 fw-semibold rounded-2 shadow-sm mb-3" id="activationBtn">
                  <i class="ti ti-check me-1"></i> Activar Cuenta
                </button>

                <div class="text-center">
                  <a class="text-primary fw-medium fs-3 text-decoration-none" href="<?= url_to('auth-action-show') ?>">Reenviar correo de confirmación</a>
                </div>
              </form>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>

  <script src="<?= base_url('assets/libs/bootstrap/dist/js/bootstrap.bundle.min.js') ?>"></script>
  <script src="<?= base_url('assets/libs/sweetalert2/dist/sweetalert2.min.js') ?>"></script>
  <script src="<?= base_url('assets/libs/particles.js/particles.min.js') ?>"></script>
  <script>
    document.addEventListener("DOMContentLoaded", function() {
      const toastMessage = <?= json_encode(session()->getFlashdata('message') ?? session()->getFlashdata('success'), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) ?>;
      const toastError   = <?= json_encode(session()->getFlashdata('error'), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) ?>;
      const toastErrors  = <?= json_encode(session()->getFlashdata('errors'), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) ?>;
      const isDark       = document.documentElement.getAttribute('data-bs-theme') === 'dark';

      const systemAlert = Swal.mixin({
        position: 'center',
        showConfirmButton: false,
        buttonsStyling: false,
        timer: 4500,
        timerProgressBar: true,
        background: isDark ? '#0b1114' : '#f8f9fa',
        color: isDark ? '#fff' : '#0b1114',
      });

      const escapeHtml = (str) => String(str)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');

      if (toastMessage) {
        systemAlert.fire({ icon: 'success', title: '¡Completado!', text: String(toastMessage), iconColor: '#34c759' });
      }
      if (toastError) {
        systemAlert.fire({ icon: 'error', title: 'Error', text: String(toastError), iconColor: '#b31b34' });
      }
      if (toastErrors) {
        const errorContent = typeof toastErrors === 'object' && toastErrors !== null
          ? (Array.isArray(toastErrors) ? toastErrors : Object.values(toastErrors)).map(escapeHtml).join('<br>')
          : escapeHtml(toastErrors);
        systemAlert.fire({ icon: 'error', title: 'Datos inválidos', html: `<div class="text-center">${errorContent}</div>`, iconColor: '#b31b34' });
      }

      const form = document.getElementById('activationForm');
      const btn  = document.getElementById('activationBtn');
      if (form && btn) {
        form.addEventListener('submit', function(e) {
          if (btn.disabled) {
            e.preventDefault();
            return;
          }
          btn.disabled = true;
          btn.innerHTML = '<span class="spinner-border spinner-border-sm me-2" role="status" aria-hidden="true"></span>Activando...';
        });
      }

      if (document.getElementById('particles-js') && typeof particlesJS === 'function') {
        particlesJS("particles-js", {
          "particles": {
            "number": { "value": 70, "density": { "enable": true, "value_area": 800 } },
            "color": { "value": "#ffffff" },
            "shape": { "type": "circle" },
            "opacity": { "value": 0.45, "random": false },
            "size": { "value": 3, "random": true },
            "line_linked": { "enable": true, "distance": 150, "color": "#ffffff", "opacity": 0.35, "width": 1 },
            "move": { "enable": true, "speed": 4, "direction": "none", "out_mode": "out" }
          },
          "interactivity": {
            "detect_on": "canvas",
            "events": { "onhover": { "enable": true, "mode": "repulse" }, "resize": true },
            "modes": { "repulse": { "distance": 160, "duration": 0.4 } }
          },
          "retina_detect": true
        });
      }
    });
  </script>
</body>
</html>
