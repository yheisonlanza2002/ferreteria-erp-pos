<?php

namespace App\Models;

class CashMovementModel extends BaseModel
{
    protected $table        = 'cash_movements';
    protected $primaryKey   = 'id';
    protected $useTimestamps = true;
    protected $createdField  = 'created_at';
    protected $updatedField  = '';
    protected $allowedFields = [
        'cash_register_id', 'user_id', 'type', 'concept', 'amount',
        'reference_type', 'reference_id',
    ];

    /**
     * Movimientos de una caja con el nombre del cajero.
     */
    public function forRegister(int $registerId): array
    {
        return $this->select('cash_movements.*, u.name AS usuario')
            ->join('users u', 'u.id = cash_movements.user_id', 'left')
            ->where('cash_movements.cash_register_id', $registerId)
            ->orderBy('cash_movements.id', 'ASC')
            ->findAll();
    }

    /**
     * Totales [ingreso, egreso] agrupados por caja para un conjunto de ids.
     *
     * @return array<int, array{ingreso: float, egreso: float}>
     */
    public function totalsFor(array $registerIds): array
    {
        $out = [];
        if (empty($registerIds)) {
            return $out;
        }

        $ids = array_map('intval', $registerIds);
        $rows = $this->db->table('cash_movements')
            ->select('cash_register_id')
            ->select('type')
            ->selectSum('amount', 'total')
            ->whereIn('cash_register_id', $ids)
            ->groupBy('cash_register_id, type')
            ->get()
            ->getResultArray();

        foreach ($rows as $row) {
            $rid = (int) $row['cash_register_id'];
            $out[$rid] ??= ['ingreso' => 0.0, 'egreso' => 0.0];
            $out[$rid][$row['type']] = (float) $row['total'];
        }

        return $out;
    }
}