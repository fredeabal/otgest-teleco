<?php

namespace App\Libraries;

/**
 * Catálogo y normalización pura del dominio de Partes de Seguridad para Trabajos en Postes.
 *
 * Fuente única de verdad para:
 * - Tipos de poste (madera, hormigón, fibra PRFV) y estados (bueno/malo).
 * - Medios de acceso jerárquicos según tipo de poste.
 * - Checklist de comprobación previa de poste de madera, escalera (a–g), EPIs y MEP.
 * - Capas de mapa y tipos de punto del croquis de acometida.
 * - Normalización de payload de formulario y cálculo de alertas preventivas.
 */
final class PoleReportCatalog
{
    public const POLE_TYPES = [
        'madera'   => 'Poste de Madera',
        'hormigon' => 'Poste de Hormigón',
        'fibra'    => 'Poste de Fibra (PRFV)',
    ];

    public const POLE_STATUSES = [
        'BUENO' => [
            'label' => 'Bueno / Adecuado',
            'badge' => 'bg-success-subtle text-success border border-success-subtle',
        ],
        'MALO' => [
            'label' => 'Malo / Defectuoso (NO SUBIR)',
            'badge' => 'bg-danger-subtle text-danger border border-danger-subtle',
        ],
    ];

    public const ACCESS_METHODS = [
        'PEMP'                 => 'A/ PEMP (Plataforma Elevadora de Personal)',
        'ESCALERA_PATAS'       => 'B/ Escalera con patas extensibles estabilizadoras',
        'ESCALERA'             => 'C/ Escalera extensible (medio excepcional)',
        'TREPADORES'           => 'D/ Trepadores (medio excepcional - madera)',
        'ESTRIBOS'             => 'D/ Estribos / barras pasantes (medio excepcional - hormigón)',
        'HERRAMIENTA_ESPECIAL' => 'D/ Herramienta especial / peldaños (medio excepcional - PRFV)',
    ];

    public const ACCESS_METHODS_BY_TYPE = [
        'madera'   => ['PEMP', 'ESCALERA_PATAS', 'ESCALERA', 'TREPADORES'],
        'hormigon' => ['PEMP', 'ESCALERA_PATAS', 'ESCALERA', 'ESTRIBOS'],
        'fibra'    => ['PEMP', 'ESCALERA_PATAS', 'ESCALERA', 'HERRAMIENTA_ESPECIAL'],
    ];

    public const LADDER_CHECKS = [
        'a' => 'La escalera dispone de revisión vigente y pegatina o medio que lo acredite.',
        'b' => 'Se comprueba el correcto estado de la escalera y la ausencia de cualquier defecto que pueda disminuir su resistencia.',
        'c' => 'Si el terreno es poco firme, inclinado, etc. se pueden usar zapatas regulables u otros sistemas que aseguren su estabilidad.',
        'd' => 'El suelo del lugar de trabajo se encuentra despejado permitiendo un apoyo estable de la escalera.',
        'e' => 'La inclinación a la que se colocará la escalera es correcta (formando un ángulo aproximado de 75° con respecto al suelo).',
        'f' => 'La longitud de la escalera es adecuada para poder realizar el trabajo con seguridad.',
        'g' => 'Previo al comienzo de los trabajos la zona de trabajo se encuentra señalizada.',
    ];

    public const EPIS = [
        'casco'         => 'Casco con sujeción facial y/o barbuquejo',
        'guantes'       => 'Guantes contra riesgos mecánicos',
        'gafas'         => 'Gafas de seguridad',
        'botas'         => 'Botas de seguridad',
        'chaleco'       => 'Chaleco / ropa alta visibilidad',
        'arnes'         => 'Arnés anticaídas',
        'amarre'        => 'Equipo de amarre de posicionamiento',
        'linea_vida'    => 'Línea de vida + dispositivo deslizante',
        'doble_cabo'    => 'Doble cabo de anclaje',
        'pertiga'       => 'Pértiga + línea de vida + dispositivo deslizante',
        'punto_anclaje' => 'Punto de anclaje móvil (aro de cinta / bandola horca)',
    ];

    public const DEFAULT_EPIS = [
        'casco',
        'guantes',
        'gafas',
        'botas',
        'chaleco',
        'arnes',
        'amarre',
        'linea_vida',
        'doble_cabo',
    ];

    public const MAP_POINT_TYPES = [
        'cto'    => ['label' => 'CTO / Caja', 'short' => 'CTO', 'color' => '#5d87ff'],
        'pole'   => ['label' => 'Poste', 'short' => 'P', 'color' => '#13deb9'],
        'defect' => ['label' => 'Poste defectuoso', 'short' => '!', 'color' => '#fa896b'],
        'client' => ['label' => 'Cliente / Fachada', 'short' => 'CLI', 'color' => '#ffae1f'],
    ];

    public const MAP_LAYERS = [
        'ign'  => 'Ortofoto IGN (España)',
        'esri' => 'Satélite (Esri)',
        'osm'  => 'Callejero (OSM)',
    ];

    public static function poleTypeLabel(string $type): string
    {
        return self::POLE_TYPES[$type] ?? ucfirst($type);
    }

    public static function poleStatusInfo(string $status): array
    {
        return self::POLE_STATUSES[$status] ?? self::POLE_STATUSES['BUENO'];
    }

    public static function accessMethodLabel(string $method): string
    {
        return self::ACCESS_METHODS[$method] ?? $method;
    }

    public static function defaultChecklist(): array
    {
        return [
            'wood' => [
                'check_1_riostra'    => true,
                'check_2_buried'     => 'SI',
                'check_3_visual'     => 'SI',
                'check_4_push'       => 'buen_estado',
                'check_5_hammer'     => 'buen_estado',
                'check_6_punch'      => 'buen_estado',
                'conditions_changed' => 'NO',
            ],
            'ladder' => [
                'a'            => 'SI',
                'b'            => 'SI',
                'c'            => 'SI',
                'd'            => 'SI',
                'e'            => 'SI',
                'f'            => 'SI',
                'g'            => 'SI',
                'observations' => '',
                'safe'         => 'SI',
            ],
            'epis'       => self::DEFAULT_EPIS,
            'epis_other' => '',
            'mep'        => [
                'mep_known'        => 'SI',
                'tension_measures' => 'SI',
                'ppe_adequate'     => 'SI',
            ],
        ];
    }

    // ---------------------------------------------------------------------
    // Construir valores por defecto para un parte nuevo (desde OT y usuario)
    // ---------------------------------------------------------------------
    public static function defaultReportData(?array $order, ?object $user, ?array $cloneFrom = null): array
    {
        $userName = '';
        $userDni  = '';
        if ($user !== null) {
            $userName = trim((string) ($user->name ?? '')) !== ''
                ? (string) $user->name
                : (string) ($user->username ?? '');
            $userDni = (string) ($user->dni ?? '');
        }

        if ($cloneFrom !== null) {
            $nextPole = self::incrementPoleNumber((string) ($cloneFrom['pr_pole_number'] ?? '1'));
            $cloned   = $cloneFrom;
            unset($cloned['pr_id'], $cloned['created_at'], $cloned['updated_at']);
            $cloned['pr_pole_number']   = $nextPole;
            $cloned['pr_pole_status']   = 'BUENO';
            $cloned['pr_map_image_file'] = null;
            $cloned['pr_map_data_json']  = $cloneFrom['pr_map_data_json'] ?? null;

            return $cloned;
        }

        $workTypes = OrderCatalog::workTypes();
        $workDesc  = 'Instalación';
        if ($order !== null && !empty($order['ot_tipo'])) {
            $typeKey  = strtoupper(trim((string) $order['ot_tipo']));
            $workDesc = $workTypes[$typeKey] ?? (string) $order['ot_tipo'];
        }

        $workers = [
            [
                'name'              => $userName,
                'dni'               => $userDni,
                'code'              => '',
                'category'          => 'RP',
                'adequate_training' => 'SI',
                'knows_risks'       => 'SI',
                'is_rp'             => true,
            ],
        ];

        return [
            'ot_id'                   => $order['ot_id'] ?? null,
            'pr_company'              => '',
            'pr_operator'             => $order['ot_operadora'] ?? '',
            'pr_unit'                 => 'I+M',
            'pr_actuation_number'     => $order['ot_numero'] ?? '',
            'pr_pole_type'            => 'madera',
            'pr_pole_number'          => '1',
            'pr_line_number'          => '',
            'pr_address'              => $order['ot_direccion'] ?? '',
            'pr_town'                 => '',
            'pr_province'             => '',
            'pr_central'              => '',
            'pr_date'                 => $order['ot_fecha'] ?? date('Y-m-d'),
            'pr_time'                 => date('H:i'),
            'pr_weather_ok'           => 'SI',
            'pr_work_description'     => $workDesc,
            'pr_work_height'          => '',
            'pr_pole_status'          => 'BUENO',
            'pr_access_method'        => 'ESCALERA_PATAS',
            'pr_access_justification' => '',
            'pr_workers_json'         => json_encode($workers, JSON_UNESCAPED_UNICODE),
            'pr_checklist_json'       => json_encode(self::defaultChecklist(), JSON_UNESCAPED_UNICODE),
            'pr_observations'         => '',
            'pr_emergency_service'    => 'Servicio de Ambulancias / Emergencias',
            'pr_emergency_phone'      => '112',
            'pr_sign_place'           => '',
            'pr_signer_name'          => $userName,
            'pr_signer_dni'           => $userDni,
            'pr_signature_file'       => null,
            'pr_include_instructions' => 1,
            'pr_map_data_json'        => null,
            'pr_map_image_file'       => null,
            'pr_map_notes'            => '',
        ];
    }

    // ---------------------------------------------------------------------
    // Incrementar automáticamente el número de poste al clonar (1 -> 2, P3 -> P4)
    // ---------------------------------------------------------------------
    public static function incrementPoleNumber(string $current): string
    {
        $trimmed = trim($current);
        if ($trimmed === '') {
            return '1';
        }

        if (preg_match('/^(.*?)(\d+)$/', $trimmed, $m)) {
            return $m[1] . ((int) $m[2] + 1);
        }

        return $trimmed . '-2';
    }

    // ---------------------------------------------------------------------
    // Normalizar listado de trabajadores enviado desde el formulario
    // ---------------------------------------------------------------------
    public static function normalizeWorkers(array $rawWorkers): array
    {
        $normalized = [];

        foreach ($rawWorkers as $row) {
            if (!is_array($row)) {
                continue;
            }

            $name     = trim((string) ($row['name'] ?? ''));
            $dni      = strtoupper(trim((string) ($row['dni'] ?? '')));
            $code     = trim((string) ($row['code'] ?? ''));
            $category = trim((string) ($row['category'] ?? ''));

            if ($name === '' && $dni === '' && $code === '') {
                continue;
            }

            $training = strtoupper(trim((string) ($row['adequate_training'] ?? 'SI')));
            $risks    = strtoupper(trim((string) ($row['knows_risks'] ?? 'SI')));

            $normalized[] = [
                'name'              => $name,
                'dni'               => $dni,
                'code'              => $code,
                'category'          => $category !== '' ? $category : 'I+M',
                'adequate_training' => in_array($training, ['SI', 'NO'], true) ? $training : 'SI',
                'knows_risks'       => in_array($risks, ['SI', 'NO'], true) ? $risks : 'SI',
                'is_rp'             => !empty($row['is_rp']),
            ];
        }

        return $normalized;
    }

    // ---------------------------------------------------------------------
    // Normalizar bloque de checklists (poste madera, escalera, EPIs, MEP)
    // ---------------------------------------------------------------------
    public static function normalizeChecklist(array $post): array
    {
        $defaults = self::defaultChecklist();

        $woodIn = is_array($post['wood'] ?? null) ? $post['wood'] : [];
        $wood   = [
            'check_1_riostra'    => !empty($woodIn['check_1_riostra']),
            'check_2_buried'     => self::enumValue($woodIn['check_2_buried'] ?? null, ['SI', 'NO'], $defaults['wood']['check_2_buried']),
            'check_3_visual'     => self::enumValue($woodIn['check_3_visual'] ?? null, ['SI', 'NO'], $defaults['wood']['check_3_visual']),
            'check_4_push'       => self::enumValue($woodIn['check_4_push'] ?? null, ['buen_estado', 'deficiente'], $defaults['wood']['check_4_push']),
            'check_5_hammer'     => self::enumValue($woodIn['check_5_hammer'] ?? null, ['buen_estado', 'deficiente'], $defaults['wood']['check_5_hammer']),
            'check_6_punch'      => self::enumValue($woodIn['check_6_punch'] ?? null, ['buen_estado', 'deficiente'], $defaults['wood']['check_6_punch']),
            'conditions_changed' => self::enumValue($woodIn['conditions_changed'] ?? null, ['SI', 'NO'], $defaults['wood']['conditions_changed']),
        ];

        $ladderIn = is_array($post['ladder'] ?? null) ? $post['ladder'] : [];
        $ladder   = [];
        foreach (array_keys(self::LADDER_CHECKS) as $key) {
            $ladder[$key] = self::enumValue($ladderIn[$key] ?? null, ['SI', 'NO', 'NA'], 'SI');
        }
        $ladder['observations'] = trim((string) ($ladderIn['observations'] ?? ''));
        $ladder['safe']         = self::enumValue($ladderIn['safe'] ?? null, ['SI', 'NO'], 'SI');

        $episIn = is_array($post['epis'] ?? null) ? $post['epis'] : [];
        $epis   = array_values(array_intersect(array_keys(self::EPIS), array_map('strval', $episIn)));

        $mepIn = is_array($post['mep'] ?? null) ? $post['mep'] : [];
        $mep   = [
            'mep_known'        => self::enumValue($mepIn['mep_known'] ?? null, ['SI', 'NO'], 'SI'),
            'tension_measures' => self::enumValue($mepIn['tension_measures'] ?? null, ['SI', 'NO'], 'SI'),
            'ppe_adequate'     => self::enumValue($mepIn['ppe_adequate'] ?? null, ['SI', 'NO'], 'SI'),
        ];

        return [
            'wood'       => $wood,
            'ladder'     => $ladder,
            'epis'       => $epis,
            'epis_other' => trim((string) ($post['epis_other'] ?? '')),
            'mep'        => $mep,
        ];
    }

    // ---------------------------------------------------------------------
    // Normalizar JSON de datos del mapa (puntos, ruta, distancia y capa)
    // ---------------------------------------------------------------------
    public static function normalizeMapData(?string $rawJson): ?array
    {
        if ($rawJson === null || trim($rawJson) === '') {
            return null;
        }

        $decoded = json_decode($rawJson, true);
        if (!is_array($decoded)) {
            return null;
        }

        $points = [];
        if (is_array($decoded['points'] ?? null)) {
            foreach ($decoded['points'] as $pt) {
                if (!is_array($pt) || !isset($pt['lat'], $pt['lng'])) {
                    continue;
                }
                $lat = (float) $pt['lat'];
                $lng = (float) $pt['lng'];
                if ($lat < -90 || $lat > 90 || $lng < -180 || $lng > 180) {
                    continue;
                }
                $type = (string) ($pt['type'] ?? 'pole');
                if (!isset(self::MAP_POINT_TYPES[$type])) {
                    $type = 'pole';
                }
                $points[] = [
                    'type'  => $type,
                    'label' => mb_substr(trim((string) ($pt['label'] ?? '')), 0, 60),
                    'lat'   => round($lat, 6),
                    'lng'   => round($lng, 6),
                ];
            }
        }

        $route = [];
        if (is_array($decoded['route'] ?? null)) {
            foreach ($decoded['route'] as $coord) {
                if (!is_array($coord) || count($coord) < 2) {
                    continue;
                }
                $lat = (float) $coord[0];
                $lng = (float) $coord[1];
                if ($lat < -90 || $lat > 90 || $lng < -180 || $lng > 180) {
                    continue;
                }
                $route[] = [round($lat, 6), round($lng, 6)];
            }
        }

        if (empty($points) && empty($route)) {
            return null;
        }

        $layer = (string) ($decoded['layer'] ?? 'ign');
        if (!isset(self::MAP_LAYERS[$layer])) {
            $layer = 'ign';
        }

        $center = null;
        if (is_array($decoded['center'] ?? null) && count($decoded['center']) >= 2) {
            $center = [round((float) $decoded['center'][0], 6), round((float) $decoded['center'][1], 6)];
        }

        return [
            'layer'           => $layer,
            'zoom'            => max(1, min(20, (int) ($decoded['zoom'] ?? 17))),
            'center'          => $center,
            'points'          => $points,
            'route'           => $route,
            'distance_meters' => round(self::calculateRouteMeters($route), 1),
        ];
    }

    // ---------------------------------------------------------------------
    // Calcular longitud total de la polilínea de acometida (Haversine en metros)
    // ---------------------------------------------------------------------
    public static function calculateRouteMeters(array $route): float
    {
        if (count($route) < 2) {
            return 0.0;
        }

        $earthRadius = 6371000.0;
        $total       = 0.0;

        for ($i = 1, $len = count($route); $i < $len; $i++) {
            $lat1 = deg2rad((float) $route[$i - 1][0]);
            $lon1 = deg2rad((float) $route[$i - 1][1]);
            $lat2 = deg2rad((float) $route[$i][0]);
            $lon2 = deg2rad((float) $route[$i][1]);

            $dLat = $lat2 - $lat1;
            $dLon = $lon2 - $lon1;

            $a = sin($dLat / 2) ** 2 + cos($lat1) * cos($lat2) * sin($dLon / 2) ** 2;
            $c = 2 * atan2(sqrt($a), sqrt(max(0.0, 1.0 - $a)));

            $total += $earthRadius * $c;
        }

        return $total;
    }

    // ---------------------------------------------------------------------
    // Evaluar alertas preventivas según los datos del parte
    // ---------------------------------------------------------------------
    public static function computeSafetyAlerts(array $report, array $checklist): array
    {
        $alerts = [];

        if (($report['pr_pole_status'] ?? 'BUENO') === 'MALO') {
            $alerts[] = 'POSTE DEFECTUOSO: Bajo ningún concepto se subirá al poste. Señalizar con DISCO ROJO a 1,5 m y notificar a la Unidad Responsable.';
        }

        if (($report['pr_weather_ok'] ?? 'SI') === 'NO') {
            $alerts[] = 'CLIMATOLOGÍA ADVERSA: Valorar suspensión de trabajos en altura hasta que las condiciones sean seguras.';
        }

        $ladder = $checklist['ladder'] ?? [];
        $hasLadderNo = false;
        foreach (array_keys(self::LADDER_CHECKS) as $key) {
            if (($ladder[$key] ?? 'SI') === 'NO') {
                $hasLadderNo = true;
                break;
            }
        }
        $usesLadder = in_array((string) ($report['pr_access_method'] ?? ''), ['ESCALERA_PATAS', 'ESCALERA'], true);
        if ($usesLadder && ($hasLadderNo || ($ladder['safe'] ?? 'SI') === 'NO')) {
            $alerts[] = 'PROHIBIDO EL USO DE ESCALERA: Existe una comprobación negativa o condición insegura. Contactar con el responsable para medio alternativo (PEMP).';
        }

        if (($report['pr_pole_type'] ?? 'madera') === 'madera' && (($checklist['wood']['conditions_changed'] ?? 'NO') === 'SI')) {
            $alerts[] = 'CAMBIO DE CONDICIONES DEL POSTE: Realizar de nuevo todas las comprobaciones y cumplimentar un nuevo parte de seguridad.';
        }

        return $alerts;
    }

    public static function decodeJson(?string $raw, array $fallback = []): array
    {
        if ($raw === null || trim($raw) === '') {
            return $fallback;
        }

        $decoded = json_decode($raw, true);

        return is_array($decoded) ? $decoded : $fallback;
    }

    private static function enumValue($value, array $allowed, string $default): string
    {
        $str = is_string($value) ? trim($value) : '';

        return in_array($str, $allowed, true) ? $str : $default;
    }
}
