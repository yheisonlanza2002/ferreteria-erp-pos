<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;
use CodeIgniter\CLI\CLI;

class TaxSeeder extends Seeder
{
    public function run(): void
    {
        $now       = date('Y-m-d H:i:s');
        $taxes     = [
            ['IVA 19%', 19.00],
            ['IVA 5%', 5.00],
            ['Exento', 0.00],
        ];

        foreach ($taxes as [$name, $rate]) {
            $this->db->table('taxes')->insert([
                'name'       => $name,
                'rate'       => $rate,
                'is_active'  => 1,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        CLI::write('   -> Impuestos insertados.', 'green');
    }
}
