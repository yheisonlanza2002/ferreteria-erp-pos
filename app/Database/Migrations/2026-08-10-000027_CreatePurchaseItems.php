<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreatePurchaseItems extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id'            => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'purchase_id'   => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'product_id'    => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'unit_id'       => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'quantity'      => ['type' => 'DECIMAL', 'constraint' => '16,4'],
            'base_quantity' => ['type' => 'DECIMAL', 'constraint' => '16,4'],
            'unit_price'    => ['type' => 'DECIMAL', 'constraint' => '18,4'],
            'subtotal'      => ['type' => 'DECIMAL', 'constraint' => '18,4'],
            'created_at'    => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey('purchase_id');
        $this->forge->addForeignKey('purchase_id', 'purchases', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('product_id', 'products', 'id', 'RESTRICT', 'CASCADE');
        $this->forge->addForeignKey('unit_id', 'units', 'id', 'RESTRICT', 'CASCADE');
        $this->forge->createTable('purchase_items', true);
    }

    public function down()
    {
        $this->forge->dropTable('purchase_items');
    }
}