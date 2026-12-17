<!-- =====================================================================
     PANEL DE USUARIO (Estilo PACSLine / Modernize)
     ===================================================================== -->
<div class="card mb-4">
  <div class="card-header bg-primary-subtle d-flex justify-content-between align-items-center flex-wrap gap-2">
    <h5 class="mb-0 text-primary fw-semibold">Panel de usuario</h5>
    <form method="get" action="<?= base_url('dashboard') ?>" id="dashboardFilterForm" class="d-flex flex-wrap align-items-center gap-2" autocomplete="off">
      <div class="input-group input-group-sm flex-nowrap">
        <div class="flex-grow-1 min-w-0 max-w-180px">
          <select name="filter" id="dashboard-filter" class="form-select form-select-sm">
            <option value="total" <?= ($currentFilter ?? '') === 'total' ? 'selected' : '' ?>>Histórico (Todo)</option>
            <option value="12months" <?= ($currentFilter ?? '') === '12months' ? 'selected' : '' ?>>12 Meses</option>
            <option value="day" <?= ($currentFilter ?? '') === 'day' ? 'selected' : '' ?>>Hoy</option>
            <option value="month" <?= ($currentFilter ?? 'month') === 'month' ? 'selected' : '' ?>>Este Mes</option>
            <option value="year" <?= ($currentFilter ?? '') === 'year' ? 'selected' : '' ?>>Este Año</option>
            <option value="custom" <?= ($currentFilter ?? '') === 'custom' ? 'selected' : '' ?>>Personalizado</option>
          </select>
        </div>
        <input type="text" name="start_date" id="start_date" class="form-control datepicker-input custom-date-input w-120px <?= ($currentFilter ?? '') === 'custom' ? '' : 'd-none' ?>" placeholder="Inicio" value="<?= esc($startDate ?? '') ?>">
        <input type="text" name="end_date" id="end_date" class="form-control datepicker-input custom-date-input w-120px <?= ($currentFilter ?? '') === 'custom' ? '' : 'd-none' ?>" placeholder="Fin" value="<?= esc($endDate ?? '') ?>">
        <button type="submit" formaction="<?= site_url('dashboard/export') ?>" class="btn btn-sm btn-outline-primary" data-no-spinner="1" title="Exportar a Excel (CSV)">
          <i class="ti ti-file-spreadsheet fs-4"></i>
        </button>
      </div>
    </form>
  </div>
  <div class="card-body">

<script>
document.addEventListener("DOMContentLoaded", function() {
    const filterSelect = document.getElementById('dashboard-filter');
    const form = document.getElementById('dashboardFilterForm');
    const startInput = document.getElementById('start_date');
    const endInput = document.getElementById('end_date');

    function toggleCustomDates(val) {
        const isCustom = val === 'custom';
        startInput.classList.toggle('d-none', !isCustom);
        endInput.classList.toggle('d-none', !isCustom);
        if (!isCustom) {
            form.submit();
        }
    }

    if (filterSelect) {
        filterSelect.addEventListener('change', function() {
            toggleCustomDates(this.value);
        });
    }

    [startInput, endInput].forEach(function(inp) {
        if (inp) {
            inp.addEventListener('change', function() {
                if (filterSelect.value === 'custom' && startInput.value && endInput.value) {
                    form.submit();
                }
            });
        }
    });
});
</script>

<!-- =====================================================================
     TARJETAS DE ESTADÍSTICAS (MÉTRICAS DEL USUARIO)
     ===================================================================== -->
<div class="row">
    <!-- Card Instalaciones -->
    <div class="col-xl-3 col-lg-4 col-md-6 mb-4">
        <div class="card bg-card-instalaciones overflow-hidden h-100 rounded-3 shadow-sm position-relative border-0">
            <div class="card-body dashboard-card-content p-4">
                <h6 class="text-white fw-medium mb-1 fs-4">Instalaciones</h6>
                <h2 class="text-white fw-bolder mb-0 display-6"><?= esc($metrics['INSTALACION'] ?? 0) ?></h2>
            </div>
            <i class="ti ti-hammer dashboard-card-icon text-white"></i>
        </div>
    </div>

    <!-- Card Averías -->
    <div class="col-xl-3 col-lg-4 col-md-6 mb-4">
        <div class="card bg-card-averias overflow-hidden h-100 rounded-3 shadow-sm position-relative border-0">
            <div class="card-body dashboard-card-content p-4">
                <h6 class="text-white fw-medium mb-1 fs-4">Averías</h6>
                <h2 class="text-white fw-bolder mb-0 display-6"><?= esc($metrics['AVERIA'] ?? 0) ?></h2>
            </div>
            <i class="ti ti-tool dashboard-card-icon text-white"></i>
        </div>
    </div>

    <!-- Card Modificaciones -->
    <div class="col-xl-3 col-lg-4 col-md-6 mb-4">
        <div class="card bg-card-modificaciones overflow-hidden h-100 rounded-3 shadow-sm position-relative border-0">
            <div class="card-body dashboard-card-content p-4">
                <h6 class="text-white fw-medium mb-1 fs-4">Modificaciones</h6>
                <h2 class="text-white fw-bolder mb-0 display-6"><?= esc($metrics['MODIFICACION'] ?? 0) ?></h2>
            </div>
            <i class="ti ti-settings dashboard-card-icon text-white"></i>
        </div>
    </div>

    <!-- Card Traslados -->
    <div class="col-xl-3 col-lg-4 col-md-6 mb-4">
        <div class="card bg-card-traslados overflow-hidden h-100 rounded-3 shadow-sm position-relative border-0">
            <div class="card-body dashboard-card-content p-4">
                <h6 class="text-white fw-medium mb-1 fs-4">Traslados</h6>
                <h2 class="text-white fw-bolder mb-0 display-6"><?= esc($metrics['TRASLADO'] ?? 0) ?></h2>
            </div>
            <i class="ti ti-truck dashboard-card-icon text-white"></i>
        </div>
    </div>

    <!-- Card Portabilidad -->
    <div class="col-xl-3 col-lg-4 col-md-6 mb-4">
        <div class="card bg-card-portabilidad overflow-hidden h-100 rounded-3 shadow-sm position-relative border-0">
            <div class="card-body dashboard-card-content p-4">
                <h6 class="text-white fw-medium mb-1 fs-4">Portabilidad</h6>
                <h2 class="text-white fw-bolder mb-0 display-6"><?= esc($metrics['PORTABILIDAD'] ?? 0) ?></h2>
            </div>
            <i class="ti ti-arrows-left-right dashboard-card-icon text-white"></i>
        </div>
    </div>

    <!-- Card Bajas -->
    <div class="col-xl-3 col-lg-4 col-md-6 mb-4">
        <div class="card bg-card-bajas overflow-hidden h-100 rounded-3 shadow-sm position-relative border-0">
            <div class="card-body dashboard-card-content p-4">
                <h6 class="text-white fw-medium mb-1 fs-4">Bajas</h6>
                <h2 class="text-white fw-bolder mb-0 display-6"><?= esc($metrics['BAJA'] ?? 0) ?></h2>
            </div>
            <i class="ti ti-mood-sad dashboard-card-icon text-white"></i>
        </div>
    </div>

    <!-- Card Auditorias -->
    <div class="col-xl-3 col-lg-4 col-md-6 mb-4">
        <div class="card bg-card-auditorias overflow-hidden h-100 rounded-3 shadow-sm position-relative border-0">
            <div class="card-body dashboard-card-content p-4">
                <h6 class="text-white fw-medium mb-1 fs-4">Auditorias</h6>
                <h2 class="text-white fw-bolder mb-0 display-6"><?= esc($metrics['AUDITORIA'] ?? 0) ?></h2>
            </div>
            <i class="ti ti-eye dashboard-card-icon text-white"></i>
        </div>
    </div>

    <!-- Card Total -->
    <div class="col-xl-3 col-lg-4 col-md-6 mb-4">
        <div class="card bg-card-total overflow-hidden h-100 rounded-3 shadow-sm position-relative border-0">
            <div class="card-body dashboard-card-content p-4">
                <h6 class="text-white fw-medium mb-1 fs-4">Total</h6>
                <h2 class="text-white fw-bolder mb-0 display-6"><?= esc($metrics['TOTAL'] ?? 0) ?></h2>
            </div>
            <i class="ti ti-box dashboard-card-icon text-white"></i>
        </div>
    </div>
    </div>
  </div>
</div>

<!-- =====================================================================
     GRÁFICO ESTADÍSTICO
     ===================================================================== -->
<?php
  $titles = [
      'day' => 'Estadísticas (Hoy)',
      'month' => 'Estadísticas (Este Mes)',
      'year' => 'Estadísticas (Este Año)',
      'custom' => 'Estadísticas (Periodo Personalizado)',
      '12months' => 'Estadísticas (Últimos 12 meses)',
      'total' => 'Estadísticas Globales (Histórico)'
  ];
  $chartTitle = $titles[$currentFilter ?? 'month'] ?? 'Estadísticas Globales';
?>
<div class="card">
    <div class="card-header bg-primary-subtle d-flex justify-content-between align-items-center">
        <h5 class="mb-0 text-primary fw-semibold"><?= esc($chartTitle) ?></h5>
    </div>
    <div class="card-body">
        <div id="stats-chart"></div>
    </div>
</div>

<!-- Importar ApexCharts (local) -->
<script src="<?= base_url('assets/libs/apexcharts/dist/apexcharts.min.js') ?>"></script>

<script>
document.addEventListener("DOMContentLoaded", function() {
    var chartLabels = <?= $chartLabels ?? '[]' ?>;
    var chartData = <?= $chartData ?? '[]' ?>;

    var isDark = document.documentElement.getAttribute('data-bs-theme') === 'dark';
    var foreColor = isDark ? '#a1aab2' : '#5a6a85';
    var gridBorderColor = isDark ? 'rgba(255,255,255,0.05)' : 'rgba(0,0,0,0.05)';

    var options = {
        series: [{
            name: "Órdenes",
            data: chartData
        }],
        chart: {
            height: 350,
            type: 'area',
            fontFamily: "'Plus Jakarta Sans', sans-serif",
            foreColor: foreColor,
            toolbar: { show: false },
            zoom: { enabled: false },
            background: 'transparent',
            animations: {
                enabled: true,
                easing: 'easeinout',
                speed: 800
            }
        },
        colors: ['#5d87ff'],
        dataLabels: {
            enabled: false
        },
        stroke: {
            curve: 'smooth',
            width: 3
        },
        fill: {
            type: 'gradient',
            gradient: {
                shadeIntensity: 1,
                opacityFrom: 0.4,
                opacityTo: 0.05,
                stops: [0, 90, 100]
            }
        },
        markers: {
            size: 5,
            colors: ["#fff"],
            strokeColors: "#5d87ff",
            strokeWidth: 2,
            hover: { size: 7 }
        },
        xaxis: {
            categories: chartLabels,
            axisBorder: { show: false },
            axisTicks: { show: false },
            tooltip: { enabled: false },
            labels: {
                style: {
                    colors: foreColor
                }
            }
        },
        yaxis: {
            labels: {
                style: {
                    colors: foreColor
                }
            }
        },
        grid: {
            borderColor: gridBorderColor,
            strokeDashArray: 0,
            yaxis: { lines: { show: true } }
        },
        theme: {
            mode: isDark ? 'dark' : 'light'
        },
        tooltip: {
            theme: isDark ? 'dark' : 'light'
        }
    };

    var chart = new ApexCharts(document.querySelector("#stats-chart"), options);
    chart.render();
});
</script>
