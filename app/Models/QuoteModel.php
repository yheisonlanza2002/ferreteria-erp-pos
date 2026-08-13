<?php

namespace App\Models;

class QuoteModel extends BaseModel
{
    protected $table        = 'quotes';
    protected $primaryKey   = 'id';
    protected $allowedFields = [
        'code', 'customer_id', 'user_id', 'warehouse_id',
        'subtotal', 'discount', 'tax', 'total',
        'valid_until', 'status', 'notes',
        'approved_by', 'approved_at', 'sale_id',
    ];

    public function paginateWithRelations(int $perPage = 15, array $filters = []): array
    {
        $this->select('quotes.*, c.name AS cliente, u.name AS vendedor')
            ->join('customers c', 'c.id = quotes.customer_id', 'left')
            ->join('users u', 'u.id = quotes.user_id', 'left');

        if (! empty($filters['q'])) {
            $this->like('quotes.code', $filters['q']);
        }

        if (! empty($filters['status'])) {
            $this->where('quotes.status', $filters['status']);
        }

        if (! empty($filters['from'])) {
            $this->where('DATE(quotes.created_at) >=', $filters['from']);
        }

        if (! empty($filters['to'])) {
            $this->where('DATE(quotes.created_at) <=', $filters['to']);
        }

        return $this->orderBy('quotes.id', 'DESC')->paginate($perPage);
    }

    public function withData(int $id): ?array
    {
        $quote = $this->select('quotes.*, c.name AS cliente, c.document_type, c.document_number, c.phone, c.address, u.name AS vendedor')
            ->join('customers c', 'c.id = quotes.customer_id', 'left')
            ->join('users u', 'u.id = quotes.user_id', 'left')
            ->where('quotes.id', $id)
            ->first();

        if ($quote === null) {
            return null;
        }

        $quote['items'] = (new QuoteItemModel())->forQuote($id);

        return $quote;
    }
}