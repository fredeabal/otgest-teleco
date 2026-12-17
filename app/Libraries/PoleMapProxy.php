<?php

namespace App\Libraries;

class PoleMapProxy
{
    // ---------------------------------------------------------------------
    // Descargar un tile de mapa (OSM / ESRI / IGN) con validación de coordenadas
    // ---------------------------------------------------------------------
    public function fetchTile(string $layer, int $z, int $x, int $y): array
    {
        if ($z < 0 || $z > 20 || $x < 0 || $y < 0) {
            return ['status' => 400, 'content_type' => null, 'body' => ''];
        }

        $maxCoord = (1 << $z) - 1;
        if ($x > $maxCoord || $y > $maxCoord) {
            return ['status' => 400, 'content_type' => null, 'body' => ''];
        }

        $url = match ($layer) {
            'osm'   => "https://tile.openstreetmap.org/{$z}/{$x}/{$y}.png",
            'esri'  => "https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{$z}/{$y}/{$x}",
            'ign'   => "https://www.ign.es/wmts/pnoa-ma?SERVICE=WMTS&REQUEST=GetTile&VERSION=1.0.0&LAYER=OI.OrthoimageCoverage&STYLE=default&TILEMATRIXSET=GoogleMapsCompatible&TILEMATRIX={$z}&TILEROW={$y}&TILECOL={$x}&FORMAT=image/jpeg",
            default => null,
        };

        if ($url === null) {
            return ['status' => 404, 'content_type' => null, 'body' => ''];
        }

        $defaultMime = $layer === 'osm' ? 'image/png' : 'image/jpeg';

        try {
            $client   = \Config\Services::curlrequest(['timeout' => 8, 'http_errors' => false]);
            $upstream = $client->get($url, [
                'headers' => [
                    'User-Agent' => 'OtGest/2.0 (PoleReportMapProxy)',
                    'Accept'     => 'image/png,image/jpeg,image/*;q=0.8',
                ],
            ]);

            $status = $upstream->getStatusCode();
            if ($status !== 200) {
                return ['status' => $status, 'content_type' => null, 'body' => ''];
            }

            return [
                'status'       => 200,
                'content_type' => $upstream->getHeaderLine('Content-Type') ?: $defaultMime,
                'body'         => (string) $upstream->getBody(),
            ];
        } catch (\Throwable $e) {
            log_message('warning', 'PoleMapProxy::fetchTile error: ' . $e->getMessage());
            return ['status' => 502, 'content_type' => null, 'body' => ''];
        }
    }

    // ---------------------------------------------------------------------
    // Geocodificar una dirección en España usando Nominatim OSM
    // ---------------------------------------------------------------------
    public function geocode(string $rawQuery): array
    {
        $q = trim($rawQuery);
        if ($q === '' || mb_strlen($q) < 3) {
            return [
                'status'  => 400,
                'payload' => ['ok' => false, 'message' => 'Introduce una dirección más específica.'],
            ];
        }

        try {
            $client   = \Config\Services::curlrequest(['timeout' => 8, 'http_errors' => false]);
            $upstream = $client->get('https://nominatim.openstreetmap.org/search', [
                'query' => [
                    'q'              => $q,
                    'format'         => 'json',
                    'limit'          => 1,
                    'countrycodes'   => 'es',
                    'addressdetails' => 1,
                ],
                'headers' => [
                    'User-Agent'      => 'OtGest/2.0 (PoleReportGeocoder)',
                    'Accept-Language' => 'es',
                ],
            ]);

            if ($upstream->getStatusCode() !== 200) {
                return [
                    'status'  => 200,
                    'payload' => ['ok' => false, 'message' => 'No se pudo consultar el servicio de direcciones.'],
                ];
            }

            $results = json_decode((string) $upstream->getBody(), true);
            if (! is_array($results) || empty($results[0]['lat']) || empty($results[0]['lon'])) {
                return [
                    'status'  => 200,
                    'payload' => ['ok' => false, 'message' => 'No se encontró esa dirección en el mapa.'],
                ];
            }

            $first = $results[0];
            $addr  = is_array($first['address'] ?? null) ? $first['address'] : [];

            return [
                'status'  => 200,
                'payload' => [
                    'ok'           => true,
                    'lat'          => (float) $first['lat'],
                    'lng'          => (float) $first['lon'],
                    'display_name' => (string) ($first['display_name'] ?? $q),
                    'town'         => (string) ($addr['town'] ?? $addr['village'] ?? $addr['city'] ?? $addr['municipality'] ?? ''),
                    'province'     => (string) ($addr['province'] ?? $addr['county'] ?? $addr['state'] ?? ''),
                ],
            ];
        } catch (\Throwable $e) {
            log_message('warning', 'PoleMapProxy::geocode error: ' . $e->getMessage());
            return [
                'status'  => 200,
                'payload' => ['ok' => false, 'message' => 'Error de conexión al geocodificar la dirección.'],
            ];
        }
    }
}
