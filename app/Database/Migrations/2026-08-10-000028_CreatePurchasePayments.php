<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreatePurchasePayments extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id'                => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'purchase_id'       => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'payment_method_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'amount'            => ['type' => 'DECIMAL', 'constraint' => '18,2'],
            'reference'         => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
            'user_id'           => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'created_at'        => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey('purchase_id');
        $this->forge->addForeignKey('purchase_id', 'purchases', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('payment_method_id', 'payment_methods', 'id', 'RESTRICT', 'CASCADE');
        $this->forge->addForeignKey('user_id', 'users', 'id', 'RESTRICT', 'CASCADE');
        $this->forge->createTable('purchase_payments', true);
    }

    public function down()
    {
        $this->forge->dropTable('purchase_payments');
    }
}