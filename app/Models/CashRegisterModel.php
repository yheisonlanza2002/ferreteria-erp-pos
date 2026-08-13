<?php

namespace App\Models;

class CashRegisterModel extends BaseModel
{
    protected $table        = 'cash_registers';
    protected $primaryKey   = 'id';
    protected $allowedFields = [
        'user_id', 'warehouse_id', 'initial_amount', 'opening_date', 'closing_date',
        'expected_amount', 'real_amount', 'difference', 'status', 'note',
    ];

    /**
     * Caja abierta del usuario (o null si no tiene).
     */
    public function openFor(int $userId): ?array
    {
        return $this->where('user_id', $userId)->where('status', 'open')->first();
    }

    /**
     * Devuelve la caja abierta del usuario o la crea automáticamente.
     */
    public function getOrOpen(int $userId, ?int $warehouseId = null): ?array
    {
        $open = $this->where('user_id', $userId)->where('status', 'open')->first();
        if ($open !== null) {
            return $open;
        }

        $id = (int) $this->insert([
            'user_id'        => $userId,
            'warehouse_id'   => $warehouseId,
            'initial_amount' => 0,
            'opening_date'   => date('Y-m-d H:i:s'),
            'expected_amount' => 0,
            'real_amount'    => 0,
            'difference'     => 0,
            'status'         => 'open',
        ]);

        return $this->find($id);
    }

    /**
     * Registra un movimiento de caja (ingreso/egreso) ligado a una caja abierta.
     */
    public function addMovement(int $registerId, int $userId, string $type, string $concept, float $amount, ?string $refType = null, ?int $refId = null): void
    {
        $this->db->table('cash_movements')->insert([
            'cash_register_id' => $registerId,
            'user_id'          => $userId,
            'type'             => $type === 'egreso' ? 'egreso' : 'ingreso',
            'concept'          => mb_substr((string) $concept, 0, 255),
            'amount'           => abs($amount),
            'reference_type'   => $refType,
            'reference_id'     => $refId,
            'created_at'       => date('Y-m-d H:i:s'),
        ]);
    }

    /**
     * Listado paginado de cajas con cajero y bodega.
     */
    public function paginateWithRelations(int $perPage = 15, array $filters = []): array
    {
        $this->select('cash_registers.*, u.name AS cajero, w.name AS bodega')
            ->join('users u', 'u.id = cash_registers.user_id', 'left')
            ->join('warehouses w', 'w.id = cash_registers.warehouse_id', 'left');

        if (! empty($filters['status'])) {
            $this->where('cash_registers.status', $filters['status']);
        }

        if (! empty($filters['from'])) {
            $this->where('DATE(cash_registers.opening_date) >=', $filters['from']);
        }

        if (! empty($filters['to'])) {
            $this->where('DATE(cash_registers.opening_date) <=', $filters['to']);
        }

        return $this->orderBy('cash_registers.id', 'DESC')->paginate($perPage);
    }

    /**
     * Caja con cajero, bodega, movimientos y totales calculados.
     */
    public function withData(int $id): ?array
    {
        $register = $this->select('cash_registers.*, u.name AS cajero, w.name AS bodega')
            ->join('users u', 'u.id = cash_registers.user_id', 'left')
            ->join('warehouses w', 'w.id = cash_registers.warehouse_id', 'left')
            ->where('cash_registers.id', $id)
            ->first();

        if ($register === null) {
            return null;
        }

        $movementModel  = new CashMovementModel();
        $totals         = $movementModel->totalsFor([$id]);
        $register['totals'] = [
            'ingreso' => (float) ($totals[$id]['ingreso'] ?? 0),
            'egreso'  => (float) ($totals[$id]['egreso'] ?? 0),
        ];
        $register['expected'] = $this->expectedFor($register);
        $register['movements'] = $movementModel->forRegister($id);

        return $register;
    }

    /**
     * Efectivo que debería haber en caja: inicial + ingresos − egresos.
     */
    public function expectedFor(array $register): float
    {
        $totals = $register['totals'] ?? [
            'ingreso' => 0.0,
            'egreso'  => 0.0,
        ];

        return (float) $register['initial_amount']
            + (float) ($totals['ingreso'] ?? 0)
            - (float) ($totals['egreso'] ?? 0);
    }
}