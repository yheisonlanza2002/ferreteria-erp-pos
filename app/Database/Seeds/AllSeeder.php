<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

class AllSeeder extends Seeder
{
    public function run(): void
    {
        $this->call('App\Database\Seeds\RolePermissionSeeder');
        $this->call('App\Database\Seeds\UserSeeder');
        $this->call('App\Database\Seeds\UnitSeeder');
        $this->call('App\Database\Seeds\TaxSeeder');
        $this->call('App\Database\Seeds\PaymentMethodSeeder');
        $this->call('App\Database\Seeds\WarehouseSeeder');
        $this->call('App\Database\Seeds\EnterpriseSeeder');
        $this->call('App\Database\Seeds\ConfigSeeder');
    }
}