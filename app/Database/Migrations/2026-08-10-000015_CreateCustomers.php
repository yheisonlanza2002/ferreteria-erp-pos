<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateCustomers extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id'              => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'document_type'   => ['type' => 'ENUM("CC","NIT","CE","PP","OTRO")', 'default' => 'CC', 'null' => false],
            'document_number' => ['type' => 'VARCHAR', 'constraint' => 30, 'null' => true],
            'name'            => ['type' => 'VARCHAR', 'constraint' => 200],
            'phone'           => ['type' => 'VARCHAR', 'constraint' => 30, 'null' => true],
            'email'           => ['type' => 'VARCHAR', 'constraint' => 150, 'null' => true],
            'address'         => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'city'            => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
            'is_credit'       => ['type' => 'TINYINT', 'constraint' => 1, 'unsigned' => true, 'default' => 0, 'null' => false],
            'credit_limit'    => ['type' => 'DECIMAL', 'constraint' => '18,2', 'default' => 0.00, 'null' => false],
            'balance'         => ['type' => 'DECIMAL', 'constraint' => '18,2', 'default' => 0.00, 'null' => false],
            'notes'           => ['type' => 'TEXT', 'null' => true],
            'is_active'       => ['type' => 'TINYINT', 'constraint' => 1, 'unsigned' => true, 'default' => 1, 'null' => false],
            'created_at'      => ['type' => 'DATETIME', 'null' => true],
            'updated_at'      => ['type' => 'DATETIME', 'null' => true],
            'deleted_at'      => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey('name');
        $this->forge->addKey('document_number');
        $this->forge->createTable('customers', true);
    }

    public function down()
    {
        $this->forge->dropTable('customers');
    }
}