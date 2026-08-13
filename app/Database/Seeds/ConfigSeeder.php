<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;
use CodeIgniter\CLI\CLI;

class ConfigSeeder extends Seeder
{
    public function run(): void
    {
        $now = date('Y-m-d H:i:s');

        $settings = [
            ['general', 'company_name', 'Mi Ferretería'],
            ['general', 'default_locale', 'es'],
            ['general', 'currency', 'COP'],
            ['general', 'low_stock_alert', '1'],
            ['general', 'low_stock_threshold', '15'],
            ['general', 'enable_credit_sales', '1'],
            ['invoice', 'prefix', 'FAC-'],
            ['invoice', 'next_number', '1'],
            ['invoice', 'show_number_items', '20'],
            ['invoice', 'resolution', ''],
            ['sale', 'default_tax_id', ''],
            ['sale', 'allow_discount', '1'],
            ['sale', 'require_customer', '0'],
            ['sale', 'default_warehouse_id', ''],
            ['backup', 'folder', 'writable/backups'],
        ];

        foreach ($settings as [$group, $key, $value]) {
            $this->db->table('settings')->insert([
                'group'      => $group,
                'key'        => $key,
                'value'      => $value,
                'is_active'  => 1,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        $series = [
            ['invoice', 'Facturación de venta', 'FAC-', 1, 1, null],
            ['purchase_order', 'Órdenes de compra', 'OC-', 1, 1, null],
            ['purchase', 'Facturas de compra', 'CXP-', 1, 1, null],
            ['return', 'Devoluciones', 'DEV-', 1, 1, null],
            ['quote', 'Cotizaciones', 'COT-', 1, 1, null],
            ['other', 'Caja / arqueos', 'CAJA-', 1, 1, null],
        ];

        foreach ($series as [$type, $name, $prefix, $next, $start, $end]) {
            $this->db->table('document_series')->insert([
                'type'         => $type,
                'name'         => $name,
                'prefix'       => $prefix,
                'next_number'  => $next,
                'start_number' => $start,
                'end_number'   => $end,
                'is_active'    => 1,
                'note'         => null,
                'created_at'   => $now,
                'updated_at'   => $now,
            ]);
        }

        CLI::write('   -> Configuración y numeraciones insertadas.', 'green');
    }
}