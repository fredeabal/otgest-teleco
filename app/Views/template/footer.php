      </div>
    </div>
  </div>
  <!-- =====================================================================
       PIE DE PÁGINA Y SCRIPTS GLOBALES (FOOTER)
       ===================================================================== -->
  <script src="<?= base_url('assets/libs/jquery/dist/jquery.min.js') ?>"></script>
  <script src="<?= base_url('assets/libs/bootstrap/dist/js/bootstrap.bundle.min.js') ?>"></script>
  <script src="<?= base_url('assets/libs/simplebar/dist/simplebar.min.js') ?>"></script>
  <script src="<?= base_url('assets/js/theme/app.init.js') ?>"></script>
  <script src="<?= base_url('assets/js/theme/theme.js') ?>"></script>
  <script src="<?= base_url('assets/js/theme/app.min.js') ?>"></script>
  <script src="<?= base_url('assets/js/theme/sidebarmenu.js') ?>"></script>
  <script src="<?= base_url('assets/libs/select2/dist/js/select2.full.min.js') ?>"></script>
  <script src="<?= base_url('assets/libs/bootstrap-datepicker/dist/js/bootstrap-datepicker.min.js') ?>"></script>
  <script src="<?= base_url('assets/libs/bootstrap-datepicker/dist/locales/bootstrap-datepicker.es.min.js') ?>"></script>
  <script src="<?= base_url('assets/js/extra-libs/moment/moment.min.js') ?>"></script>
  <script src="<?= base_url('assets/libs/daterangepicker/daterangepicker.js') ?>"></script>
  <script src="<?= base_url('assets/libs/@claviska/jquery-minicolors/jquery.minicolors.min.js') ?>"></script>
  <script src="<?= base_url('assets/libs/sweetalert2/dist/sweetalert2.min.js') ?>"></script>
  <script src="<?= base_url('assets/libs/iconify/iconify-icon.min.js') ?>"></script>
  <script src="<?= base_url('assets/js/highlights/highlight.min.js') ?>"></script>

  <script>
    if (typeof hljs !== 'undefined') {
      hljs.initHighlightingOnLoad();
    }
    document.querySelectorAll("pre.code-view > code").forEach((codeBlock) => {
      codeBlock.textContent = codeBlock.innerHTML;
    });

    function applyTheme(theme) {
      document.documentElement.setAttribute('data-bs-theme', theme);
      localStorage.setItem('theme', theme);
      document.querySelectorAll('.dark-layout').forEach(function(el) {
        el.classList.toggle('d-none', theme === 'dark');
        el.style.display = theme === 'dark' ? 'none' : 'flex';
      });
      document.querySelectorAll('.light-layout').forEach(function(el) {
        el.classList.toggle('d-none', theme !== 'dark');
        el.style.display = theme === 'dark' ? 'flex' : 'none';
      });
    }

    (function() {
      var current = document.documentElement.getAttribute('data-bs-theme') || 'light';
      applyTheme(current);
    })();

    document.querySelectorAll('.dark-layout').forEach(function(el) {
      el.addEventListener('click', function() { applyTheme('dark'); });
    });
    document.querySelectorAll('.light-layout').forEach(function(el) {
      el.addEventListener('click', function() { applyTheme('light'); });
    });

    window.matchMedia('(prefers-color-scheme: dark)').addEventListener('change', function(e) {
      if (!localStorage.getItem('theme')) {
        applyTheme(e.matches ? 'dark' : 'light');
      }
    });

    setTimeout(function() {
      document.querySelectorAll('.alert-dismissible').forEach(function(el) {
        if (typeof bootstrap !== 'undefined') {
          new bootstrap.Alert(el).close();
        } else {
          el.style.display = 'none';
        }
      });
    }, 4000);

    // SweetAlert2 global submit interceptor (for forms con data-confirm)
    document.addEventListener("submit", function(e) {
      let form = e.target;
      if (form.hasAttribute("data-confirm") && !form.dataset.confirmed) {
        e.preventDefault();
        const isDark = document.documentElement.getAttribute('data-bs-theme') === 'dark';
        Swal.fire({
          title: '¿Confirmas esta acción?',
          text: form.getAttribute("data-confirm"),
          icon: 'warning',
          background: isDark ? '#0b1114' : '#f8f9fa',
          color: isDark ? '#ffffff' : '#0b1114',
          iconColor: '#5d87ff',
          showCancelButton: true,
          reverseButtons: true,
          customClass: {
            confirmButton: 'btn btn-danger ms-2',
            cancelButton: 'btn btn-dark'
          },
          buttonsStyling: false,
          confirmButtonText: 'Sí, confirmar',
          cancelButtonText: 'Cancelar'
        }).then((result) => {
          if (result.isConfirmed) {
            form.dataset.confirmed = "true";
            form.submit();
          }
        });
      }
    });

    // SweetAlert2 global click interceptor (for links/buttons con data-confirm)
    document.addEventListener("click", function(e) {
      let confirmEl = e.target.closest("[data-confirm]");
      if (confirmEl) {
        let form = confirmEl.closest("form");
        if (!form || !form.hasAttribute("data-confirm")) {
          e.preventDefault();
          const isDark = document.documentElement.getAttribute('data-bs-theme') === 'dark';
          Swal.fire({
            title: '¿Confirmas esta acción?',
            text: confirmEl.getAttribute("data-confirm"),
            icon: 'warning',
            background: isDark ? '#0b1114' : '#f8f9fa',
            color: isDark ? '#ffffff' : '#0b1114',
            iconColor: '#5d87ff',
            showCancelButton: true,
            reverseButtons: true,
            customClass: {
              confirmButton: 'btn btn-danger ms-2',
              cancelButton: 'btn btn-dark'
            },
            buttonsStyling: false,
            confirmButtonText: 'Sí, confirmar',
            cancelButtonText: 'Cancelar'
          }).then((result) => {
            if (result.isConfirmed) {
              if (form) {
                form.dataset.confirmed = "true";
                form.submit();
              } else if (confirmEl.tagName === 'A') {
                window.location.href = confirmEl.href;
              }
            }
          });
        }
      }
    });

    document.addEventListener("DOMContentLoaded", function() {
      const toastMessage = <?= json_encode(session()->getFlashdata('message') ?? session()->getFlashdata('success'), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) ?>;
      const toastError   = <?= json_encode(session()->getFlashdata('error'), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) ?>;
      const toastErrors  = <?= json_encode(session()->getFlashdata('errors'), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) ?>;
      const isDark       = document.documentElement.getAttribute('data-bs-theme') === 'dark';

      window.systemAlert = Swal.mixin({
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
        window.systemAlert.fire({ icon: 'success', title: '¡Completado!', text: String(toastMessage), iconColor: '#34c759' });
      }
      if (toastError) {
        window.systemAlert.fire({ icon: 'error', title: 'Error', text: String(toastError), iconColor: '#b31b34' });
      }
      if (toastErrors) {
        const errorContent = typeof toastErrors === 'object' && toastErrors !== null
          ? (Array.isArray(toastErrors) ? toastErrors : Object.values(toastErrors)).map(escapeHtml).join('<br>')
          : escapeHtml(toastErrors);
        window.systemAlert.fire({ icon: 'error', title: 'Datos inválidos', html: `<div class="text-center">${errorContent}</div>`, iconColor: '#b31b34' });
      }

      // Inicializar Select2 con buscador en todos los <select class="form-select">
      if (typeof jQuery !== 'undefined' && typeof jQuery.fn.select2 !== 'undefined') {
        jQuery('select.form-select').each(function() {
          const $el = jQuery(this);
          if ($el.hasClass('select2-hidden-accessible')) return;
          $el.select2({
            width: '100%',
            minimumResultsForSearch: 0,
            dropdownParent: $el.closest('.modal').length ? $el.closest('.modal') : jQuery(document.body),
            language: {
              noResults: function() { return 'Sin resultados'; }
            }
          }).on('select2:select select2:clear', function() {
            this.dispatchEvent(new Event('change', { bubbles: true }));
          });
        });
      }

      // Inicialización global reutilizable de Pickers (Fecha, Fecha+Hora, Hora y Color)
      if (typeof jQuery !== 'undefined' && typeof jQuery.fn.datepicker !== 'undefined') {
        jQuery.fn.datepicker.dates['es'] = {
          days: ['Domingo', 'Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes', 'Sábado'],
          daysShort: ['Dom', 'Lun', 'Mar', 'Mié', 'Jue', 'Vie', 'Sáb'],
          daysMin: ['Do', 'Lu', 'Ma', 'Mi', 'Ju', 'Vi', 'Sa'],
          months: ['Enero', 'Febrero', 'Marzo', 'Abril', 'Mayo', 'Junio', 'Julio', 'Agosto', 'Septiembre', 'Octubre', 'Noviembre', 'Diciembre'],
          monthsShort: ['Ene', 'Feb', 'Mar', 'Abr', 'May', 'Jun', 'Jul', 'Ago', 'Sep', 'Oct', 'Nov', 'Dic'],
          today: 'Hoy',
          clear: 'Limpiar',
          format: 'dd/mm/yyyy',
          titleFormat: 'MM yyyy',
          weekStart: 1
        };
      }

      const drpLocaleEs = {
        format: 'DD/MM/YYYY HH:mm',
        applyLabel: 'Aplicar',
        cancelLabel: 'Limpiar',
        fromLabel: 'Desde',
        toLabel: 'Hasta',
        daysOfWeek: ['Do', 'Lu', 'Ma', 'Mi', 'Ju', 'Vi', 'Sá'],
        monthNames: ['Enero', 'Febrero', 'Marzo', 'Abril', 'Mayo', 'Junio', 'Julio', 'Agosto', 'Septiembre', 'Octubre', 'Noviembre', 'Diciembre'],
        firstDay: 1
      };

      window.initAppPickers = function(scope) {
        if (typeof jQuery === 'undefined') return;
        const $root = scope ? jQuery(scope) : jQuery(document);

        // 1. Datepicker (dd/mm/aaaa) - soporta .datepicker-input y .mydatepicker
        if (typeof jQuery.fn.datepicker !== 'undefined') {
          $root.find('input.datepicker-input, input.mydatepicker').each(function() {
            const $dp = jQuery(this);
            if ($dp.data('datepicker')) return;
            $dp.datepicker({
              format: 'dd/mm/yyyy',
              language: 'es',
              autoclose: true,
              todayHighlight: true,
              clearBtn: true,
              orientation: 'bottom auto'
            }).on('changeDate clearDate', function() {
              this.dispatchEvent(new Event('change', { bubbles: true }));
            });
          });
        }

        // 2. Datetimepicker (dd/mm/aaaa HH:mm)
        if (typeof jQuery.fn.daterangepicker !== 'undefined' && typeof moment !== 'undefined') {
          $root.find('input.datetimepicker-input').each(function() {
            const $dt = jQuery(this);
            if ($dt.data('daterangepicker')) return;
            const rawVal = ($dt.val() || '').trim();
            const parsed = rawVal ? moment(rawVal, ['DD/MM/YYYY HH:mm', 'YYYY-MM-DD HH:mm', 'YYYY-MM-DDTHH:mm'], true) : null;
            const startDate = (parsed && parsed.isValid()) ? parsed : moment().seconds(0);
            if (parsed && parsed.isValid()) {
              $dt.val(parsed.format('DD/MM/YYYY HH:mm'));
            }
            $dt.daterangepicker({
              singleDatePicker: true,
              timePicker: true,
              timePicker24Hour: true,
              timePickerIncrement: 5,
              autoUpdateInput: false,
              showDropdowns: true,
              startDate: startDate,
              locale: drpLocaleEs,
              applyButtonClasses: 'btn btn-sm btn-primary',
              cancelClass: 'btn btn-sm btn-dark'
            }).on('apply.daterangepicker', function(ev, picker) {
              jQuery(this).val(picker.startDate.format('DD/MM/YYYY HH:mm'));
              this.dispatchEvent(new Event('change', { bubbles: true }));
            }).on('cancel.daterangepicker', function() {
              jQuery(this).val('');
              this.dispatchEvent(new Event('change', { bubbles: true }));
            });
          });

          // 3. Timepicker (HH:mm 24h)
          $root.find('input.timepicker-input').each(function() {
            const $tm = jQuery(this);
            if ($tm.data('daterangepicker')) return;
            const rawVal = ($tm.val() || '').trim();
            const parsed = rawVal ? moment(rawVal, ['HH:mm', 'HH:mm:ss'], true) : null;
            const startTime = (parsed && parsed.isValid()) ? parsed : moment().hour(9).minute(0).seconds(0);
            if (parsed && parsed.isValid()) {
              $tm.val(parsed.format('HH:mm'));
            }
            $tm.daterangepicker({
              singleDatePicker: true,
              timePicker: true,
              timePicker24Hour: true,
              timePickerIncrement: 5,
              autoUpdateInput: false,
              startDate: startTime,
              locale: Object.assign({}, drpLocaleEs, { format: 'HH:mm' }),
              applyButtonClasses: 'btn btn-sm btn-primary',
              cancelClass: 'btn btn-sm btn-dark'
            }).on('show.daterangepicker', function(ev, picker) {
              picker.container.addClass('drp-timeonly');
              picker.container.find('.calendar-table').hide();
            }).on('apply.daterangepicker', function(ev, picker) {
              jQuery(this).val(picker.startDate.format('HH:mm'));
              this.dispatchEvent(new Event('change', { bubbles: true }));
            }).on('cancel.daterangepicker', function() {
              jQuery(this).val('');
              this.dispatchEvent(new Event('change', { bubbles: true }));
            });
          });
        }

        // 4. Colorpicker (#rrggbb — Modernize Minicolors)
        if (typeof jQuery.fn.minicolors !== 'undefined') {
          $root.find('input.colorpicker-input').each(function() {
            const $cp = jQuery(this);
            if ($cp.hasClass('minicolors-input')) return;
            const swatches = $cp.attr('data-swatches') || '#5d87ff|#49beff|#13deb9|#ffae1f|#fa896b|#7c4dff|#2a3547';
            $cp.minicolors({
              control: 'hue',
              format: 'hex',
              letterCase: 'lowercase',
              position: 'bottom left',
              swatches: swatches.split('|'),
              theme: 'bootstrap'
            });
          });
        }
      };

      window.initAppPickers(document);

      // Buscador global reutilizable para tablas y tarjetas móviles
      document.querySelectorAll('.table-search-input').forEach(function(input) {
        input.addEventListener('input', function() {
          const q              = input.value.toLowerCase().trim();
          const targetSelector = input.getAttribute('data-target');
          const cardsSelector  = input.getAttribute('data-cards-target');

          const table = targetSelector ? document.querySelector(targetSelector) : null;
          if (table) {
            table.querySelectorAll('tbody tr').forEach(function(row) {
              row.style.display = row.textContent.toLowerCase().includes(q) ? '' : 'none';
            });
          }

          const cardsWrap = cardsSelector ? document.querySelector(cardsSelector) : null;
          if (cardsWrap) {
            cardsWrap.querySelectorAll('.mobile-card-item').forEach(function(card) {
              card.style.display = card.textContent.toLowerCase().includes(q) ? '' : 'none';
            });
          }
        });
      });

      // Auto-resize para textareas
      const tx = document.getElementsByTagName("textarea");
      for (let i = 0; i < tx.length; i++) {
        tx[i].style.height = tx[i].scrollHeight + "px";
        tx[i].style.overflowY = "hidden";
        tx[i].addEventListener("input", function() {
          this.style.height = "auto";
          this.style.height = this.scrollHeight + "px";
        }, false);
      }

      // Spinner automático en botones de guardar / envío de formularios (.btn[type="submit"])
      document.addEventListener('submit', function(e) {
        const form = e.target;
        if (!form || form.tagName !== 'FORM') return;
        const btn = (e.submitter && e.submitter.matches('button[type="submit"].btn'))
          ? e.submitter
          : form.querySelector('button[type="submit"].btn');
        if (!btn || btn.dataset.noSpinner === '1' || btn.classList.contains('dropdown-item') || btn.querySelector('.spinner-border') || btn.disabled) {
          return;
        }

        setTimeout(function() {
          if (e.defaultPrevented) return;
          if (!btn.dataset.originalHtml) {
            btn.dataset.originalHtml = btn.innerHTML;
          }
          const icon = btn.querySelector('i.ti');
          const spinnerHtml = '<span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span>';
          if (icon) {
            icon.outerHTML = spinnerHtml;
          } else {
            btn.insertAdjacentHTML('afterbegin', spinnerHtml);
          }
          btn.disabled = true;
        }, 0);
      });

      window.addEventListener('pageshow', function(event) {
        if (!event.persisted) return;
        document.querySelectorAll('button[type="submit"].btn[data-original-html]').forEach(function(btn) {
          btn.innerHTML = btn.dataset.originalHtml;
          btn.disabled = false;
        });
      });
    });
  </script>

  <!-- Modal genérico para escáner QR / Código de barras -->
  <div class="modal fade" id="scannerModal" tabindex="-1" aria-labelledby="scannerModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content overflow-hidden border-0 shadow-lg">
        <div class="modal-header border-bottom">
          <h5 class="modal-title" id="scannerModalLabel"><i class="ti ti-barcode text-primary"></i> Escanear Código</h5>
          <div class="d-flex gap-2">
            <button type="button" class="btn btn-sm btn-primary" id="switchCameraBtn" title="Cambiar Cámara">
              <i class="ti ti-camera-rotate"></i>
            </button>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close" id="closeScannerBtn"></button>
          </div>
        </div>
        <div class="modal-body p-0 bg-dark scanner-modal-body">
          <div id="qr-reader" class="scanner-qr-reader">
            <!-- El feed de la cámara aparecerá aquí -->
          </div>
        </div>
      </div>
    </div>
  </div>

  <script src="<?= base_url('assets/libs/html5-qrcode/html5-qrcode.min.js') ?>"></script>
  <script>
    let html5QrCode = null;
    let isScanning = false;
    let currentFacingMode = "environment";
    let qrSuccessCb = null;

    function openScanner(targetElementId) {
        const modalEl = document.getElementById('scannerModal');
        const switchCamBtn = document.getElementById('switchCameraBtn');
        document.getElementById('qr-reader').innerHTML = '<div class="p-5 text-center text-muted"><div class="spinner-border text-primary mb-3" role="status"></div><p>Iniciando cámara...</p></div>';

        const modal = new bootstrap.Modal(modalEl);
        modal.show();

        const stopScanner = (andHide = false) => {
            if (html5QrCode && isScanning) {
                html5QrCode.stop().then(() => {
                    isScanning = false;
                    html5QrCode.clear();
                    if (andHide) modal.hide();
                }).catch(e => {
                    console.error("Error deteniendo escáner:", e);
                    if (andHide) modal.hide();
                });
            } else if (andHide) {
                modal.hide();
            }
        };

        qrSuccessCb = (decodedText) => {
            const targetEl = document.getElementById(targetElementId);
            if (targetEl) {
                if (targetEl.value.trim() !== '') {
                    targetEl.value += ' ' + decodedText;
                } else {
                    targetEl.value = decodedText;
                }
                if (typeof autoResizeTextarea === 'function') autoResizeTextarea(targetEl);
            }

            try {
                const audioCtx = new (window.AudioContext || window.webkitAudioContext)();
                const oscillator = audioCtx.createOscillator();
                oscillator.type = 'sine';
                oscillator.frequency.setValueAtTime(880, audioCtx.currentTime);
                oscillator.connect(audioCtx.destination);
                oscillator.start();
                oscillator.stop(audioCtx.currentTime + 0.1);
            } catch (e) {}

            stopScanner(true);
        };

        const config = { fps: 10, qrbox: { width: 250, height: 250 }, aspectRatio: 1.0 };

        const startCamera = (facingMode) => {
            if (html5QrCode && isScanning) {
                html5QrCode.stop().then(() => {
                    isScanning = false;
                    html5QrCode.clear();
                    startActualScanner(facingMode);
                }).catch(e => console.error(e));
            } else {
                startActualScanner(facingMode);
            }
        };

        const startActualScanner = (facingMode) => {
            if (!html5QrCode) html5QrCode = new Html5Qrcode("qr-reader");

            html5QrCode.start({ facingMode: facingMode }, config, qrSuccessCb)
            .then(() => {
                isScanning = true;
                currentFacingMode = facingMode;
                const videoEl = document.querySelector('#qr-reader video');
                if (videoEl && videoEl.srcObject) {
                    const tracks = videoEl.srcObject.getVideoTracks();
                    if (tracks.length > 0) {
                        const settings = tracks[0].getSettings();
                        const label = tracks[0].label.toLowerCase();
                        const isFrontal = (settings.facingMode === 'user') ||
                                          label.includes('front') ||
                                          label.includes('frontal') ||
                                          label.includes('user') ||
                                          label.includes('webcam') ||
                                          label.includes('facetime');
                        videoEl.style.transform = isFrontal ? "scaleX(-1)" : "none";
                    }
                }
            })
            .catch((err) => {
                console.error("Error iniciando cámara:", err);
                document.getElementById('qr-reader').innerHTML = '<div class="p-5 text-center text-danger"><i class="ti ti-alert-circle fs-1 mb-3 d-block"></i><p>No se pudo acceder a la cámara. Asegúrate de dar permisos.</p></div>';
            });
        };

        switchCamBtn.onclick = () => {
            const newMode = currentFacingMode === "environment" ? "user" : "environment";
            startCamera(newMode);
        };

        setTimeout(() => {
            currentFacingMode = "environment";
            startCamera(currentFacingMode);
        }, 300);

        modalEl.addEventListener('hidden.bs.modal', function () {
            stopScanner(false);
        }, { once: true });
    }
  </script>
</body>
</html>
