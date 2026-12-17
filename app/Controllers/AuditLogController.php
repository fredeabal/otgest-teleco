<?php

namespace App\Controllers;

use App\Libraries\AuditLogger;
use App\Models\AuditLogModel;

class AuditLogController extends BaseController
{
    protected AuditLogModel $auditLogModel;
    protected AuditLogger $auditLogger;

    public function __construct()
    {
        $this->auditLogModel = new AuditLogModel();
        $this->auditLogger   = new AuditLogger();
    }

    // ---------------------------------------------------------------------
    // Listar registros de auditoría con filtros y paginación
    // ---------------------------------------------------------------------
    public function index()
    {
        $module = trim((string) ($this->request->getGet('module') ?? ''));
        $action = trim((string) ($this->request->getGet('action') ?? ''));
        $search = trim((string) ($this->request->getGet('search') ?? ''));

        $query = $this->auditLogModel
            ->orderBy('created_at', 'DESC')
            ->orderBy('id', 'DESC');

        if ($module !== '' && array_key_exists($module, AuditLogger::modules())) {
            $query->where('module', $module);
        }

        if ($action !== '' && array_key_exists($action, AuditLogger::actions())) {
            $query->where('action', $action);
        }

        if ($search !== '') {
            $query->groupStart()
                ->like('summary', $search)
                ->orLike('username', $search)
                ->orLike('ip_address', $search)
                ->groupEnd();
        }

        $data = [
            'title'   => 'Registro de Auditoría',
            'logs'    => $query->paginate(25),
            'pager'   => $this->auditLogModel->pager,
            'modules' => AuditLogger::modules(),
            'actions' => AuditLogger::actions(),
            'filters' => [
                'module' => $module,
                'action' => $action,
                'search' => $search,
            ],
        ];

        echo view('template/header', $data);
        echo view('settings/audit', $data);
        echo view('template/footer');
    }

    // ---------------------------------------------------------------------
    // Purgar registros de auditoría con más de 90 días de antigüedad
    // ---------------------------------------------------------------------
    public function purge()
    {
        $deleted = $this->auditLogger->purgeOlderThan(90);

        if ($deleted > 0) {
            $this->auditLogger->record(
                'maintenance',
                'maintenance_run',
                "Purgó {$deleted} registro(s) de auditoría anteriores a 90 días"
            );
        }

        return redirect()->to(base_url('settings/audit'))
            ->with('message', "Se purgaron {$deleted} registro(s) de auditoría con más de 90 días.");
    }
}
