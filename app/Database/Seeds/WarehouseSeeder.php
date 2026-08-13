<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;
use CodeIgniter\CLI\CLI;

class WarehouseSeeder extends Seeder
{
    public function run(): void
    {
        $now = date('Y-m-d H:i:s');

        $this->db->table('warehouses')->insert([
            'name'       => 'Bodega Principal',
            'code'       => 'BOD-001',
            'address'    => 'Calle 10 # 12-45',
            'phone'      => '(601) 555-1234',
            'is_main'    => 1,
            'is_active'  => 1,
            'notes'      => 'Bodega principal del punto de venta',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        CLI::write('   -> Bodega principal insertada.', 'green');
    }
}
