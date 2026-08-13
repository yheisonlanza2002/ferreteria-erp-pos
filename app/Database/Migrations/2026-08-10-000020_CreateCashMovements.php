<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateCashMovements extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id'              => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'cash_register_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'user_id'         => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'type'            => ['type' => 'ENUM("ingreso","egreso")', 'default' => 'ingreso', 'null' => false],
            'concept'         => ['type' => 'VARCHAR', 'constraint' => 255],
            'amount'          => ['type' => 'DECIMAL', 'constraint' => '18,2'],
            'reference_type'  => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
            'reference_id'    => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'created_at'      => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey('cash_register_id');
        $this->forge->addKey('type');
        $this->forge->addForeignKey('cash_register_id', 'cash_registers', 'id', 'SET NULL', 'CASCADE');
        $this->forge->addForeignKey('user_id', 'users', 'id', 'RESTRICT', 'CASCADE');
        $this->forge->createTable('cash_movements', true);
    }

    public function down()
    {
        $this->forge->dropTable('cash_movements');
    }
}