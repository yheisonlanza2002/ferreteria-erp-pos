<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;
use CodeIgniter\CLI\CLI;

class EnterpriseSeeder extends Seeder
{
    public function run(): void
    {
        $now = date('Y-m-d H:i:s');

        $this->db->table('enterprises')->insert([
            'name'            => 'Mi Ferretería',
            'document_type'   => 'NIT',
            'document_number' => '900123456-7',
            'address'         => 'Calle 10 # 12-45',
            'phone'           => '(601) 555-1234',
            'email'           => 'contacto@miferreteria.com',
            'city'            => 'Bogotá',
            'country'         => 'Colombia',
            'currency'        => 'COP',
            'tax_regime'      => 'Responsable de IVA',
            'resolution'      => null,
            'logo'            => null,
            'is_active'       => 1,
            'created_at'      => $now,
            'updated_at'      => $now,
        ]);

        CLI::write('   -> Empresa insertada (nombre ficticio; cámbielo al abrir el sistema).', 'green');
    }
}