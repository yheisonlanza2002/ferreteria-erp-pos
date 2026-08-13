<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreatePurchaseOrders extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id'             => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'order_number'   => ['type' => 'VARCHAR', 'constraint' => 30],
            'supplier_id'    => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'user_id'        => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'warehouse_id'   => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'status'         => ['type' => 'ENUM("pending","approved","received","cancelled")', 'default' => 'pending', 'null' => false],
            'expected_date'  => ['type' => 'DATE', 'null' => true],
            'subtotal'       => ['type' => 'DECIMAL', 'constraint' => '18,2', 'default' => 0.00, 'null' => false],
            'discount'       => ['type' => 'DECIMAL', 'constraint' => '18,2', 'default' => 0.00, 'null' => false],
            'tax'            => ['type' => 'DECIMAL', 'constraint' => '18,2', 'default' => 0.00, 'null' => false],
            'total'          => ['type' => 'DECIMAL', 'constraint' => '18,2', 'default' => 0.00, 'null' => false],
            'notes'          => ['type' => 'TEXT', 'null' => true],
            'created_at'     => ['type' => 'DATETIME', 'null' => true],
            'updated_at'     => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('order_number');
        $this->forge->addKey('status');
        $this->forge->addForeignKey('supplier_id', 'suppliers', 'id', 'RESTRICT', 'CASCADE');
        $this->forge->addForeignKey('user_id', 'users', 'id', 'RESTRICT', 'CASCADE');
        $this->forge->addForeignKey('warehouse_id', 'warehouses', 'id', 'SET NULL', 'CASCADE');
        $this->forge->createTable('purchase_orders', true);
    }

    public function down()
    {
        $this->forge->dropTable('purchase_orders');
    }
}