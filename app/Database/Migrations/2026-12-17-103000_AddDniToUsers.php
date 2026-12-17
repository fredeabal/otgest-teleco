<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddDniToUsers extends Migration
{
    public function up()
    {
        if (!$this->db->fieldExists('dni', 'users')) {
            $this->forge->addColumn('users', [
                'dni' => [
                    'type'       => 'VARCHAR',
                    'constraint' => '20',
                    'null'       => true,
                ],
            ]);
        }
    }

    public function down()
    {
        if ($this->db->fieldExists('dni', 'users')) {
            $this->forge->dropColumn('users', 'dni');
        }
    }
}
