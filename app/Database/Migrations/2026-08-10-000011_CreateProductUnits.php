<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateProductUnits extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id'             => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'product_id'     => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'unit_id'        => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'factor'         => ['type' => 'DECIMAL', 'constraint' => '18,6', 'default' => 1.000000, 'null' => false],
            'sale_price'     => ['type' => 'DECIMAL', 'constraint' => '18,4', 'default' => 0.0000, 'null' => false],
            'purchase_price' => ['type' => 'DECIMAL', 'constraint' => '18,4', 'default' => 0.0000, 'null' => false],
            'barcode'        => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
            'is_default'     => ['type' => 'TINYINT', 'constraint' => 1, 'unsigned' => true, 'default' => 0, 'null' => false],
            'created_at'     => ['type' => 'DATETIME', 'null' => true],
            'updated_at'     => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['product_id', 'unit_id'], 'product_unit_unique');
        $this->forge->addForeignKey('product_id', 'products', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('unit_id', 'units', 'id', 'RESTRICT', 'CASCADE');
        $this->forge->createTable('product_units', true);
    }

    public function down()
    {
        $this->forge->dropTable('product_units');
    }
}