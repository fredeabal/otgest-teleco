<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreatePoleReportsTable extends Migration
{
    public function up()
    {
        if ($this->db->tableExists('pole_reports')) {
            return;
        }

        $this->forge->addField([
            'pr_id' => [
                'type'           => 'INT',
                'constraint'     => 11,
                'unsigned'       => true,
                'auto_increment' => true,
            ],
            'ot_id' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
                'null'       => true,
            ],
            'pr_usr' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
            ],
            'pr_company' => [
                'type'       => 'VARCHAR',
                'constraint' => '120',
            ],
            'pr_operator' => [
                'type'       => 'VARCHAR',
                'constraint' => '100',
                'null'       => true,
            ],
            'pr_unit' => [
                'type'       => 'VARCHAR',
                'constraint' => '50',
                'null'       => true,
            ],
            'pr_actuation_number' => [
                'type'       => 'VARCHAR',
                'constraint' => '60',
                'null'       => true,
            ],
            'pr_pole_type' => [
                'type'       => 'VARCHAR',
                'constraint' => '20',
                'default'    => 'madera',
            ],
            'pr_pole_number' => [
                'type'       => 'VARCHAR',
                'constraint' => '40',
                'default'    => '1',
            ],
            'pr_line_number' => [
                'type'       => 'VARCHAR',
                'constraint' => '40',
                'null'       => true,
            ],
            'pr_address' => [
                'type'       => 'VARCHAR',
                'constraint' => '255',
            ],
            'pr_town' => [
                'type'       => 'VARCHAR',
                'constraint' => '120',
                'null'       => true,
            ],
            'pr_province' => [
                'type'       => 'VARCHAR',
                'constraint' => '120',
                'null'       => true,
            ],
            'pr_central' => [
                'type'       => 'VARCHAR',
                'constraint' => '120',
                'null'       => true,
            ],
            'pr_date' => [
                'type' => 'DATE',
            ],
            'pr_time' => [
                'type'       => 'VARCHAR',
                'constraint' => '10',
                'null'       => true,
            ],
            'pr_weather_ok' => [
                'type'       => 'VARCHAR',
                'constraint' => '5',
                'default'    => 'SI',
            ],
            'pr_work_description' => [
                'type'       => 'VARCHAR',
                'constraint' => '150',
            ],
            'pr_work_height' => [
                'type'       => 'VARCHAR',
                'constraint' => '50',
                'null'       => true,
            ],
            'pr_pole_status' => [
                'type'       => 'VARCHAR',
                'constraint' => '20',
                'default'    => 'BUENO',
            ],
            'pr_access_method' => [
                'type'       => 'VARCHAR',
                'constraint' => '40',
                'default'    => 'ESCALERA_PATAS',
            ],
            'pr_access_justification' => [
                'type' => 'TEXT',
                'null' => true,
            ],
            'pr_workers_json' => [
                'type' => 'TEXT',
            ],
            'pr_checklist_json' => [
                'type' => 'TEXT',
            ],
            'pr_observations' => [
                'type' => 'TEXT',
                'null' => true,
            ],
            'pr_emergency_service' => [
                'type'       => 'VARCHAR',
                'constraint' => '150',
                'null'       => true,
            ],
            'pr_emergency_phone' => [
                'type'       => 'VARCHAR',
                'constraint' => '40',
                'null'       => true,
            ],
            'pr_sign_place' => [
                'type'       => 'VARCHAR',
                'constraint' => '120',
                'null'       => true,
            ],
            'pr_signer_name' => [
                'type'       => 'VARCHAR',
                'constraint' => '150',
                'null'       => true,
            ],
            'pr_signer_dni' => [
                'type'       => 'VARCHAR',
                'constraint' => '30',
                'null'       => true,
            ],
            'pr_signature_file' => [
                'type'       => 'VARCHAR',
                'constraint' => '255',
                'null'       => true,
            ],
            'pr_include_instructions' => [
                'type'       => 'TINYINT',
                'constraint' => 1,
                'default'    => 1,
            ],
            'pr_map_data_json' => [
                'type' => 'TEXT',
                'null' => true,
            ],
            'pr_map_image_file' => [
                'type'       => 'VARCHAR',
                'constraint' => '255',
                'null'       => true,
            ],
            'pr_map_notes' => [
                'type' => 'TEXT',
                'null' => true,
            ],
            'created_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
            'updated_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
        ]);

        $this->forge->addKey('pr_id', true);
        $this->forge->addKey('ot_id');
        $this->forge->addKey('pr_usr');
        $this->forge->addKey('pr_date');
        $this->forge->createTable('pole_reports');
    }

    public function down()
    {
        if ($this->db->tableExists('pole_reports')) {
            $this->forge->dropTable('pole_reports');
        }
    }
}
