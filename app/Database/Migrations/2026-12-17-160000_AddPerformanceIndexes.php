<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddPerformanceIndexes extends Migration
{
    /**
     * Índices a crear por tabla para acelerar listados, filtros,
     * comprobación de duplicados, dashboard y relaciones.
     *
     * @var array<string, array<string, string>>
     */
    private array $indexes = [
        'ordenes' => [
            'idx_ordenes_usr_fecha_id' => 'ot_usr, ot_fecha, ot_id',
            'idx_ordenes_fecha_id'     => 'ot_fecha, ot_id',
            'idx_ordenes_numero'       => 'ot_numero',
            'idx_ordenes_imputada_usr' => 'ot_imputada, ot_usr',
            'idx_ordenes_tipo'         => 'ot_tipo',
            'idx_ordenes_operadora'    => 'ot_operadora',
            'idx_ordenes_estado'       => 'ot_estado',
        ],
        'imagenes' => [
            'idx_imagenes_ot_id' => 'img_ot_id',
        ],
        'plantillas' => [
            'idx_plantillas_usr' => 'plantilla_usr',
        ],
        'todos' => [
            'idx_todos_usr_id' => 'todo_usr, todo_id',
        ],
    ];

    public function up()
    {
        $prefix = $this->db->getPrefix();

        foreach ($this->indexes as $table => $tableIndexes) {
            if (! $this->db->tableExists($table)) {
                continue;
            }

            $prefixedTable = $this->db->prefixTable($table);

            foreach ($tableIndexes as $indexName => $columns) {
                $fullIndexName = $prefix . $indexName;
                $this->db->query("CREATE INDEX IF NOT EXISTS {$fullIndexName} ON {$prefixedTable} ({$columns})");
            }
        }
    }

    public function down()
    {
        $prefix = $this->db->getPrefix();

        foreach ($this->indexes as $tableIndexes) {
            foreach (array_keys($tableIndexes) as $indexName) {
                $fullIndexName = $prefix . $indexName;
                $this->db->query("DROP INDEX IF EXISTS {$fullIndexName}");
            }
        }
    }
}
