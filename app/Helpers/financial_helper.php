<?php

/**
 * Helpers financieros del sistema.
 *
 * Convención es-CO: separador de miles ".", decimal ",", prefijo "$".
 */

if (! function_exists('money')) {
    /**
     * Formatea un número como moneda (es-CO).
     * money(1500000)     -> "$1.500.000"
     * money(1234.56, 2)  -> "$1.234,56"
     * money(1500.00, 2)  -> "$1.500"      (quita ceros de más)
     */
    function money($number, int $decimals = 0): string
    {
        $n = (float) $number;

        if ($decimals <= 0) {
            $abs = number_format(abs($n), 0, ',', '.');
        } else {
            $withDec = number_format(abs($n), $decimals, ',', '.');
            $suffix  = ',' . str_repeat('0', $decimals);
            if (str_ends_with($withDec, $suffix)) {
                $abs = number_format(abs($n), 0, ',', '.');
            } else {
                $abs = rtrim(rtrim($withDec, '0'), ',');
            }
        }

        return ($n < 0 ? '-$' : '$') . $abs;
    }
}

if (! function_exists('money_raw')) {
    /**
     * Valor numérico limpio con punto decimal (para inputs data-miles / APIs).
     */
    function money_raw($number, int $decimals = 2): string
    {
        return number_format((float) $number, $decimals, '.', '');
    }
}