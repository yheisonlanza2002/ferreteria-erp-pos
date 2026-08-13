<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateSuppliers extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id'              => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'document_type'   => ['type' => 'ENUM("NIT","CC","CE","OTRO")', 'default' => 'NIT', 'null' => false],
            'document_number' => ['type' => 'VARCHAR', 'constraint' => 30, 'null' => true],
            'company_name'    => ['type' => 'VARCHAR', 'constraint' => 200],
            'contact_name'    => ['type' => 'VARCHAR', 'constraint' => 200, 'null' => true],
            'phone'           => ['type' => 'VARCHAR', 'constraint' => 30, 'null' => true],
            'email'           => ['type' => 'VARCHAR', 'constraint' => 150, 'null' => true],
            'address'         => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'city'            => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
            'balance'         => ['type' => 'DECIMAL', 'constraint' => '18,2', 'default' => 0.00, 'null' => false],
            'notes'           => ['type' => 'TEXT', 'null' => true],
            'is_active'       => ['type' => 'TINYINT', 'constraint' => 1, 'unsigned' => true, 'default' => 1, 'null' => false],
            'created_at'      => ['type' => 'DATETIME', 'null' => true],
            'updated_at'      => ['type' => 'DATETIME', 'null' => true],
            'deleted_at'      => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey('company_name');
        $this->forge->createTable('suppliers', true);
    }

    public function down()
    {
        $this->forge->dropTable('suppliers');
    }
}