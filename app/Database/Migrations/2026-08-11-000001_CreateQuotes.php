<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateQuotes extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id'              => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'code'            => ['type' => 'VARCHAR', 'constraint' => 30],
            'customer_id'     => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'user_id'         => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'warehouse_id'    => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'subtotal'        => ['type' => 'DECIMAL', 'constraint' => '18,2', 'default' => 0.00, 'null' => false],
            'discount'        => ['type' => 'DECIMAL', 'constraint' => '18,2', 'default' => 0.00, 'null' => false],
            'tax'             => ['type' => 'DECIMAL', 'constraint' => '18,2', 'default' => 0.00, 'null' => false],
            'total'           => ['type' => 'DECIMAL', 'constraint' => '18,2', 'default' => 0.00, 'null' => false],
            'valid_until'     => ['type' => 'DATE', 'null' => true],
            'status'          => ['type' => 'ENUM("pending","approved","declined")', 'default' => 'pending', 'null' => false],
            'notes'           => ['type' => 'TEXT', 'null' => true],
            'approved_by'     => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'approved_at'     => ['type' => 'DATETIME', 'null' => true],
            'sale_id'         => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'created_at'      => ['type' => 'DATETIME', 'null' => true],
            'updated_at'      => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('code');
        $this->forge->addKey('status');
        $this->forge->addKey('created_at');
        $this->forge->addForeignKey('customer_id', 'customers', 'id', 'SET NULL', 'CASCADE');
        $this->forge->addForeignKey('user_id', 'users', 'id', 'RESTRICT', 'CASCADE');
        $this->forge->addForeignKey('warehouse_id', 'warehouses', 'id', 'SET NULL', 'CASCADE');
        $this->forge->addForeignKey('sale_id', 'sales', 'id', 'SET NULL', 'CASCADE');
        $this->forge->createTable('quotes', true);
    }

    public function down()
    {
        $this->forge->dropTable('quotes');
    }
}