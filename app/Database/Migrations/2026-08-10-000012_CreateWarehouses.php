<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateWarehouses extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id'          => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'name'        => ['type' => 'VARCHAR', 'constraint' => 150],
            'code'        => ['type' => 'VARCHAR', 'constraint' => 30],
            'address'     => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'phone'       => ['type' => 'VARCHAR', 'constraint' => 30, 'null' => true],
            'is_main'     => ['type' => 'TINYINT', 'constraint' => 1, 'unsigned' => true, 'default' => 0, 'null' => false],
            'is_active'   => ['type' => 'TINYINT', 'constraint' => 1, 'unsigned' => true, 'default' => 1, 'null' => false],
            'notes'       => ['type' => 'TEXT', 'null' => true],
            'created_at'  => ['type' => 'DATETIME', 'null' => true],
            'updated_at'  => ['type' => 'DATETIME', 'null' => true],
            'deleted_at'  => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('code');
        $this->forge->createTable('warehouses', true);
    }

    public function down()
    {
        $this->forge->dropTable('warehouses');
    }
}