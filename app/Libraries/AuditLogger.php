<?php

namespace App\Libraries;

use CodeIgniter\Database\BaseConnection;

class AuditLogger
{
    private const MODULE_LABELS = [
        'orders'       => 'Órdenes',
        'pole_reports' => 'Partes de postes',
        'billing'      => 'Facturación',
        'users'        => 'Usuarios',
        'roles'        => 'Roles',
        'settings'     => 'Configuración',
        'maintenance'  => 'Mantenimiento',
    ];

    private const ACTION_LABELS = [
        'created'           => 'Creación',
        'updated'           => 'Edición',
        'deleted'           => 'Eliminación',
        'email_sent'        => 'Correo enviado',
        'toggled_active'    => 'Cambio de estado',
        'backup_downloaded' => 'Backup descargado',
        'backup_restored'   => 'Backup restaurado',
        'maintenance_run'   => 'Mantenimiento',
    ];

    private const ACTION_BADGES = [
        'created'           => 'bg-success-subtle text-success',
        'updated'           => 'bg-info-subtle text-info',
        'deleted'           => 'bg-danger-subtle text-danger',
        'email_sent'        => 'bg-primary-subtle text-primary',
        'toggled_active'    => 'bg-warning-subtle text-warning',
        'backup_downloaded' => 'bg-primary-subtle text-primary',
        'backup_restored'   => 'bg-warning-subtle text-warning',
        'maintenance_run'   => 'bg-secondary-subtle text-secondary',
    ];

    protected BaseConnection $db;

    public function __construct(?BaseConnection $db = null)
    {
        $this->db = $db ?? \Config\Database::connect();
    }

    // ---------------------------------------------------------------------
    // Registrar un evento de auditoría de forma tolerante a fallos
    // ---------------------------------------------------------------------
    public function record(
        string $module,
        string $action,
        string $summary,
        ?string $entityType = null,
        ?int $entityId = null,
        array $context = [],
        ?object $actor = null,
        ?string $ipAddress = null
    ): bool {
        try {
            if (! $this->db->tableExists('audit_logs')) {
                return false;
            }

            if ($actor === null && function_exists('auth')) {
                try {
                    $actor = auth()->user();
                } catch (\Throwable $e) {
                    $actor = null;
                }
            }

            $userId   = ($actor !== null && isset($actor->id)) ? (int) $actor->id : null;
            $username = 'Sistema';
            if ($actor !== null) {
                $name = trim((string) ($actor->name ?? ''));
                $user = trim((string) ($actor->username ?? ''));
                $username = $name !== '' ? $name : ($user !== '' ? $user : 'Usuario #' . ($userId ?? 0));
            }

            if ($ipAddress === null) {
                try {
                    $request   = service('request');
                    $ipAddress = method_exists($request, 'getIPAddress') ? (string) $request->getIPAddress() : null;
                } catch (\Throwable $e) {
                    $ipAddress = null;
                }
            }

            $contextJson = $context !== []
                ? (string) json_encode($context, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
                : null;

            $this->db->table('audit_logs')->insert([
                'user_id'      => $userId,
                'username'     => mb_substr($username, 0, 100),
                'module'       => mb_substr($module, 0, 50),
                'action'       => mb_substr($action, 0, 50),
                'entity_type'  => $entityType !== null ? mb_substr($entityType, 0, 50) : null,
                'entity_id'    => $entityId,
                'summary'      => mb_substr(trim($summary), 0, 255),
                'context_json' => $contextJson,
                'ip_address'   => $ipAddress !== null ? mb_substr($ipAddress, 0, 45) : null,
                'created_at'   => date('Y-m-d H:i:s'),
            ]);

            return true;
        } catch (\Throwable $e) {
            return false;
        }
    }

    // ---------------------------------------------------------------------
    // Eliminar registros de auditoría anteriores a N días
    // ---------------------------------------------------------------------
    public function purgeOlderThan(int $days = 90): int
    {
        if (! $this->db->tableExists('audit_logs')) {
            return 0;
        }

        $safeDays = max(1, $days);
        $cutoff   = date('Y-m-d H:i:s', strtotime("-{$safeDays} days"));

        $this->db->table('audit_logs')
            ->where('created_at <', $cutoff)
            ->delete();

        return (int) $this->db->affectedRows();
    }

    // ---------------------------------------------------------------------
    // Catálogos y etiquetas de presentación
    // ---------------------------------------------------------------------
    public static function modules(): array
    {
        return self::MODULE_LABELS;
    }

    public static function actions(): array
    {
        return self::ACTION_LABELS;
    }

    public static function moduleLabel(string $module): string
    {
        return self::MODULE_LABELS[$module] ?? ucfirst($module);
    }

    public static function actionLabel(string $action): string
    {
        return self::ACTION_LABELS[$action] ?? ucfirst($action);
    }

    public static function actionBadgeClass(string $action): string
    {
        return self::ACTION_BADGES[$action] ?? 'bg-secondary-subtle text-secondary';
    }
}
