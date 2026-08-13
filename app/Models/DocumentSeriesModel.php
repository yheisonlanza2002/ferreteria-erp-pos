<?php

namespace App\Models;

class DocumentSeriesModel extends BaseModel
{
    protected $table        = 'document_series';
    protected $primaryKey   = 'id';
    protected $allowedFields = ['type', 'name', 'prefix', 'next_number', 'start_number', 'end_number', 'is_active', 'note'];

    /**
     * Devuelve la serie activa para un tipo sin consumir número.
     */
    public function activeFor(string $type): ?array
    {
        return $this->where('type', $type)->where('is_active', 1)->orderBy('id', 'ASC')->first();
    }

    /**
     * Consume el siguiente número de la serie de forma atómica y devuelve
     * el documento completo (p. ej. FAC-0001).
     */
    public function nextFor(string $type): string
    {
        $db = db_connect();
        $db->transStart();

        $series = $db->table($this->table)
            ->where('type', $type)
            ->where('is_active', 1)
            ->orderBy('id', 'ASC')
            ->get(1)
            ->getRowArray();

        if ($series === null) {
            $db->transComplete();

            return strtoupper(substr($type, 0, 3)) . '-' . str_pad((string) 1, 6, '0', STR_PAD_LEFT);
        }

        $number = (int) $series['next_number'];
        $max    = $series['end_number'] !== null ? (int) $series['end_number'] : $number;

        if ($number > $max) {
            $db->transRollback();

            return strtoupper(substr($series['prefix'], 0, 3)) . '-' . str_pad((string) $number, 6, '0', STR_PAD_LEFT);
        }

        $db->table($this->table)
            ->where('id', (int) $series['id'])
            ->set('next_number', 'next_number + 1', false)
            ->update();

        $db->transComplete();

        $padding = max(4, strlen((string) $number) + 1);

        return rtrim($series['prefix'], '-') . '-' . str_pad((string) $number, $padding, '0', STR_PAD_LEFT);
    }
}