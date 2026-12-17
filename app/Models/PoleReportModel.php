<?php

namespace App\Models;

use CodeIgniter\Model;

class PoleReportModel extends Model
{
    protected $table            = 'pole_reports';
    protected $primaryKey       = 'pr_id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;
    protected $useTimestamps    = true;
    protected $createdField     = 'created_at';
    protected $updatedField     = 'updated_at';

    protected $allowedFields = [
        'ot_id',
        'pr_usr',
        'pr_company',
        'pr_operator',
        'pr_unit',
        'pr_actuation_number',
        'pr_pole_type',
        'pr_pole_number',
        'pr_line_number',
        'pr_address',
        'pr_town',
        'pr_province',
        'pr_central',
        'pr_date',
        'pr_time',
        'pr_weather_ok',
        'pr_work_description',
        'pr_work_height',
        'pr_pole_status',
        'pr_access_method',
        'pr_access_justification',
        'pr_workers_json',
        'pr_checklist_json',
        'pr_observations',
        'pr_emergency_service',
        'pr_emergency_phone',
        'pr_sign_place',
        'pr_signer_name',
        'pr_signer_dni',
        'pr_signature_file',
        'pr_include_instructions',
        'pr_map_data_json',
        'pr_map_image_file',
        'pr_map_notes',
    ];
}
