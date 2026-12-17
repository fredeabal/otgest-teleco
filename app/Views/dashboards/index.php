<!-- =====================================================================
     PANEL DE USUARIO (Estilo PACSLine / Modernize)
     ===================================================================== -->
<div class="card mb-4">
  <div class="card-header bg-primary-subtle d-flex justify-content-between align-items-center flex-wrap gap-2">
    <h5 class="mb-0 text-primary fw-semibold">Panel de usuario</h5>
    <button type="submit" form="dashboardFilterForm" formaction="<?= site_url('dashboard/export') ?>" class="btn btn-sm btn-primary" data-no-spinner="1" title="Exportar a Excel (CSV)">
      <i class="ti ti-file-spreadsheet me-1"></i>Exportar CSV
    </button>
  </div>
  <div class="card-body">
    <form method="get" action="<?= base_url('dashboard') ?>" id="dashboardFilterForm" class="row g-3 align-items-end mb-4" autocomplete="off">
      <div class="col-12 col-md-4">
        <label for="dashboard-filter" class="form-label fs-2 fw-semibold">Periodo</label>
        <div class="input-group flex-nowrap">
          <span class="input-group-text"><i class="ti ti-calendar-stats"></i></span>
          <select name="filter" id="dashboard-filter" class="form-select">
            <option value="total" <?= ($currentFilter ?? '') === 'total' ? 'selected' : '' ?>>Histórico</option>
            <option value="12months" <?= ($currentFilter ?? '') === '12months' ? 'selected' : '' ?>>Últimos 12 meses</option>
            <option value="day" <?= ($currentFilter ?? '') === 'day' ? 'selected' : '' ?>>Hoy</option>
            <option value="month" <?= ($currentFilter ?? 'month') === 'month' ? 'selected' : '' ?>>Este mes</option>
            <option value="year" <?= ($currentFilter ?? '') === 'year' ? 'selected' : '' ?>>Este año</option>
            <option value="custom" <?= ($currentFilter ?? '') === 'custom' ? 'selected' : '' ?>>Personalizado</option>
          </select>
        </div>
      </div>

      <div id="custom-date-start-wrap" class="col-6 col-md-4 <?= ($currentFilter ?? '') === 'custom' ? '' : 'd-none' ?>">
        <label for="start_date" class="form-label fs-2 fw-semibold">Fecha desde</label>
        <div class="input-group flex-nowrap">
          <span class="input-group-text"><i class="ti ti-calendar"></i></span>
          <input type="text" name="start_date" id="start_date" class="form-control datepicker-input" placeholder="dd/mm/aaaa" value="<?= esc($startDate ?? '') ?>">
        </div>
      </div>

      <div id="custom-date-end-wrap" class="col-6 col-md-4 <?= ($currentFilter ?? '') === 'custom' ? '' : 'd-none' ?>">
        <label for="end_date" class="form-label fs-2 fw-semibold">Fecha hasta</label>
        <div class="input-group flex-nowrap">
          <span class="input-group-text"><i class="ti ti-calendar"></i></span>
          <input type="text" name="end_date" id="end_date" class="form-control datepicker-input" placeholder="dd/mm/aaaa" value="<?= esc($endDate ?? '') ?>">
        </div>
      </div>
    </form>

<script>
document.addEventListener("DOMContentLoaded", function() {
    const filterSelect = document.getElementById('dashboard-filter');
    const form = document.getElementById('dashboardFilterForm');
    const startWrap = document.getElementById('custom-date-start-wrap');
    const endWrap = document.getElementById('custom-date-end-wrap');
    const startInput = document.getElementById('start_date');
    const endInput = document.getElementById('end_date');

    function toggleCustomDates(val) {
        const isCustom = val === 'custom';
        if (startWrap) startWrap.classList.toggle('d-none', !isCustom);
        if (endWrap) endWrap.classList.toggle('d-none', !isCustom);
        if (!isCustom) {
            form.submit();
        }
    }

    function maybeSubmitCustomRange() {
        if (filterSelect && filterSelect.value === 'custom' && startInput && endInput && startInput.value && endInput.value) {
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
            inp.addEventListener('change', maybeSubmitCustomRange);
        }
    });

    if (window.jQuery) {
        window.jQuery('#start_date, #end_date').on('changeDate', maybeSubmitCustomRange);
    }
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
