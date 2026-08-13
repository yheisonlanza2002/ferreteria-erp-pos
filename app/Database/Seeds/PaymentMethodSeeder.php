<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;
use CodeIgniter\CLI\CLI;

class PaymentMethodSeeder extends Seeder
{
    public function run(): void
    {
        $now   = date('Y-m-d H:i:s');
        $items = [
            ['Efectivo', 'EFECTIVO', 'Pago en efectivo', 0],
            ['Tarjeta débito/crédito', 'TARJETA', 'Pago con datáfono o POS bancario', 0],
            ['Transferencia bancaria', 'TRANSFERENCIA', 'Transferencia, consignación o Nequi', 0],
            ['Crédito', 'CREDITO', 'Pago a crédito (cuenta del cliente)', 1],
            ['Pagos mixtos', 'MIXTO', 'Combinación de varios métodos de pago', 0],
        ];

        foreach ($items as [$name, $code, $desc, $isCredit]) {
            $this->db->table('payment_methods')->insert([
                'name'        => $name,
                'code'        => $code,
                'description' => $desc,
                'is_credit'   => $isCredit,
                'is_active'   => 1,
                'created_at'  => $now,
                'updated_at'  => $now,
            ]);
        }

        CLI::write('   -> Métodos de pago insertados.', 'green');
    }
}