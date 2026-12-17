<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class BuildAuditLogsTable extends Migration
{
    public function up()
    {
        if (! $this->db->tableExists('audit_logs')) {
            $this->forge->addField([
                'id' => [
                    'type'           => 'INT',
                    'constraint'     => 11,
                    'unsigned'       => true,
                    'auto_increment' => true,
                ],
                'user_id' => [
                    'type'       => 'INT',
                    'constraint' => 11,
                    'unsigned'   => true,
                    'null'       => true,
                ],
                'username' => [
                    'type'       => 'VARCHAR',
                    'constraint' => '100',
                    'default'    => 'Sistema',
                ],
                'module' => [
                    'type'       => 'VARCHAR',
                    'constraint' => '50',
                ],
                'action' => [
                    'type'       => 'VARCHAR',
                    'constraint' => '50',
                ],
                'entity_type' => [
                    'type'       => 'VARCHAR',
                    'constraint' => '50',
                    'null'       => true,
                ],
                'entity_id' => [
                    'type'       => 'INT',
                    'constraint' => 11,
                    'null'       => true,
                ],
                'summary' => [
                    'type'       => 'VARCHAR',
                    'constraint' => '255',
                ],
                'context_json' => [
                    'type' => 'TEXT',
                    'null' => true,
                ],
                'ip_address' => [
                    'type'       => 'VARCHAR',
                    'constraint' => '45',
                    'null'       => true,
                ],
                'created_at' => [
                    'type' => 'DATETIME',
                ],
            ]);

            $this->forge->addKey('id', true);
            $this->forge->createTable('audit_logs');
        }

        $prefix        = $this->db->getPrefix();
        $prefixedTable = $this->db->prefixTable('audit_logs');

        $indexes = [
            'idx_audit_logs_created_at'    => 'created_at, id',
            'idx_audit_logs_module_action' => 'module, action',
            'idx_audit_logs_user_created'  => 'user_id, created_at',
            'idx_audit_logs_entity'        => 'entity_type, entity_id',
        ];

        foreach ($indexes as $indexName => $columns) {
            $fullIndexName = $prefix . $indexName;
            $this->db->query("CREATE INDEX IF NOT EXISTS {$fullIndexName} ON {$prefixedTable} ({$columns})");
        }
    }

    public function down()
    {
        if ($this->db->tableExists('audit_logs')) {
            $this->forge->dropTable('audit_logs');
        }
    }
}
