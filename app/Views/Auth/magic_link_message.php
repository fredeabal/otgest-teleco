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
  <title>OtGest | Revisa tu correo</title>
  <meta name="theme-color" content="#5d87ff" />

  <link rel="shortcut icon" type="image/png" href="<?= base_url('assets/images/logos/favicon.png') ?>" />
  <link rel="stylesheet" href="<?= base_url('assets/css/styles.css') ?>?v=<?= filemtime(FCPATH . 'assets/css/styles.css') ?>" />
  <link rel="stylesheet" href="<?= base_url('assets/css/custom.css') ?>?v=<?= filemtime(FCPATH . 'assets/css/custom.css') ?>" />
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
                Enlace enviado.
              </h1>
              <p class="text-white fs-5 mb-0 opacity-75">
                Revisa tu bandeja de entrada para acceder de nuevo a OtGest.
              </p>
            </div>
          </div>

          <div class="col-12 col-xl-5 col-xxl-4 bg-body d-flex justify-content-center align-items-center p-4 min-vh-100">
            <div class="auth-max-width w-100 col-sm-8 col-md-6 col-xl-9 px-4 text-center">
              <a href="<?= base_url() ?>" class="text-nowrap logo-img d-flex align-items-center justify-content-center mb-5 text-decoration-none">
                <img src="<?= base_url('assets/images/logos/dark-logo.svg') ?>" class="dark-logo login-logo" alt="OtGest" />
                <img src="<?= base_url('assets/images/logos/light-logo.svg') ?>" class="light-logo login-logo" alt="OtGest" />
              </a>

              <div class="mb-4">
                <span class="d-inline-flex align-items-center justify-content-center rounded-circle bg-primary-subtle text-primary round-50">
                  <i class="ti ti-mail-check fs-7"></i>
                </span>
              </div>

              <h3 class="mb-2 fw-bolder">Revisa tu correo</h3>
              <p class="mb-3 text-muted">
                Hemos enviado un enlace de recuperación a tu bandeja de entrada.
              </p>
              <p class="fs-2 text-muted mb-4">
                <em>No olvides revisar tu carpeta de spam si no lo encuentras.</em>
              </p>

              <a href="<?= url_to('login') ?>" class="btn btn-primary w-100 py-2 fs-4 fw-semibold rounded-2 shadow-sm">
                <i class="ti ti-arrow-left me-1"></i> Volver al inicio de sesión
              </a>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>

  <script src="<?= base_url('assets/libs/bootstrap/dist/js/bootstrap.bundle.min.js') ?>"></script>
  <script src="<?= base_url('assets/libs/particles.js/particles.min.js') ?>"></script>
  <script>
    document.addEventListener("DOMContentLoaded", function() {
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
