<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreatePurchases extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id'                => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'invoice_number'    => ['type' => 'VARCHAR', 'constraint' => 30, 'null' => true],
            'purchase_order_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'supplier_id'       => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'user_id'           => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'warehouse_id'      => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'cash_register_id'  => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'subtotal'          => ['type' => 'DECIMAL', 'constraint' => '18,2', 'default' => 0.00, 'null' => false],
            'discount'          => ['type' => 'DECIMAL', 'constraint' => '18,2', 'default' => 0.00, 'null' => false],
            'tax'               => ['type' => 'DECIMAL', 'constraint' => '18,2', 'default' => 0.00, 'null' => false],
            'total'             => ['type' => 'DECIMAL', 'constraint' => '18,2', 'default' => 0.00, 'null' => false],
            'payment_status'    => ['type' => 'ENUM("paid","credit","partial")', 'default' => 'credit', 'null' => false],
            'status'            => ['type' => 'ENUM("received","cancelled")', 'default' => 'received', 'null' => false],
            'notes'             => ['type' => 'TEXT', 'null' => true],
            'created_at'        => ['type' => 'DATETIME', 'null' => true],
            'updated_at'        => ['type' => 'DATETIME', 'null' => true],
            'deleted_at'        => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey('status');
        $this->forge->addKey('created_at');
        $this->forge->addKey(['supplier_id', 'warehouse_id'], false, 'purchase_supplier_warehouse_idx');
        $this->forge->addForeignKey('purchase_order_id', 'purchase_orders', 'id', 'SET NULL', 'CASCADE');
        $this->forge->addForeignKey('supplier_id', 'suppliers', 'id', 'RESTRICT', 'CASCADE');
        $this->forge->addForeignKey('user_id', 'users', 'id', 'RESTRICT', 'CASCADE');
        $this->forge->addForeignKey('warehouse_id', 'warehouses', 'id', 'RESTRICT', 'CASCADE');
        $this->forge->addForeignKey('cash_register_id', 'cash_registers', 'id', 'SET NULL', 'CASCADE');
        $this->forge->createTable('purchases', true);
    }

    public function down()
    {
        $this->forge->dropTable('purchases');
    }
}