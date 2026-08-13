<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;
use CodeIgniter\CLI\CLI;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $now   = date('Y-m-d H:i:s');
        $roles = $this->db->table('roles')->select('id, name')->get()->getResultArray();
        $role  = [];
        foreach ($roles as $r) {
            $role[$r['name']] = (int) $r['id'];
        }

        $this->db->table('users')->insert([
            'role_id'    => $role['Administrador'] ?? null,
            'name'       => 'Administrador',
            'email'      => 'admin@ferreteria.test',
            'username'   => 'admin',
            'password'   => password_hash('admin123', PASSWORD_DEFAULT),
            'phone'      => null,
            'image'      => null,
            'is_active'  => 1,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        CLI::write('   -> Usuario administrador insertado (admin / admin123).', 'green');
    }
}