<?php

namespace App\Models;

class ExpenseModel extends BaseModel
{
    protected $table        = 'expenses';
    protected $primaryKey   = 'id';
    protected $allowedFields = [
        'category_id', 'user_id', 'supplier_id', 'description',
        'amount', 'expense_date', 'note', 'cash_movement_id',
    ];

    /**
     * Listado paginado de gastos con categoría, usuario y proveedor.
     */
    public function paginateWithRelations(int $perPage = 15, array $filters = []): array
    {
        $this->select('expenses.*, c.name AS categoria, u.name AS usuario, s.company_name AS proveedor')
            ->join('expense_categories c', 'c.id = expenses.category_id', 'left')
            ->join('users u', 'u.id = expenses.user_id', 'left')
            ->join('suppliers s', 's.id = expenses.supplier_id', 'left');

        if (! empty($filters['category_id'])) {
            $this->where('expenses.category_id', (int) $filters['category_id']);
        }

        if (! empty($filters['from'])) {
            $this->where('expenses.expense_date >=', $filters['from']);
        }

        if (! empty($filters['to'])) {
            $this->where('expenses.expense_date <=', $filters['to']);
        }

        return $this->orderBy('expenses.expense_date', 'DESC')
            ->orderBy('expenses.id', 'DESC')
            ->paginate($perPage);
    }

    /**
     * Suma de montos para un conjunto de gastos (agrupado por categoría).
     *
     * @return array<string, float>
     */
    public function totalsFor(array $ids): array
    {
        $out = ['total' => 0.0];
        if (empty($ids)) {
            return $out;
        }

        $ids = array_map('intval', $ids);
        $rows = $this->db->table('expenses')
            ->select('category_id')
            ->selectSum('amount', 'total')
            ->whereIn('id', $ids)
            ->groupBy('category_id')
            ->get()
            ->getResultArray();

        foreach ($rows as $row) {
            $out['total'] += (float) $row['total'];
        }

        return $out;
    }

    /**
     * Suma total de gastos del mes actual.
     */
    public function monthTotal(?int $categoryId = null): float
    {
        $this->selectSum('amount', 'total')
            ->where('expense_date >=', date('Y-m-01'))
            ->where('expense_date <=', date('Y-m-t'));

        if ($categoryId !== null) {
            $this->where('category_id', $categoryId);
        }

        $row = $this->get()->getRowArray();

        return (float) ($row['total'] ?? 0);
    }
}