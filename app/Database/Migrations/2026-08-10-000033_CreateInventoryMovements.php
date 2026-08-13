<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateInventoryMovements extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id'              => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'product_id'      => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'warehouse_id'    => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'user_id'         => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'movement_type'   => ['type' => 'ENUM("entrada_compra","salida_venta","ajuste","entrada","salida","entrada_devolucion","salida_devolucion","transferencia_entrada","transferencia_salida","ajuste_inicial")', 'default' => 'entrada', 'null' => false],
            'quantity'        => ['type' => 'DECIMAL', 'constraint' => '16,4'],
            'unit_cost'       => ['type' => 'DECIMAL', 'constraint' => '18,4', 'default' => 0.0000, 'null' => false],
            'reference_type'  => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
            'reference_id'    => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'note'            => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'created_at'      => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey('product_id');
        $this->forge->addKey('warehouse_id');
        $this->forge->addKey('movement_type');
        $this->forge->addKey('created_at');
        $this->forge->addForeignKey('product_id', 'products', 'id', 'RESTRICT', 'CASCADE');
        $this->forge->addForeignKey('warehouse_id', 'warehouses', 'id', 'RESTRICT', 'CASCADE');
        $this->forge->addForeignKey('user_id', 'users', 'id', 'SET NULL', 'CASCADE');
        $this->forge->createTable('inventory_movements', true);
    }

    public function down()
    {
        $this->forge->dropTable('inventory_movements');
    }
}