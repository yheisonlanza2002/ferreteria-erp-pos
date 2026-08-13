<?php

namespace App\Models;

class SettingModel extends BaseModel
{
    protected $table        = 'settings';
    protected $primaryKey   = 'id';
    protected $allowedFields = ['group', 'key', 'value', 'is_active'];

    public function allAsKeyValue(): array
    {
        $out = [];
        foreach ($this->findAll() as $row) {
            $out[$row['key']] = $row['value'];
        }

        return $out;
    }

    public function setValue(string $key, string $value): void
    {
        $existing = $this->where('key', $key)->first();
        if ($existing) {
            $this->update($existing['id'], ['value' => $value]);
        } else {
            $this->insert([
                'group'     => 'general',
                'key'       => $key,
                'value'     => $value,
                'is_active' => 1,
            ]);
        }
    }
}