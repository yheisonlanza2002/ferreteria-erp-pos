<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;
use CodeIgniter\CLI\CLI;

class UnitSeeder extends Seeder
{
    public function run(): void
    {
        $now = date('Y-m-d H:i:s');

        $und = $this->insertUnit('Unidad', 'UND', 'unidad', true, null, 1, $now);
        $this->insertUnit('Docena', 'DOC', 'unidad', false, $und, 12, $now);
        $this->insertUnit('Par', 'PAR', 'unidad', false, $und, 2, $now);

        $metro = $this->insertUnit('Metro', 'M', 'longitud', true, null, 1, $now);
        $this->insertUnit('Centímetro', 'CM', 'longitud', false, $metro, 0.01, $now);
        $this->insertUnit('Milímetro', 'MM', 'longitud', false, $metro, 0.001, $now);
        $this->insertUnit('Kilómetro', 'KM', 'longitud', false, $metro, 1000, $now);
        $this->insertUnit('Pulgada', 'PG', 'longitud', false, $metro, 0.0254, $now);

        $kg = $this->insertUnit('Kilogramo', 'KG', 'masa', true, null, 1, $now);
        $this->insertUnit('Gramo', 'G', 'masa', false, $kg, 0.001, $now);
        $this->insertUnit('Libra', 'LB', 'masa', false, $kg, 0.45359237, $now);
        $this->insertUnit('Tonelada', 'TON', 'masa', false, $kg, 1000, $now);

        $litro = $this->insertUnit('Litro', 'LT', 'volumen', true, null, 1, $now);
        $this->insertUnit('Mililitro', 'ML', 'volumen', false, $litro, 0.001, $now);
        $this->insertUnit('Galón', 'GL', 'volumen', false, $litro, 3.78541, $now);

        $m2 = $this->insertUnit('Metro cuadrado', 'M2', 'area', true, null, 1, $now);
        $this->insertUnit('Centímetro cuadrado', 'CM2', 'area', false, $m2, 0.0001, $now);

        // Empaques: el factor real lo define cada producto en product_units
        $this->insertUnit('Caja', 'CJA', 'empaque', true, null, 1, $now);
        $this->insertUnit('Bulto', 'BTO', 'empaque', true, null, 1, $now);
        $this->insertUnit('Rollo', 'RLL', 'empaque', true, null, 1, $now);
        $this->insertUnit('Cuñete', 'CNE', 'empaque', true, null, 1, $now);

        CLI::write('   -> Unidades de medida insertadas.', 'green');
    }

    private function insertUnit(string $name, string $abbr, string $type, bool $isBase, ?int $baseUnitId, float $factor, string $now): int
    {
        $this->db->table('units')->insert([
            'name'         => $name,
            'abbreviation' => $abbr,
            'type'         => $type,
            'is_base'      => $isBase ? 1 : 0,
            'base_unit_id' => $baseUnitId,
            'factor'       => $factor,
            'is_active'    => 1,
            'created_at'   => $now,
            'updated_at'   => $now,
        ]);

        return (int) $this->db->insertID();
    }
}