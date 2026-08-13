<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateEnterprises extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id'             => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'name'           => ['type' => 'VARCHAR', 'constraint' => 150],
            'document_type'  => ['type' => 'ENUM("NIT","CC","CE","OTRO")', 'default' => 'NIT', 'null' => false],
            'document_number'=> ['type' => 'VARCHAR', 'constraint' => 30, 'null' => true],
            'address'        => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'phone'          => ['type' => 'VARCHAR', 'constraint' => 30, 'null' => true],
            'email'          => ['type' => 'VARCHAR', 'constraint' => 150, 'null' => true],
            'city'           => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
            'country'        => ['type' => 'VARCHAR', 'constraint' => 100, 'default' => 'Colombia', 'null' => true],
            'currency'       => ['type' => 'VARCHAR', 'constraint' => 10, 'default' => 'COP', 'null' => false],
            'tax_regime'     => ['type' => 'VARCHAR', 'constraint' => 150, 'null' => true],
            'resolution'     => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'logo'           => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'is_active'      => ['type' => 'TINYINT', 'constraint' => 1, 'unsigned' => true, 'default' => 1, 'null' => false],
            'created_at'     => ['type' => 'DATETIME', 'null' => true],
            'updated_at'     => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->createTable('enterprises', true);
    }

    public function down()
    {
        $this->forge->dropTable('enterprises');
    }
}