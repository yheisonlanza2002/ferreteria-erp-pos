# Base de Datos — Sistema ERP/POS Ferretería

Esquema de **36 tablas** en MySQL (`ferreteria`, cotejamiento `utf8mb4_general_ci`),
creadas con migraciones de CodeIgniter 4. Se aplican con `php spark migrate`.

---

## 1. Núcleo / Seguridad

| Tabla | Propósito | Campos relevantes / Notas |
|---|---|---|
| `roles` | Roles de usuario | `name` único, `is_system`, `is_active` |
| `permissions` | Permisos | `module`, `action`, `slug` único (`modulo.accion`) |
| `role_permissions` | Permisos por rol | UNIQUE(`role_id`,`permission_id`) |
| `users` | Usuarios del sistema | `role_id` → roles, `email`/`username` únicos, password hash |
| `audit_logs` | Auditoría | `user_id`, `action`, `module`, `entity`, `old_data`/`new_data` (JSON) |

**Roles sembrados:** Administrador, Vendedor, Cajero, Bodeguero, Comprador.
**Definición de permisos (módulos):** dashboard, pos, sales, returns, products, categories,
brands, units, inventory, warehouses, purchases, purchase_orders, suppliers, customers,
cash, reports, settings, audit, backups.

---

## 2. Configuración / Empresa

| Tabla | Propósito | Notas |
|---|---|---|
| `enterprises` | Datos de la empresa | NIT, dirección, moneda (COP), régimen, resolución |
| `settings` | Parámetros clave/valor | `group`, `key` (único), `value` |
| `document_series` | Numeraciones | `type`, `prefix` (FAC-), `next_number`; serie única por tipo+prefijo |
| `taxes` | Impuestos | `rate` (19, 5, 0) |

---

## 3. Catálogo e Inventario

| Tabla | Propósito | Notas |
|---|---|---|
| `categories` | Categorías (jerárquicas) | `parent_id` auto-referencia |
| `brands` | Marcas | |
| `units` | Unidades de medida | `type`: unidad/longitud/masa/volumen/area/empaque; `base_unit_id` auto-ref + `factor` para conversión global |
| `products` | Productos | `code` único, `barcode`, `category_id`, `brand_id`, **`base_unit_id`**, `tax_id`, precios, `min/max_stock`, `type` product|service |
| `product_units` | **Presentaciones por producto** | `factor` (unidades base por 1 presentación), precios por presentación, `is_default` |
| `warehouses` | Bodegas | `code` único, `is_main` |
| `product_stock` | Existencias por bodega | UNIQUE(`product_id`,`warehouse_id`), `quantity` en **unidades base** |
| `inventory_movements` | Kardex | `movement_type`: entrada_compra, salida_venta, ajuste, entrada/salida, entrada/salida_devolucion, transferencia_*, ajuste_inicial; `reference_type`/`reference_id`, `user_id` |

### Lógica de unidades y conversiones (la clave de la ferretería)

```
products.base_unit_id ──► units (ej.: METRO, LITRO, KG, UND)
product_units ──► (producto, unidad presentación, factor, precio)
product_stock.quantity  ==> SIEMPRE en unidades base
```

Ejemplo **Cable THW #12** (sembrado):
- base_unit_id = Metro (M).
- Presentaciones: `M factor=1 precio 3.500` (default) y `RLL factor=100 precio 320.000`.
- Stock sembrado = **250** (metros).
  - Venta de 7 m  → `sale_items.base_quantity = 7` → kardex −7 → stock 243.
  - Venta de 1 rollo → `base_quantity = 100` → kardex −100.

`units` además permite conversión global (LB→KG via `base_unit_id`/`factor`), útil para
reportes y para productos sin presentaciones personalizadas.

---

## 4. Ventas / POS

| Tabla | Propósito | Notas |
|---|---|---|
| `sales` | Cabecera de venta | `invoice_number` único, `customer_id` (nullable), `user_id`, `cash_register_id`, `subtotal/discount/tax/total`, `cost_total` (para utilidad), `payment_status` paid\|credit\|partial, `status` completed\|cancelled |
| `sale_items` | Detalle de venta | `product_id`, `unit_id` (cómo se vendió), `warehouse_id`, `quantity`, **`base_quantity`** (lo que sale de stock), `unit_price`, `cost_price`, descuento/impuesto, subtotal |
| `sale_payments` | Pagos de la venta | `payment_method_id`, `amount`, `reference` (Nº transferencia), `user_id` |
| `customer_payments` | Abonos a cuentas de clientes | `customer_account_id` / `customer_id`, `sale_id`, monto, referencia |
| `returns` + `return_items` | Devoluciones | `type` sale\|purchase; referencia a `sale_id` o `purchase_id`; reingresa/re-saca stock |

### Flujo de una venta (relación completa)

```
VENTA (sales, invoice_number = FAC-0001)
  └─► sale_items (producto + unidad + base_quantity)
         └─► product_stock  (-base_quantity)
         └─► inventory_movements (salida_venta, user, fecha)
  └─► sale_payments (efectivo/tarjeta/…)
         └─► cash_movements (ingreso) si caja abierta
  └─► customer_accounts (+balance) si es crédito
  └─► sales.cost_total para utilidad = total − cost_total
```

Al **anular** se revierte todo en una transacción: stock + kardex + pagos + caja.

---

## 5. Compras

| Tabla | Propósito | Notas |
|---|---|---|
| `suppliers` | Proveedores | `company_name`, contacto, saldo, límite |
| `supplier_accounts` | Cuenta por proveedor | UNIQUE(`supplier_id`), bal. actual |
| `purchase_orders` | Órdenes de compra | `order_number` único, estado pending/approved/received/cancelled |
| `purchase_order_items` | Detalle de OC | igual patrón base_quantity |
| `purchases` | Factura/recepción | `invoice_number` (Nº proveedor, opcional), `purchase_order_id`, `warehouse_id`, `payment_status`, `status` received/cancelled |
| `purchase_items` | Detalle de compra | entrada de stock con `movement_type=entrada_compra` |
| `purchase_payments` | Pagos a proveedores | abono a `supplier_accounts` |
| `supplier_payments` | Registro de pagos | referencia a compra y método |

---

## 6. Caja y Finanzas

| Tabla | Propósito | Notas |
|---|---|---|
| `cash_registers` | Caja abierta/cerrada | `user_id`, `warehouse_id`, `initial_amount`, apertura/cierre, `expected_amount` vs `real_amount` y `difference` (arqueo), `status` open/closed |
| `cash_movements` | Ingresos/egresos de caja | `type` ingreso\|egreso, `concept`, `amount`, `reference_type/id` (sale, purchase…) |
| `payment_methods` | Métodos de pago | `code` único: EFECTIVO, TARJETA, TRANSFERENCIA, CREDITO, MIXTO; `is_credit` |

---

## 7. Relaciones principales (visión general)

```
users ──┬─► roles ──► role_permissions ──► permissions
        └─► cash_registers ──► cash_movements

units ◄─ products.base_unit_id
products ◄─ product_units (presentaciones)
products ◄─ product_stock (bodega, cantidad base)

sales ◄─ sale_items ─► products / units / warehouses
sales ◄─ sale_payments ─► payment_methods
sales ◄─ returns (devolución de cliente)
customers ◄─ customer_accounts ◄─ customer_payments (abonos)

purchases ◄─ purchase_items ◄─ products
purchases ◄─ purchase_orders
purchases ◄─ purchase_payments ─► payment_methods
suppliers ◄─ supplier_accounts ◄─ supplier_payments

inventory_movements ─► products / warehouses / users  (kardex)
document_series  ⇒ numeración de invoices/O.C./devoluciones
audit_logs       ⇒ traza create/update/delete
```

---

## 8. Seeders (datos iniciales)

| Seeder | Contenido |
|---|---|
| `RolePermissionSeeder` | 5 roles, 71 permisos, 139 asignaciones |
| `UserSeeder` | Usuario `admin`/`admin123` (hash bcrypt). Los demás usuarios se crean en el sistema |
| `UnitSeeder` | 18 unidades + empaques (UND, M, KG, GL, CJA, BTO, RLL…) |
| `EnterpriseSeeder` | Empresa con nombre ficticio (Mi Ferretería), se cambia al abrir el sistema |
| `PaymentMethodSeeder` | Efectivo, Tarjeta, Transferencia, Crédito, Mixto |
| `TaxSeeder` | IVA 19 %, IVA 5 %, Exento |
| `WarehouseSeeder` | Bodega Principal (BOD-001) |
| `ConfigSeeder` | 15 settings + series de numeración (FAC-, OC-, CXP-, DEV-, COT-, CAJA-) |
| `AllSeeder` | Ejecuta los 8 seeders base en orden |

> Clientes, proveedores, categorías, marcas, productos y categorías de gasto **no se siembran**:
> se crean desde cada módulo del sistema (antes se traían datos demo con `BusinessPartnerSeeder`,
> `CatalogSeeder` y `ExpenseCategorySeeder`).

---

## 9. Notas técnicas

- **Soft deletes:** `users`, `roles`, `products`, `categories`, `customers`, `suppliers`,
  `warehouses`, `purchases` (campo `deleted_at`).
- **Decimales:** cantidades/stocks `DECIMAL(16,4)` y precios `DECIMAL(18,4)` para soportar
  fracciones (500 g, 1/2 m…).
- **Integridad:** FKs con CASCADE al borrar hijos y RESTRICT/SET NULL en referencias maestras.
- **Auditoría:** se recomienda centralizarla en `AuditService` antes de insertar/actualizar.