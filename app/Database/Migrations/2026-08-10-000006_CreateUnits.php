<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateUnits extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id'           => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'name'         => ['type' => 'VARCHAR', 'constraint' => 100],
            'abbreviation' => ['type' => 'VARCHAR', 'constraint' => 20],
            'type'         => ['type' => 'ENUM("unidad","longitud","masa","volumen","area","empaque")', 'default' => 'unidad', 'null' => false],
            'is_base'      => ['type' => 'TINYINT', 'constraint' => 1, 'unsigned' => true, 'default' => 1, 'null' => false],
            'base_unit_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'factor'       => ['type' => 'DECIMAL', 'constraint' => '18,6', 'default' => 1.000000, 'null' => false],
            'is_active'    => ['type' => 'TINYINT', 'constraint' => 1, 'unsigned' => true, 'default' => 1, 'null' => false],
            'created_at'   => ['type' => 'DATETIME', 'null' => true],
            'updated_at'   => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['name', 'abbreviation'], 'unit_name_abbr_unique');
        $this->forge->addKey('type');
        $this->forge->addForeignKey('base_unit_id', 'units', 'id', 'SET NULL', 'CASCADE');
        $this->forge->createTable('units', true);
    }

    public function down()
    {
        $this->forge->dropTable('units');
    }
}