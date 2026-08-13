<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateSaleItems extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id'            => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'sale_id'       => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'product_id'    => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'unit_id'       => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'warehouse_id'  => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'quantity'      => ['type' => 'DECIMAL', 'constraint' => '16,4'],
            'base_quantity' => ['type' => 'DECIMAL', 'constraint' => '16,4'],
            'unit_price'    => ['type' => 'DECIMAL', 'constraint' => '18,4'],
            'cost_price'    => ['type' => 'DECIMAL', 'constraint' => '18,4', 'default' => 0.0000, 'null' => false],
            'discount'      => ['type' => 'DECIMAL', 'constraint' => '18,4', 'default' => 0.0000, 'null' => false],
            'tax'           => ['type' => 'DECIMAL', 'constraint' => '18,4', 'default' => 0.0000, 'null' => false],
            'subtotal'      => ['type' => 'DECIMAL', 'constraint' => '18,4'],
            'created_at'    => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey('sale_id');
        $this->forge->addForeignKey('sale_id', 'sales', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('product_id', 'products', 'id', 'RESTRICT', 'CASCADE');
        $this->forge->addForeignKey('unit_id', 'units', 'id', 'RESTRICT', 'CASCADE');
        $this->forge->addForeignKey('warehouse_id', 'warehouses', 'id', 'SET NULL', 'CASCADE');
        $this->forge->createTable('sale_items', true);
    }

    public function down()
    {
        $this->forge->dropTable('sale_items');
    }
}