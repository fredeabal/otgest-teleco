/**
 * Utilidades geográficas y renderizado de captura PNG (Canvas 2D)
 * del mapa de acometida para los Partes de Seguridad en Postes.
 */
(function (global) {
    'use strict';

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

    function calcRouteDistanceMeters(routeCoords) {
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

    // Renderizado compuesto Canvas 2D: tiles cargados + polilínea + pines numerados + HUD
    function capture(options) {
        return new Promise(function (resolve) {
            try {
                const mapEl = options.mapEl;
                const map = options.map;
                const points = options.points || [];
                const routeCoords = options.routeCoords || [];
                const pointMeta = options.pointMeta || {};

                const rect = mapEl.getBoundingClientRect();
                const w = Math.max(Math.round(rect.width), 640);
                const h = Math.max(Math.round(rect.height), 360);

                const outCanvas = document.createElement('canvas');
                outCanvas.width = w;
                outCanvas.height = h;
                const ctx = outCanvas.getContext('2d');

                ctx.fillStyle = '#e2e8f0';
                ctx.fillRect(0, 0, w, h);

                // 1. Tiles visibles del mapa (same-origin vía proxy)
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

                // 2. Recorrido de la acometida (halo blanco + línea naranja + metros por vano)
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

                // 3. Marcadores (CTO, Postes, Defectuosos, Cliente)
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
                const totalM = calcRouteDistanceMeters(routeCoords);
                const hudParts = [];
                if (totalM > 0) {
                    hudParts.push('Acometida: ' + totalM.toFixed(1) + ' m');
                }
                hudParts.push('Postes: ' + points.length);
                const hudText = hudParts.join(' | ');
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
                if (options.mapImageInput) {
                    options.mapImageInput.value = dataUrl;
                }
                if (options.clearMapInput) {
                    options.clearMapInput.value = '0';
                }
            } catch (err) {
                if (typeof options.onError === 'function') {
                    options.onError('No se pudo generar la captura automática del mapa.');
                }
            }
            resolve();
        });
    }

    global.PoleReportMapSnapshot = {
        parseInitialMapData: parseInitialMapData,
        haversineMeters: haversineMeters,
        calcRouteDistanceMeters: calcRouteDistanceMeters,
        capture: capture,
    };
})(window);
