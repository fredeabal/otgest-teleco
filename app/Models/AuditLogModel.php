<?php

namespace App\Models;

use CodeIgniter\Model;

class AuditLogModel extends Model
{
    protected $table            = 'audit_logs';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;
    protected $allowedFields    = [
        'user_id',
        'username',
        'module',
        'action',
        'entity_type',
        'entity_id',
        'summary',
        'context_json',
        'ip_address',
        'created_at',
    ];

    protected $useTimestamps = false;
}
