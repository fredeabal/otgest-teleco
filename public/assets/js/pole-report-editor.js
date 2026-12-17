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
        const controls = window.PoleReportFormControls;

        if (controls) {
            controls.initPoleTypeAndAccess(form);
            controls.initSafetyAlerts(form);
            controls.initLiveChecklistBadges(form);
            controls.initQuickJustificationChips(form);
            controls.initRememberDefaults(form);
            controls.initWorkersManager(form, config.technicians || []);
        }
        const mapApi = initMapEditor(form, config);
        if (controls) {
            controls.initCollapsibleMap(mapApi);
        }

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
                if (mapApi.hasMapContent()) {
                    e.preventDefault();
                    submitting = true;
                    mapApi.captureSnapshot().finally(function () {
                        form.submit();
                    });
                }
            }
        });
    });

    // ---------------------------------------------------------------------
    // Editor de mapa interactivo Leaflet + trazado acometida + exportación PNG
    // ---------------------------------------------------------------------
    function initMapEditor(form, config) {
        const mapEl = document.getElementById('pole-map-canvas');
        if (!mapEl || typeof window.L === 'undefined') {
            return null;
        }

        const snapshotApi = window.PoleReportMapSnapshot;
        const escapeHtml = window.PoleReportFormControls
            ? window.PoleReportFormControls.escapeHtml
            : function (s) { return String(s); };

        const tileBaseUrl = config.tileBaseUrl || '/pole-reports/map-tile';
        const geocodeUrl = config.geocodeUrl || '/pole-reports/geocode';

        const mapDataInput = document.getElementById('map_data_json');
        const mapImageInput = document.getElementById('map_image_data');
        const clearMapInput = document.getElementById('clear_map_image');
        const distanceWrap = document.getElementById('map-distance-wrap');
        const distanceLabel = document.getElementById('map-distance-label');
        const pointsLabel = document.getElementById('map-points-label');
        const statusLabel = document.getElementById('map-status-label');
        const layerSelect = document.getElementById('map-layer-select');

        const initialData = snapshotApi.parseInitialMapData(mapDataInput ? mapDataInput.value : '');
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

        function calcDistanceMeters() {
            return snapshotApi.calcRouteDistanceMeters(routeCoords);
        }

        function updateStats() {
            const dist = calcDistanceMeters();
            if (distanceWrap) {
                distanceWrap.classList.toggle('d-none', dist <= 0);
            }
            if (distanceLabel) {
                distanceLabel.textContent = dist > 0 ? dist.toFixed(1).replace('.', ',') + ' m' : '0 m';
            }
            if (pointsLabel) {
                pointsLabel.textContent = String(points.length);
            }
        }

        function setStatus(msg) {
            if (statusLabel) {
                statusLabel.textContent = msg || '';
                statusLabel.classList.toggle('d-none', !msg);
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

        function captureSnapshot() {
            return snapshotApi.capture({
                mapEl: mapEl,
                map: map,
                points: points,
                routeCoords: routeCoords,
                pointMeta: pointMeta,
                mapImageInput: mapImageInput,
                clearMapInput: clearMapInput,
                onError: setStatus,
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
        };
    }
})();
