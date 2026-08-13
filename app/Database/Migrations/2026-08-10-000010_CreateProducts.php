<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateProducts extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id'             => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'code'           => ['type' => 'VARCHAR', 'constraint' => 50],
            'barcode'        => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
            'name'           => ['type' => 'VARCHAR', 'constraint' => 200],
            'description'    => ['type' => 'TEXT', 'null' => true],
            'category_id'    => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'brand_id'       => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'base_unit_id'   => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => false],
            'tax_id'         => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'purchase_price' => ['type' => 'DECIMAL', 'constraint' => '18,4', 'default' => 0.0000, 'null' => false],
            'sale_price'     => ['type' => 'DECIMAL', 'constraint' => '18,4', 'default' => 0.0000, 'null' => false],
            'min_stock'      => ['type' => 'DECIMAL', 'constraint' => '16,4', 'default' => 0.0000, 'null' => false],
            'max_stock'      => ['type' => 'DECIMAL', 'constraint' => '16,4', 'default' => 0.0000, 'null' => false],
            'type'           => ['type' => 'ENUM("product","service")', 'default' => 'product', 'null' => false],
            'image'          => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'is_active'      => ['type' => 'TINYINT', 'constraint' => 1, 'unsigned' => true, 'default' => 1, 'null' => false],
            'created_at'     => ['type' => 'DATETIME', 'null' => true],
            'updated_at'     => ['type' => 'DATETIME', 'null' => true],
            'deleted_at'     => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('code');
        $this->forge->addKey('barcode');
        $this->forge->addKey('name');
        $this->forge->addKey('category_id');
        $this->forge->addKey('brand_id');
        $this->forge->addForeignKey('category_id', 'categories', 'id', 'SET NULL', 'CASCADE');
        $this->forge->addForeignKey('brand_id', 'brands', 'id', 'SET NULL', 'CASCADE');
        $this->forge->addForeignKey('base_unit_id', 'units', 'id', 'RESTRICT', 'CASCADE');
        $this->forge->addForeignKey('tax_id', 'taxes', 'id', 'SET NULL', 'CASCADE');
        $this->forge->createTable('products', true);
    }

    public function down()
    {
        $this->forge->dropTable('products');
    }
}