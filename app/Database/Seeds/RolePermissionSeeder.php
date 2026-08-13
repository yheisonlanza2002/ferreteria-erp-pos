<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;
use CodeIgniter\CLI\CLI;

class RolePermissionSeeder extends Seeder
{
    public function run(): void
    {
        $now = date('Y-m-d H:i:s');

        $permissions = [
            'dashboard'     => ['view'],
            'pos'           => ['access', 'charge', 'annul'],
            'sales'         => ['view', 'create', 'annul'],
            'returns'       => ['view', 'create'],
            'quotes'        => ['view', 'create', 'approve'],
            'products'      => ['view', 'create', 'edit', 'delete', 'adjust_price'],
            'categories'    => ['view', 'create', 'edit', 'delete'],
            'brands'        => ['view', 'create', 'edit', 'delete'],
            'units'         => ['view', 'create', 'edit', 'delete'],
            'inventory'     => ['view', 'create', 'edit', 'adjust', 'transfer'],
            'warehouses'    => ['view', 'create', 'edit', 'delete'],
            'purchases'     => ['view', 'create', 'edit', 'receive', 'annul'],
            'purchase_orders' => ['view', 'create', 'edit', 'approve', 'delete'],
            'suppliers'     => ['view', 'create', 'edit', 'delete', 'pay'],
            'customers'     => ['view', 'create', 'edit', 'delete', 'pay'],
            'cash'          => ['open', 'view', 'close', 'move'],
            'expenses'      => ['view', 'create', 'edit', 'delete'],
            'reports'       => ['view', 'sales', 'purchases', 'inventory', 'profit', 'customers', 'cash'],
'settings'      => ['view', 'edit'],
            'audit'         => ['view'],
            'backups'       => ['create', 'restore'],
            'users'         => ['view', 'create', 'edit', 'delete'],
            'roles'         => ['view', 'create', 'edit', 'assign'],
        ];

        $permIds = [];
        foreach ($permissions as $module => $actions) {
            foreach ($actions as $action) {
                $slug = $module . '.' . $action;

                $exists = $this->db->table('permissions')->where('slug', $slug)->get()->getRowArray();
                if ($exists) {
                    $permIds[$slug] = (int) $exists['id'];
                    continue;
                }

                $this->db->table('permissions')->insert([
                    'module'      => $module,
                    'action'      => $action,
                    'slug'        => $slug,
                    'description' => "Permiso {$module} {$action}",
                    'created_at'  => $now,
                    'updated_at'  => $now,
                ]);
                $permIds[$slug] = (int) $this->db->insertID();
            }
        }

        $allSlugs = array_keys($permIds);

        $roles = [
            'Administrador' => ['description' => 'Acceso total al sistema', 'permissions' => $allSlugs],
            'Vendedor'      => ['description' => 'Ventas, POS y clientes', 'permissions' => [
                'dashboard.view',
                'pos.access', 'pos.charge',
                'sales.view', 'sales.create',
                'returns.view', 'returns.create',
                'quotes.view', 'quotes.create',
                'customers.view', 'customers.create', 'customers.edit',
                'reports.view', 'reports.sales',
            ]],
            'Cajero'        => ['description' => 'Maneja la caja y registra ventas', 'permissions' => [
                'dashboard.view',
                'pos.access', 'pos.charge',
                'sales.view', 'sales.create',
                'customers.view',
                'cash.open', 'cash.view', 'cash.move', 'cash.close',
                'reports.view', 'reports.cash', 'reports.sales',
            ]],
            'Bodeguero'     => ['description' => 'Inventario, productos y recepciones', 'permissions' => [
                'dashboard.view',
                'products.view', 'products.create', 'products.edit',
                'categories.view', 'categories.create', 'categories.edit',
                'brands.view', 'brands.create', 'brands.edit',
                'units.view', 'units.create', 'units.edit',
                'inventory.view', 'inventory.create', 'inventory.edit', 'inventory.adjust', 'inventory.transfer',
                'warehouses.view',
                'purchases.view', 'purchases.create', 'purchases.receive',
                'returns.view', 'returns.create',
                'reports.view', 'reports.inventory',
            ]],
            'Comprador'     => ['description' => 'Compras, órdenes y proveedores', 'permissions' => [
                'dashboard.view',
                'products.view',
                'inventory.view',
                'suppliers.view', 'suppliers.create', 'suppliers.edit', 'suppliers.pay',
                'purchase_orders.view', 'purchase_orders.create', 'purchase_orders.edit', 'purchase_orders.approve',
                'purchases.view', 'purchases.create', 'purchases.receive', 'purchases.annul',
                'reports.view', 'reports.purchases',
            ]],
        ];

        $roleIds = [];
        foreach ($roles as $roleName => $role) {
            $existingRole = $this->db->table('roles')->where('name', $roleName)->get()->getRowArray();
            if ($existingRole) {
                $roleId = (int) $existingRole['id'];
            } else {
                $this->db->table('roles')->insert([
                    'name'        => $roleName,
                    'description' => $role['description'],
                    'is_system'   => 1,
                    'is_active'   => 1,
                    'created_at'  => $now,
                    'updated_at'  => $now,
                ]);
                $roleId = (int) $this->db->insertID();
            }

            $roleIds[$roleName] = $roleId;

            // Reemplazar permisos: eliminar existentes y volver a insertar las deseadas
            $this->db->table('role_permissions')->where('role_id', $roleId)->delete();
            foreach ($role['permissions'] as $slug) {
                if (! isset($permIds[$slug])) {
                    continue;
                }
                $this->db->table('role_permissions')->insert([
                    'role_id'       => $roleId,
                    'permission_id' => $permIds[$slug],
                ]);
            }
        }

        CLI::write('   -> Roles y permisos insertados.', 'green');
    }
}
