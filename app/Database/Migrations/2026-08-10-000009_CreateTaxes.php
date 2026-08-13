<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateTaxes extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id'          => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'name'        => ['type' => 'VARCHAR', 'constraint' => 100],
            'rate'        => ['type' => 'DECIMAL', 'constraint' => '5,2', 'default' => 0.00, 'null' => false],
            'is_active'   => ['type' => 'TINYINT', 'constraint' => 1, 'unsigned' => true, 'default' => 1, 'null' => false],
            'created_at'  => ['type' => 'DATETIME', 'null' => true],
            'updated_at'  => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey('name');
        $this->forge->createTable('taxes', true);
    }

    public function down()
    {
        $this->forge->dropTable('taxes');
    }
}