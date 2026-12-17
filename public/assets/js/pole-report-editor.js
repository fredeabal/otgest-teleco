/**
 * Editor interactivo del Parte de Seguridad en Postes:
 * - Visibilidad dinámica según tipo de poste (madera / hormigón / fibra PRFV)
 * - Evaluación en vivo de alertas preventivas (NO SUBIR / Prohibido escalera)
 * - Gestión dinámica de trabajadores y carga rápida desde usuarios de OtGest (con DNI)
 * - Mapa interactivo Leaflet con proxy same-origin, trazado de acometida, cálculo de metros y exportación PNG
 */
(function () {
    'use strict';

    document.addEventListener('DOMContentLoaded', function () {
        const form = document.getElementById('pole-report-form');
        if (!form) {
            return;
        }

        const config = window.POLE_REPORT_CONFIG || {};

        initPoleTypeAndAccess(form);
        initSafetyAlerts(form);
        initLiveChecklistBadges(form);
        initQuickJustificationChips(form);
        initRememberDefaults(form);
        initWorkersManager(form, config.technicians || []);
        const mapApi = initMapEditor(form, config);
        initCollapsibleMap(mapApi);

        // Datepicker consistente con el resto de OtGest
        if (window.jQuery && typeof window.jQuery.fn.datepicker === 'function') {
            window.jQuery('.pole-datepicker').datepicker({
                format: 'dd/mm/yyyy',
                language: 'es',
                autoclose: true,
                todayHighlight: true,
            });
        }

        // Botones de guardar ("Guardar" vs "Guardar y añadir siguiente poste")
        const saveActionInput = document.getElementById('save_action');
        form.querySelectorAll('[data-save-action]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                if (saveActionInput) {
                    saveActionInput.value = btn.getAttribute('data-save-action') || 'save';
                }
            });
        });

        // Captura automática de mapa justo antes de enviar
        let submitting = false;
        form.addEventListener('submit', function (e) {
            if (submitting) {
                return;
            }

            if (mapApi) {
                mapApi.syncJson();
                if (mapApi.hasMapContent() && !mapApi.hasManualFileSelected()) {
                    e.preventDefault();
                    submitting = true;
                    mapApi.captureSnapshot(false).finally(function () {
                        form.submit();
                    });
                }
            }
        });
    });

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

        // Re-evaluar visibilidad de escalera cuando cambia medio de acceso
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

    function getRadioVal(form, name, fallback) {
        const el = form.querySelector('input[name="' + name.replace(/"/g, '\\"') + '"]:checked');
        return el ? el.value : fallback;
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

            // Eliminar filas auto-gestionadas previas (se conservan las manuales)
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

    // ---------------------------------------------------------------------
    // Editor de mapa interactivo Leaflet + trazado acometida + exportación PNG
    // ---------------------------------------------------------------------
    function initMapEditor(form, config) {
        const mapEl = document.getElementById('pole-map-canvas');
        if (!mapEl || typeof window.L === 'undefined') {
            return null;
        }

        const tileBaseUrl = config.tileBaseUrl || '/pole-reports/map-tile';
        const geocodeUrl = config.geocodeUrl || '/pole-reports/geocode';

        const mapDataInput = document.getElementById('map_data_json');
        const mapImageInput = document.getElementById('map_image_data');
        const clearMapInput = document.getElementById('clear_map_image');
        const manualUploadInput = document.getElementById('map_image_upload');
        const previewWrapper = document.getElementById('map-snapshot-preview-wrapper');
        const previewImg = document.getElementById('map-snapshot-preview');
        const distanceLabel = document.getElementById('map-distance-label');
        const pointsLabel = document.getElementById('map-points-label');
        const statusLabel = document.getElementById('map-status-label');
        const layerSelect = document.getElementById('map-layer-select');

        const initialData = parseInitialMapData(mapDataInput ? mapDataInput.value : '');
        const defaultCenter = initialData.center || [42.3400, -7.8640]; // Galicia / España por defecto
        const defaultZoom = initialData.zoom || 15;

        const map = window.L.map(mapEl, {
            zoomControl: true,
            attributionControl: false,
            preferCanvas: true,
        }).setView(defaultCenter, defaultZoom);

        const layers = {
            ign: window.L.tileLayer(tileBaseUrl + '/ign/{z}/{x}/{y}', {
                maxZoom: 19,
                crossOrigin: 'anonymous',
            }),
            esri: window.L.tileLayer(tileBaseUrl + '/esri/{z}/{x}/{y}', {
                maxZoom: 19,
                crossOrigin: 'anonymous',
            }),
            osm: window.L.tileLayer(tileBaseUrl + '/osm/{z}/{x}/{y}', {
                maxZoom: 19,
                crossOrigin: 'anonymous',
            }),
        };

        let activeLayerKey = layers[initialData.layer] ? initialData.layer : 'ign';
        layers[activeLayerKey].addTo(map);
        if (layerSelect) {
            layerSelect.value = activeLayerKey;
            layerSelect.addEventListener('change', function () {
                const next = layerSelect.value;
                if (!layers[next]) {
                    return;
                }
                map.removeLayer(layers[activeLayerKey]);
                activeLayerKey = next;
                layers[activeLayerKey].addTo(map);
                syncJson();
            });
        }

        const pointMeta = {
            cto: { short: 'CTO', label: 'CTO / Caja', color: '#5d87ff', textColor: '#ffffff', cls: 'pole-marker-cto' },
            pole: { short: 'P', label: 'Poste', color: '#13deb9', textColor: '#0f172a', cls: 'pole-marker-pole' },
            defect: { short: '!', label: 'Poste defectuoso', color: '#fa896b', textColor: '#ffffff', cls: 'pole-marker-defect' },
            client: { short: 'CLI', label: 'Cliente / Fachada', color: '#ffae1f', textColor: '#0f172a', cls: 'pole-marker-client' },
        };

        let currentTool = 'pan';
        const points = [];
        const markers = [];
        const routeCoords = [];
        const historyStack = [];

        const routePolyline = window.L.polyline([], {
            color: '#ff6b00',
            weight: 4,
            opacity: 0.95,
            dashArray: '8, 5',
        }).addTo(map);

        const routeVertexLayer = window.L.layerGroup().addTo(map);

        function countType(type) {
            return points.filter(function (p) {
                return p.type === type;
            }).length;
        }

        function addPoint(type, lat, lng, customLabel, recordHistory) {
            const meta = pointMeta[type] || pointMeta.pole;
            let label = customLabel;
            let badgeText = meta.short;

            if (type === 'pole') {
                const num = countType('pole') + 1;
                badgeText = 'P' + num;
                if (!label) {
                    label = 'Poste ' + num;
                }
            } else if (!label) {
                label = meta.label;
            }

            const pt = { type: type, label: label, badge: badgeText, lat: Number(lat), lng: Number(lng) };
            points.push(pt);

            const icon = window.L.divIcon({
                className: 'pole-leaflet-div-icon',
                html: '<div class="pole-marker-pin ' + meta.cls + '">' + escapeHtml(badgeText) + '</div>',
                iconSize: [30, 30],
                iconAnchor: [15, 15],
            });

            const marker = window.L.marker([pt.lat, pt.lng], { icon: icon, draggable: true }).addTo(map);
            marker.bindTooltip(pt.label, { direction: 'top', offset: [0, -14] });
            marker.on('dragend', function () {
                const ll = marker.getLatLng();
                pt.lat = Number(ll.lat.toFixed(6));
                pt.lng = Number(ll.lng.toFixed(6));
                syncJson();
            });
            markers.push(marker);

            if (recordHistory) {
                historyStack.push({ kind: 'point' });
            }

            updateStats();
            syncJson();
        }

        function addRouteVertex(lat, lng, recordHistory) {
            const coord = [Number(lat), Number(lng)];
            routeCoords.push(coord);
            routePolyline.setLatLngs(routeCoords);

            window.L.circleMarker(coord, {
                radius: 4.5,
                color: '#ffffff',
                weight: 2,
                fillColor: '#ff6b00',
                fillOpacity: 1,
            }).addTo(routeVertexLayer);

            if (recordHistory) {
                historyStack.push({ kind: 'route' });
            }

            updateStats();
            syncJson();
        }

        function rebuildRouteVertices() {
            routeVertexLayer.clearLayers();
            routePolyline.setLatLngs(routeCoords);
            routeCoords.forEach(function (coord) {
                window.L.circleMarker(coord, {
                    radius: 4.5,
                    color: '#ffffff',
                    weight: 2,
                    fillColor: '#ff6b00',
                    fillOpacity: 1,
                }).addTo(routeVertexLayer);
            });
        }

        // Restaurar puntos y ruta guardados previamente
        if (Array.isArray(initialData.points)) {
            initialData.points.forEach(function (pt) {
                addPoint(pt.type || 'pole', pt.lat, pt.lng, pt.label || '', false);
            });
        }
        if (Array.isArray(initialData.route)) {
            initialData.route.forEach(function (coord) {
                if (Array.isArray(coord) && coord.length >= 2) {
                    addRouteVertex(coord[0], coord[1], false);
                }
            });
        }

        // Si había puntos guardados, encuadrar automáticamente
        if (points.length > 0 || routeCoords.length > 0) {
            const allCoords = points.map(function (p) { return [p.lat, p.lng]; }).concat(routeCoords);
            if (allCoords.length > 1) {
                map.fitBounds(allCoords, { padding: [40, 40], maxZoom: 18 });
            } else if (allCoords.length === 1) {
                map.setView(allCoords[0], 18);
            }
        }

        // Selección de herramienta del mapa
        const toolButtons = form.querySelectorAll('[data-map-tool]');
        toolButtons.forEach(function (btn) {
            btn.addEventListener('click', function () {
                currentTool = btn.getAttribute('data-map-tool') || 'pan';
                toolButtons.forEach(function (b) {
                    b.classList.toggle('active', b === btn);
                });
                setStatus(
                    currentTool === 'pan'
                        ? 'Modo mover mapa'
                        : currentTool === 'route'
                            ? 'Toca puntos consecutivos en el mapa para trazar la acometida'
                            : 'Toca en el mapa para marcar un poste'
                );
            });
        });

        map.on('click', function (e) {
            const lat = Number(e.latlng.lat.toFixed(6));
            const lng = Number(e.latlng.lng.toFixed(6));

            if (currentTool === 'route') {
                addRouteVertex(lat, lng, true);
            } else if (pointMeta[currentTool]) {
                addPoint(currentTool, lat, lng, '', true);
            }
        });

        map.on('moveend zoomend', syncJson);

        // Deshacer última acción
        const undoBtn = document.getElementById('btn-map-undo');
        if (undoBtn) {
            undoBtn.addEventListener('click', function () {
                const last = historyStack.pop();
                if (!last) {
                    return;
                }
                if (last.kind === 'point' && points.length > 0) {
                    points.pop();
                    const mk = markers.pop();
                    if (mk) {
                        map.removeLayer(mk);
                    }
                } else if (last.kind === 'route' && routeCoords.length > 0) {
                    routeCoords.pop();
                    rebuildRouteVertices();
                }
                updateStats();
                syncJson();
            });
        }

        // Limpiar todo el mapa
        const clearMapBtn = document.getElementById('btn-map-clear');
        if (clearMapBtn) {
            clearMapBtn.addEventListener('click', function () {
                points.length = 0;
                routeCoords.length = 0;
                historyStack.length = 0;
                while (markers.length > 0) {
                    const mk = markers.pop();
                    map.removeLayer(mk);
                }
                rebuildRouteVertices();
                if (mapImageInput) {
                    mapImageInput.value = '';
                }
                if (clearMapInput) {
                    clearMapInput.value = '1';
                }
                if (previewWrapper) {
                    previewWrapper.classList.add('d-none');
                }
                updateStats();
                syncJson();
                setStatus('Croquis limpiado');
            });
        }

        // Buscar dirección desde los campos del formulario
        const geocodeBtn = document.getElementById('btn-map-geocode');
        if (geocodeBtn) {
            geocodeBtn.addEventListener('click', function () {
                const addrEl = document.getElementById('pr_address');
                const townEl = document.getElementById('pr_town');
                const provEl = document.getElementById('pr_province');

                const parts = [
                    addrEl ? addrEl.value.trim() : '',
                    townEl ? townEl.value.trim() : '',
                    provEl ? provEl.value.trim() : '',
                ].filter(Boolean);

                if (parts.length === 0) {
                    setStatus('Introduce primero una dirección o población en el apartado 1.');
                    return;
                }

                setStatus('Buscando dirección en el mapa...');
                fetch(geocodeUrl + '?q=' + encodeURIComponent(parts.join(', ')))
                    .then(function (r) { return r.json(); })
                    .then(function (res) {
                        if (!res || !res.ok) {
                            setStatus((res && res.message) || 'Dirección no encontrada.');
                            return;
                        }
                        map.setView([res.lat, res.lng], 18);
                        if (townEl && !townEl.value.trim() && res.town) {
                            townEl.value = res.town;
                        }
                        if (provEl && !provEl.value.trim() && res.province) {
                            provEl.value = res.province;
                        }
                        setStatus('Mapa centrado en: ' + res.display_name);
                        syncJson();
                    })
                    .catch(function () {
                        setStatus('No se pudo conectar para buscar la dirección.');
                    });
            });
        }

        // Geolocalización GPS del dispositivo
        const gpsBtn = document.getElementById('btn-map-gps');
        if (gpsBtn) {
            gpsBtn.addEventListener('click', function () {
                if (!navigator.geolocation) {
                    setStatus('Tu navegador no soporta geolocalización GPS.');
                    return;
                }
                setStatus('Obteniendo ubicación GPS...');
                navigator.geolocation.getCurrentPosition(
                    function (pos) {
                        map.setView([pos.coords.latitude, pos.coords.longitude], 18);
                        setStatus('Centrado en tu ubicación actual (precisión ±' + Math.round(pos.coords.accuracy) + ' m).');
                        syncJson();
                    },
                    function () {
                        setStatus('No se pudo obtener la ubicación GPS (revisa permisos).');
                    },
                    { enableHighAccuracy: true, timeout: 10000 }
                );
            });
        }

        // Botón de vista previa / captura manual del croquis PNG
        const captureBtn = document.getElementById('btn-map-capture');
        if (captureBtn) {
            captureBtn.addEventListener('click', function () {
                captureSnapshot(true);
            });
        }

        // Subida manual alternativa de imagen de croquis (FileReader preview)
        if (manualUploadInput) {
            manualUploadInput.addEventListener('change', function (e) {
                const file = e.target.files && e.target.files[0];
                if (!file) {
                    return;
                }
                const reader = new FileReader();
                reader.onload = function () {
                    if (previewImg && previewWrapper) {
                        previewImg.src = reader.result;
                        previewWrapper.classList.remove('d-none');
                    }
                    if (clearMapInput) {
                        clearMapInput.value = '0';
                    }
                    setStatus('Imagen manual cargada para adjuntar al PDF.');
                };
                reader.readAsDataURL(file);
            });
        }

        function calcDistanceMeters() {
            let total = 0;
            for (let i = 1; i < routeCoords.length; i++) {
                total += haversineMeters(
                    routeCoords[i - 1][0],
                    routeCoords[i - 1][1],
                    routeCoords[i][0],
                    routeCoords[i][1]
                );
            }
            return total;
        }

        function updateStats() {
            const dist = calcDistanceMeters();
            if (distanceLabel) {
                distanceLabel.textContent = dist > 0 ? dist.toFixed(1).replace('.', ',') + ' m' : '0 m';
            }
            if (pointsLabel) {
                pointsLabel.textContent = String(points.length);
            }
        }

        function setStatus(msg) {
            if (statusLabel) {
                statusLabel.textContent = msg;
            }
        }

        function syncJson() {
            if (!mapDataInput) {
                return;
            }
            if (points.length === 0 && routeCoords.length === 0) {
                mapDataInput.value = '';
                return;
            }
            const c = map.getCenter();
            mapDataInput.value = JSON.stringify({
                layer: activeLayerKey,
                zoom: map.getZoom(),
                center: [Number(c.lat.toFixed(6)), Number(c.lng.toFixed(6))],
                points: points.map(function (p) {
                    return { type: p.type, label: p.label, lat: p.lat, lng: p.lng };
                }),
                route: routeCoords,
                distance_meters: Number(calcDistanceMeters().toFixed(1)),
            });
        }

        // Renderizado compuesto Canvas 2D: tiles loaded + polilínea acometida + pines numerados + HUD
        function captureSnapshot(showFeedback) {
            return new Promise(function (resolve) {
                try {
                    const rect = mapEl.getBoundingClientRect();
                    const w = Math.max(Math.round(rect.width), 640);
                    const h = Math.max(Math.round(rect.height), 360);

                    const outCanvas = document.createElement('canvas');
                    outCanvas.width = w;
                    outCanvas.height = h;
                    const ctx = outCanvas.getContext('2d');

                    // Fondo base por si falta algún tile
                    ctx.fillStyle = '#e2e8f0';
                    ctx.fillRect(0, 0, w, h);

                    // 1. Pintar tiles visibles del mapa (same-origin vía proxy)
                    const tiles = mapEl.querySelectorAll('.leaflet-tile-pane img.leaflet-tile-loaded');
                    tiles.forEach(function (img) {
                        if (!img.complete || img.naturalWidth === 0) {
                            return;
                        }
                        const tRect = img.getBoundingClientRect();
                        const dx = tRect.left - rect.left;
                        const dy = tRect.top - rect.top;
                        try {
                            ctx.drawImage(img, dx, dy, tRect.width, tRect.height);
                        } catch (tileErr) { }
                    });

                    // 2. Pintar recorrido de la acometida (halo blanco + línea naranja + metros por vano)
                    if (routeCoords.length >= 2) {
                        const projected = routeCoords.map(function (c) {
                            return map.latLngToContainerPoint(c);
                        });

                        ctx.save();
                        ctx.lineCap = 'round';
                        ctx.lineJoin = 'round';
                        ctx.beginPath();
                        ctx.moveTo(projected[0].x, projected[0].y);
                        for (let i = 1; i < projected.length; i++) {
                            ctx.lineTo(projected[i].x, projected[i].y);
                        }
                        ctx.strokeStyle = 'rgba(255, 255, 255, 0.9)';
                        ctx.lineWidth = 7;
                        ctx.stroke();

                        ctx.strokeStyle = '#ff6b00';
                        ctx.lineWidth = 4;
                        ctx.stroke();

                        // Etiquetas de distancia en cada vano
                        ctx.font = 'bold 11px sans-serif';
                        ctx.textAlign = 'center';
                        ctx.textBaseline = 'middle';
                        for (let i = 1; i < projected.length; i++) {
                            const segM = haversineMeters(
                                routeCoords[i - 1][0],
                                routeCoords[i - 1][1],
                                routeCoords[i][0],
                                routeCoords[i][1]
                            );
                            if (segM < 1) {
                                continue;
                            }
                            const mx = (projected[i - 1].x + projected[i].x) / 2;
                            const my = (projected[i - 1].y + projected[i].y) / 2;
                            const txt = Math.round(segM) + ' m';
                            const tw = ctx.measureText(txt).width + 10;
                            ctx.fillStyle = 'rgba(15, 23, 42, 0.85)';
                            ctx.fillRect(mx - tw / 2, my - 9, tw, 18);
                            ctx.fillStyle = '#ffffff';
                            ctx.fillText(txt, mx, my);
                        }
                        ctx.restore();
                    }

                    // 3. Pintar marcadores (CTO, Postes, Defectuosos, Cliente)
                    points.forEach(function (pt) {
                        const meta = pointMeta[pt.type] || pointMeta.pole;
                        const px = map.latLngToContainerPoint([pt.lat, pt.lng]);

                        ctx.save();
                        ctx.beginPath();
                        ctx.arc(px.x, px.y, 14, 0, Math.PI * 2);
                        ctx.fillStyle = meta.color;
                        ctx.fill();
                        ctx.lineWidth = 2.5;
                        ctx.strokeStyle = '#ffffff';
                        ctx.stroke();

                        ctx.font = 'bold 10px sans-serif';
                        ctx.fillStyle = meta.textColor;
                        ctx.textAlign = 'center';
                        ctx.textBaseline = 'middle';
                        ctx.fillText(pt.badge || meta.short, px.x, px.y);

                        // Etiqueta debajo del pin
                        const lbl = pt.label || meta.label;
                        ctx.font = 'bold 10px sans-serif';
                        const lw = ctx.measureText(lbl).width + 10;
                        ctx.fillStyle = 'rgba(15, 23, 42, 0.82)';
                        ctx.fillRect(px.x - lw / 2, px.y + 17, lw, 16);
                        ctx.fillStyle = '#ffffff';
                        ctx.fillText(lbl, px.x, px.y + 25);
                        ctx.restore();
                    });

                    // 4. Barra inferior de resumen
                    const totalM = calcDistanceMeters();
                    const hudText = 'Acometida: ' + (totalM > 0 ? totalM.toFixed(1) + ' m' : 'sin trazar') + ' | Puntos: ' + points.length;
                    ctx.save();
                    ctx.font = 'bold 11px sans-serif';
                    const hudW = ctx.measureText(hudText).width + 18;
                    ctx.fillStyle = 'rgba(15, 23, 42, 0.85)';
                    ctx.fillRect(10, h - 30, hudW, 22);
                    ctx.fillStyle = '#ffffff';
                    ctx.textBaseline = 'middle';
                    ctx.fillText(hudText, 19, h - 19);
                    ctx.restore();

                    const dataUrl = outCanvas.toDataURL('image/png');
                    if (mapImageInput) {
                        mapImageInput.value = dataUrl;
                    }
                    if (clearMapInput) {
                        clearMapInput.value = '0';
                    }
                    if (previewImg && previewWrapper) {
                        previewImg.src = dataUrl;
                        previewWrapper.classList.remove('d-none');
                    }
                    if (showFeedback) {
                        setStatus('Vista previa del croquis generada lista para el PDF.');
                    }
                } catch (err) {
                    if (showFeedback) {
                        setStatus('No se pudo generar la captura automática; puedes adjuntar una captura manual abajo.');
                    }
                }
                resolve();
            });
        }

        // Asegurar renderizado correcto tras animaciones/tabs
        setTimeout(function () {
            map.invalidateSize();
        }, 300);

        updateStats();

        return {
            syncJson: syncJson,
            captureSnapshot: captureSnapshot,
            invalidateSize: function () {
                map.invalidateSize();
            },
            hasMapContent: function () {
                return points.length > 0 || routeCoords.length > 0;
            },
            hasManualFileSelected: function () {
                return Boolean(manualUploadInput && manualUploadInput.files && manualUploadInput.files.length > 0);
            },
        };
    }

    function parseInitialMapData(raw) {
        if (!raw) {
            return {};
        }
        try {
            const parsed = JSON.parse(raw);
            return parsed && typeof parsed === 'object' ? parsed : {};
        } catch (e) {
            return {};
        }
    }

    function haversineMeters(lat1, lon1, lat2, lon2) {
        const R = 6371000;
        const toRad = function (deg) { return (deg * Math.PI) / 180; };
        const dLat = toRad(lat2 - lat1);
        const dLon = toRad(lon2 - lon1);
        const a =
            Math.sin(dLat / 2) * Math.sin(dLat / 2) +
            Math.cos(toRad(lat1)) * Math.cos(toRad(lat2)) * Math.sin(dLon / 2) * Math.sin(dLon / 2);
        return R * (2 * Math.atan2(Math.sqrt(a), Math.sqrt(Math.max(0, 1 - a))));
    }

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
})();
