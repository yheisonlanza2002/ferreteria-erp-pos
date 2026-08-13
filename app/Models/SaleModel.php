<?php

namespace App\Models;

class SaleModel extends BaseModel
{
    protected $table        = 'sales';
    protected $primaryKey   = 'id';
    protected $allowedFields = [
        'invoice_number', 'customer_id', 'user_id', 'cash_register_id',
        'subtotal', 'discount', 'tax', 'total', 'cost_total',
        'payment_status', 'status', 'cancelled_by', 'cancelled_at', 'notes',
    ];

    public function paginateWithRelations(int $perPage = 15, array $filters = []): array
    {
        $this->select('sales.*, c.name AS cliente, u.name AS vendedor')
            ->join('customers c', 'c.id = sales.customer_id', 'left')
            ->join('users u', 'u.id = sales.user_id', 'left');

        if (! empty($filters['q'])) {
            $this->like('sales.invoice_number', $filters['q']);
        }

        if (! empty($filters['status'])) {
            $this->where('sales.status', $filters['status']);
        }

        if (! empty($filters['payment_status'])) {
            $this->where('sales.payment_status', $filters['payment_status']);
        }

        if (! empty($filters['from'])) {
            $this->where('DATE(sales.created_at) >=', $filters['from']);
        }

        if (! empty($filters['to'])) {
            $this->where('DATE(sales.created_at) <=', $filters['to']);
        }

        return $this->orderBy('sales.id', 'DESC')->paginate($perPage);
    }

    public function withData(int $id): ?array
    {
        $sale = $this->select('sales.*, c.name AS cliente, c.document_type, c.document_number, u.name AS vendedor')
            ->join('customers c', 'c.id = sales.customer_id', 'left')
            ->join('users u', 'u.id = sales.user_id', 'left')
            ->where('sales.id', $id)
            ->first();

        if ($sale === null) {
            return null;
        }

        $sale['items']    = (new SaleItemModel())->forSale($id);
        $sale['payments'] = (new SalePaymentModel())->forSale($id);

        return $sale;
    }

    public function profitByRange(string $from, string $to): float
    {
        $row = $this->db->table('sales')
            ->select('COALESCE(SUM(total - cost_total),0) AS profit')
            ->where('status', 'completed')
            ->where('created_at >=', $from . ' 00:00:00')
            ->where('created_at <=', $to . ' 23:59:59')
            ->get()
            ->getRowArray();

        return (float) $row['profit'];
    }
}