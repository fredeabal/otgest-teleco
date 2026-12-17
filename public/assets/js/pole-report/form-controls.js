/**
 * Controles de formulario del Parte de Seguridad en Postes:
 * - Tipo de poste y medio de acceso
 * - Badges en vivo de checklist (madera, escalera, EPIs/MEP)
 * - Alertas preventivas en tiempo real
 * - Chips de justificación, valores recordados y gestión de trabajadores/RP
 */
(function (global) {
    'use strict';

    function escapeAttr(str) {
        return String(str)
            .replace(/&/g, '&amp;')
            .replace(/"/g, '&quot;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;');
    }

    function escapeHtml(str) {
        return escapeAttr(str);
    }

    function getRadioVal(form, name, fallback) {
        const el = form.querySelector('input[name="' + name.replace(/"/g, '\\"') + '"]:checked');
        return el ? el.value : fallback;
    }

    // ---------------------------------------------------------------------
    // Tipo de poste -> mostrar comprobaciones de madera y adaptar opción D
    // ---------------------------------------------------------------------
    function initPoleTypeAndAccess(form) {
        const woodSection = document.getElementById('wood-checks-section');
        const optionDInput = document.getElementById('access_method_d');
        const optionDLabel = document.getElementById('access_method_d_label');

        const optionDMap = {
            madera: { value: 'TREPADORES', text: 'D/ Trepadores' },
            hormigon: { value: 'ESTRIBOS', text: 'D/ Estribos' },
            fibra: { value: 'HERRAMIENTA_ESPECIAL', text: 'D/ Peldaños' },
        };

        function refreshPoleType() {
            const checked = form.querySelector('input[name="pr_pole_type"]:checked');
            const type = checked ? checked.value : 'madera';

            if (woodSection) {
                woodSection.classList.toggle('d-none', type !== 'madera');
            }

            if (optionDInput && optionDLabel && optionDMap[type]) {
                optionDInput.value = optionDMap[type].value;
                optionDLabel.textContent = optionDMap[type].text;
            }
        }

        form.querySelectorAll('input[name="pr_pole_type"]').forEach(function (radio) {
            radio.addEventListener('change', refreshPoleType);
        });

        const ladderDetails = document.getElementById('ladder-details');
        function refreshLadderHint() {
            if (!ladderDetails) {
                return;
            }
            const method = getRadioVal(form, 'pr_access_method', 'ESCALERA_PATAS');
            const usesLadder = method === 'ESCALERA_PATAS' || method === 'ESCALERA';
            ladderDetails.classList.toggle('opacity-75', !usesLadder);
        }
        form.querySelectorAll('input[name="pr_access_method"]').forEach(function (r) {
            r.addEventListener('change', refreshLadderHint);
        });
        refreshLadderHint();
        refreshPoleType();
    }

    // ---------------------------------------------------------------------
    // Badges de resumen en vivo para acordeones (Poste, Escalera, EPIs/MEP)
    // ---------------------------------------------------------------------
    function initLiveChecklistBadges(form) {
        const woodBadge = document.getElementById('badge-wood-summary');
        const ladderBadge = document.getElementById('badge-ladder-summary');
        const episBadge = document.getElementById('badge-epis-summary');
        const allBadge = document.getElementById('badge-all-checks');

        function updateBadges() {
            const woodOk =
                getRadioVal(form, 'wood[check_1_riostra]', '1') === '1' &&
                getRadioVal(form, 'wood[check_2_buried]', 'SI') === 'SI' &&
                getRadioVal(form, 'wood[check_3_visual]', 'SI') === 'SI' &&
                getRadioVal(form, 'wood[check_4_push]', 'buen_estado') === 'buen_estado' &&
                getRadioVal(form, 'wood[check_5_hammer]', 'buen_estado') === 'buen_estado' &&
                getRadioVal(form, 'wood[check_6_punch]', 'buen_estado') === 'buen_estado' &&
                getRadioVal(form, 'wood[conditions_changed]', 'NO') === 'NO';

            if (woodBadge) {
                woodBadge.textContent = woodOk ? 'Todo conforme' : 'Revisar incidencia';
                woodBadge.className = 'badge fs-2 fw-semibold ' + (woodOk ? 'bg-success-subtle text-success' : 'bg-danger-subtle text-danger');
            }

            const keys = ['a', 'b', 'c', 'd', 'e', 'f', 'g'];
            let hasNo = getRadioVal(form, 'ladder[safe]', 'SI') === 'NO';
            keys.forEach(function (k) {
                if (getRadioVal(form, 'ladder[' + k + ']', 'SI') === 'NO') {
                    hasNo = true;
                }
            });
            if (ladderBadge) {
                ladderBadge.textContent = hasNo ? 'Insegura / Revisar' : '7/7 OK';
                ladderBadge.className = 'badge fs-2 fw-semibold ' + (hasNo ? 'bg-danger-subtle text-danger' : 'bg-success-subtle text-success');
            }

            const episCount = form.querySelectorAll('input[name="epis[]"]:checked').length;
            const mepOk =
                getRadioVal(form, 'mep[mep_known]', 'SI') === 'SI' &&
                getRadioVal(form, 'mep[tension_measures]', 'SI') === 'SI' &&
                getRadioVal(form, 'mep[ppe_adequate]', 'SI') === 'SI';
            if (episBadge) {
                episBadge.textContent = episCount + ' EPIs · ' + (mepOk ? 'MEP OK' : 'MEP revisar');
                episBadge.className = 'badge fs-2 fw-semibold ' + (mepOk ? 'bg-primary-subtle text-primary' : 'bg-warning-subtle text-warning');
            }

            if (allBadge) {
                const weatherOk = getRadioVal(form, 'pr_weather_ok', 'SI') === 'SI';
                const allOk = woodOk && !hasNo && mepOk && weatherOk;
                allBadge.textContent = allOk ? 'Checks OK · ' + episCount + ' EPIs' : 'Revisar checks';
                allBadge.className = 'badge fs-2 fw-semibold pole-summary-badge ' + (allOk ? 'bg-success-subtle text-success' : 'bg-danger-subtle text-danger');
            }
        }

        form.addEventListener('change', updateBadges);
        updateBadges();
    }

    // ---------------------------------------------------------------------
    // Recordar última empresa usada en localStorage para evitar teclearla
    // ---------------------------------------------------------------------
    function initRememberDefaults(form) {
        const companyInput = document.getElementById('pr_company');
        if (!companyInput) {
            return;
        }
        try {
            if (!companyInput.value.trim()) {
                const lastCompany = localStorage.getItem('otgest_last_pole_company');
                if (lastCompany) {
                    companyInput.value = lastCompany;
                }
            }
            form.addEventListener('submit', function () {
                const val = companyInput.value.trim();
                if (val) {
                    localStorage.setItem('otgest_last_pole_company', val);
                }
            });
        } catch (e) { }
    }

    // ---------------------------------------------------------------------
    // Recalcular tamaño de Leaflet al abrir el acordeón del mapa
    // ---------------------------------------------------------------------
    function initCollapsibleMap(mapApi) {
        const mapDetails = document.getElementById('map-details');
        if (!mapDetails || !mapApi || typeof mapApi.invalidateSize !== 'function') {
            return;
        }
        mapDetails.addEventListener('toggle', function () {
            if (mapDetails.open) {
                setTimeout(function () {
                    mapApi.invalidateSize();
                }, 120);
            }
        });
    }

    // ---------------------------------------------------------------------
    // Alertas preventivas en tiempo real
    // ---------------------------------------------------------------------
    function initSafetyAlerts(form) {
        const banner = document.getElementById('pole-safety-banner');
        const list = document.getElementById('pole-safety-alerts-list');
        if (!banner || !list) {
            return;
        }

        function evaluate() {
            const alerts = [];

            const status = getRadioVal(form, 'pr_pole_status', 'BUENO');
            if (status === 'MALO') {
                alerts.push('POSTE DEFECTUOSO: Bajo ningún concepto se subirá al poste. Señalizar con DISCO ROJO a 1,5 m y notificar a la Unidad Responsable.');
            }

            const weather = getRadioVal(form, 'pr_weather_ok', 'SI');
            if (weather === 'NO') {
                alerts.push('CLIMATOLOGÍA ADVERSA: Valorar suspensión de los trabajos en altura hasta que existan condiciones seguras.');
            }

            const poleType = getRadioVal(form, 'pr_pole_type', 'madera');
            const condChanged = getRadioVal(form, 'wood[conditions_changed]', 'NO');
            if (poleType === 'madera' && condChanged === 'SI') {
                alerts.push('CAMBIO DE CONDICIONES DEL POSTE: Se deben repetir todas las pruebas previas y rellenar un nuevo parte.');
            }

            const accessMethod = getRadioVal(form, 'pr_access_method', 'ESCALERA_PATAS');
            const usesLadder = accessMethod === 'ESCALERA_PATAS' || accessMethod === 'ESCALERA';
            const ladderKeys = ['a', 'b', 'c', 'd', 'e', 'f', 'g'];
            let hasLadderNo = false;
            ladderKeys.forEach(function (k) {
                if (getRadioVal(form, 'ladder[' + k + ']', 'SI') === 'NO') {
                    hasLadderNo = true;
                }
            });
            const ladderSafe = getRadioVal(form, 'ladder[safe]', 'SI');
            if (usesLadder && (hasLadderNo || ladderSafe === 'NO')) {
                alerts.push('PROHIBIDO EL USO DE ESCALERA: Existe al menos una comprobación negativa. Contactar con el responsable para medio alternativo (PEMP).');
            }

            list.innerHTML = '';
            if (alerts.length > 0) {
                alerts.forEach(function (msg) {
                    const li = document.createElement('li');
                    li.textContent = msg;
                    list.appendChild(li);
                });
                banner.classList.remove('d-none');
            } else {
                banner.classList.add('d-none');
            }
        }

        form.addEventListener('change', evaluate);
        evaluate();
    }

    // ---------------------------------------------------------------------
    // Chips rápidos para rellenar la justificación del apartado 6
    // ---------------------------------------------------------------------
    function initQuickJustificationChips(form) {
        const textarea = document.getElementById('pr_access_justification');
        if (!textarea) {
            return;
        }

        form.querySelectorAll('[data-justify-text]').forEach(function (chip) {
            chip.addEventListener('click', function () {
                const text = chip.getAttribute('data-justify-text') || '';
                if (!text) {
                    return;
                }
                textarea.value = textarea.value.trim() ? textarea.value.trim() + '\n' + text : text;
                textarea.focus();
            });
        });
    }

    // ---------------------------------------------------------------------
    // Gestión de Recurso Preventivo y Compañeros (sincronizado con workers[])
    // ---------------------------------------------------------------------
    function initWorkersManager(form, technicians) {
        const container = document.getElementById('workers-container');
        const addBtn = document.getElementById('btn-add-worker');
        const rpSelect = document.getElementById('rp_user_select');
        const compSelect = document.getElementById('companion_users_select');
        const signerNameInput = document.getElementById('pr_signer_name');
        const signerDniInput = document.getElementById('pr_signer_dni');

        if (!container) {
            return;
        }

        let nextIndex = container.querySelectorAll('.pole-worker-row').length;

        function findTech(id) {
            return technicians.find(function (t) {
                return Number(t.id) === Number(id);
            }) || null;
        }

        function createWorkerRow(preset, isAuto) {
            const idx = nextIndex++;
            const row = document.createElement('div');
            row.className = 'pole-worker-row mb-2';
            if (isAuto) {
                row.setAttribute('data-auto-worker', '1');
            }

            const nameVal = preset.name || '';
            const dniVal = preset.dni || '';
            const codeVal = preset.code || '';
            const catVal = preset.category || 'I+M';
            const isRp = Boolean(preset.is_rp);

            row.innerHTML =
                '<div class="d-flex justify-content-between align-items-center mb-2">' +
                '<span class="small fw-semibold text-primary">Trabajador #' + (idx + 1) + '</span>' +
                '<button type="button" class="btn btn-sm btn-outline-danger py-0 px-2 btn-remove-worker" aria-label="Quitar trabajador">' +
                '<i class="ti ti-trash"></i>' +
                '</button>' +
                '</div>' +
                '<div class="row g-2">' +
                '<div class="col-12 col-md-5">' +
                '<label class="form-label small fw-semibold mb-1" for="w_name_' + idx + '">Nombre y apellidos</label>' +
                '<input type="text" class="form-control" id="w_name_' + idx + '" name="workers[' + idx + '][name]" value="' + escapeAttr(nameVal) + '">' +
                '</div>' +
                '<div class="col-6 col-md-3">' +
                '<label class="form-label small fw-semibold mb-1" for="w_dni_' + idx + '">DNI / NIF</label>' +
                '<input type="text" class="form-control text-uppercase" id="w_dni_' + idx + '" name="workers[' + idx + '][dni]" value="' + escapeAttr(dniVal) + '" autocapitalize="characters" spellcheck="false">' +
                '</div>' +
                '<div class="col-6 col-md-2">' +
                '<label class="form-label small fw-semibold mb-1" for="w_code_' + idx + '">Código</label>' +
                '<input type="text" class="form-control" id="w_code_' + idx + '" name="workers[' + idx + '][code]" value="' + escapeAttr(codeVal) + '">' +
                '</div>' +
                '<div class="col-12 col-md-2">' +
                '<label class="form-label small fw-semibold mb-1" for="w_cat_' + idx + '">Categoría</label>' +
                '<input type="text" class="form-control" id="w_cat_' + idx + '" name="workers[' + idx + '][category]" value="' + escapeAttr(catVal) + '">' +
                '</div>' +
                '</div>' +
                '<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 pt-2 mt-2 border-top">' +
                '<div class="d-flex align-items-center gap-2">' +
                '<span class="small text-muted">Formación</span>' +
                '<div class="pole-segmented">' +
                '<label><input class="d-none" type="radio" name="workers[' + idx + '][adequate_training]" value="SI" checked>SÍ</label>' +
                '<label class="seg-no"><input class="d-none" type="radio" name="workers[' + idx + '][adequate_training]" value="NO">NO</label>' +
                '</div>' +
                '</div>' +
                '<div class="d-flex align-items-center gap-2">' +
                '<span class="small text-muted">Riesgos</span>' +
                '<div class="pole-segmented">' +
                '<label><input class="d-none" type="radio" name="workers[' + idx + '][knows_risks]" value="SI" checked>SÍ</label>' +
                '<label class="seg-no"><input class="d-none" type="radio" name="workers[' + idx + '][knows_risks]" value="NO">NO</label>' +
                '</div>' +
                '</div>' +
                '<div class="form-check form-switch mb-0">' +
                '<input class="form-check-input" type="checkbox" role="switch" id="w_rp_' + idx + '" name="workers[' + idx + '][is_rp]" value="1"' + (isRp ? ' checked' : '') + '>' +
                '<label class="form-check-label small fw-semibold" for="w_rp_' + idx + '">Es RP</label>' +
                '</div>' +
                '</div>';

            container.appendChild(row);
        }

        function syncFromSelects() {
            const rpId = rpSelect ? parseInt(rpSelect.value, 10) : 0;
            const compId = compSelect ? parseInt(compSelect.value, 10) : 0;

            container.querySelectorAll('.pole-worker-row[data-auto-worker="1"]').forEach(function (el) {
                el.remove();
            });

            if (rpId > 0) {
                const rpTech = findTech(rpId);
                if (rpTech) {
                    createWorkerRow({
                        name: rpTech.name || rpTech.username,
                        dni: rpTech.dni || '',
                        category: 'RP',
                        is_rp: true,
                    }, true);

                    if (signerNameInput) {
                        signerNameInput.value = rpTech.name || rpTech.username;
                    }
                    if (signerDniInput) {
                        signerDniInput.value = rpTech.dni || '';
                    }
                }
            }

            if (compId > 0 && compId !== rpId) {
                const tech = findTech(compId);
                if (tech) {
                    createWorkerRow({
                        name: tech.name || tech.username,
                        dni: tech.dni || '',
                        category: 'I+M',
                        is_rp: false,
                    }, true);
                }
            }
        }

        if (rpSelect) {
            rpSelect.addEventListener('change', syncFromSelects);
        }
        if (compSelect) {
            compSelect.addEventListener('change', syncFromSelects);
        }

        container.addEventListener('click', function (e) {
            const removeBtn = e.target.closest('.btn-remove-worker');
            if (removeBtn) {
                const row = removeBtn.closest('.pole-worker-row');
                if (row) {
                    row.remove();
                }
            }
        });

        if (addBtn) {
            addBtn.addEventListener('click', function () {
                createWorkerRow({ category: 'I+M', is_rp: false }, false);
            });
        }
    }

    global.PoleReportFormControls = {
        escapeAttr: escapeAttr,
        escapeHtml: escapeHtml,
        initPoleTypeAndAccess: initPoleTypeAndAccess,
        initLiveChecklistBadges: initLiveChecklistBadges,
        initRememberDefaults: initRememberDefaults,
        initCollapsibleMap: initCollapsibleMap,
        initSafetyAlerts: initSafetyAlerts,
        initQuickJustificationChips: initQuickJustificationChips,
        initWorkersManager: initWorkersManager,
    };
})(window);
