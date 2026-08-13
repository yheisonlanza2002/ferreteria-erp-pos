<?php

namespace App\Services;

use App\Services\AuditService;
use App\Models\CashMovementModel;
use App\Models\CashRegisterModel;

/**
 * Servicio central de caja: apertura, movimientos de ingreso/egreso
 * y cierre con arqueo (esperado vs real).
 */
class CajaService
{
    protected CashRegisterModel $registers;
    protected CashMovementModel $movements;
    protected AuditService $audit;

    public function __construct()
    {
        $this->registers = new CashRegisterModel();
        $this->movements = new CashMovementModel();
        $this->audit     = new AuditService();
    }

    /**
     * Abre una caja para el usuario (una sola abierta por usuario).
     *
     * @return array{ok:bool, id?:int, error?:string}
     */
    public function abrir(int $userId, ?int $warehouseId, float $initialAmount, ?string $note = null): array
    {
        if ($initialAmount < 0) {
            return ['ok' => false, 'error' => 'El saldo inicial no puede ser negativo.'];
        }

        $open = $this->registers->openFor($userId);
        if ($open !== null) {
            return ['ok' => false, 'error' => 'Ya tienes una caja abierta desde ' . date('d/m/Y H:i', strtotime($open['opening_date'])) . '. Ciérrala antes de abrir otra.'];
        }

        $id = (int) $this->registers->insert([
            'user_id'        => $userId,
            'warehouse_id'   => $warehouseId,
            'initial_amount' => round($initialAmount, 2),
            'opening_date'   => date('Y-m-d H:i:s'),
            'expected_amount'=> 0,
            'real_amount'    => 0,
            'difference'     => 0,
            'status'         => 'open',
            'note'           => ! empty($note) ? mb_substr((string) $note, 0, 1000) : null,
        ]);

        $this->audit->recordAction('open', 'cash_registers', 'cash', $id);

        return $id > 0 ? ['ok' => true, 'id' => $id] : ['ok' => false, 'error' => 'No se pudo abrir la caja.'];
    }

    /**
     * Registra un movimiento de ingreso o egreso en una caja abierta.
     *
     * @return array{ok:bool, id?:int, error?:string}
     */
    public function movimiento(int $userId, int $registerId, string $type, string $concept, float $amount, ?string $referenceType = null, ?int $referenceId = null): array
    {
        $register = $this->registers->find($registerId);
        if ($register === null) {
            return ['ok' => false, 'error' => 'Caja no encontrada.'];
        }

        if ($register['status'] !== 'open') {
            return ['ok' => false, 'error' => 'La caja está cerrada; no se pueden registrar movimientos.'];
        }

        if ((int) $register['user_id'] !== $userId) {
            return ['ok' => false, 'error' => 'La caja pertenece a otro usuario.'];
        }

        if (! in_array($type, ['ingreso', 'egreso'], true)) {
            return ['ok' => false, 'error' => 'Tipo de movimiento inválido.'];
        }

        if ($amount <= 0) {
            return ['ok' => false, 'error' => 'El monto debe ser mayor a cero.'];
        }

        if (trim((string) $concept) === '') {
            return ['ok' => false, 'error' => 'Indica el concepto del movimiento.'];
        }

        $this->registers->addMovement(
            $registerId,
            $userId,
            $type,
            $concept,
            round($amount, 2),
            $referenceType,
            $referenceId
        );

        $movementId = (int) \Config\Database::connect()->insertID();
        $this->audit->recordAction($type, 'cash_movements', 'cash', $registerId, [], [
            'concept' => $concept,
            'amount'  => round($amount, 2),
        ]);

        return $movementId > 0
            ? ['ok' => true, 'id' => $movementId]
            : ['ok' => true];
    }

    /**
     * Cierra la caja con arqueo: esperado = inicial + ingresos − egresos;
     * diferencia = real − esperado.
     *
     * @return array{ok:bool, error?:string, expected?:float, difference?:float}
     */
    public function cerrar(int $userId, int $registerId, float $realAmount, ?string $note = null): array
    {
        $register = $this->registers->find($registerId);
        if ($register === null) {
            return ['ok' => false, 'error' => 'Caja no encontrada.'];
        }

        if ($register['status'] !== 'open') {
            return ['ok' => false, 'error' => 'La caja ya está cerrada.'];
        }

        if ((int) $register['user_id'] !== $userId) {
            return ['ok' => false, 'error' => 'La caja pertenece a otro usuario.'];
        }

        if ($realAmount < 0) {
            return ['ok' => false, 'error' => 'Ingresa un arqueo válido.'];
        }

        $totals    = $this->movements->totalsFor([$registerId]);
        $register['totals'] = [
            'ingreso' => (float) ($totals[$registerId]['ingreso'] ?? 0),
            'egreso'  => (float) ($totals[$registerId]['egreso'] ?? 0),
        ];
        $expected  = $this->registers->expectedFor($register);
        $difference = round($realAmount - $expected, 2);

        $db = \Config\Database::connect();
        $db->transStart();

        $this->registers->update($registerId, [
            'closing_date'   => date('Y-m-d H:i:s'),
            'expected_amount'=> round($expected, 2),
            'real_amount'    => round($realAmount, 2),
            'difference'     => $difference,
            'status'         => 'closed',
            'note'           => trim(($register['note'] ?? '') . PHP_EOL . '[CIERRE: ' . ($note ?: 'sin observaciones') . ']') ?: null,
        ]);

        $this->audit->recordAction('close', 'cash_registers', 'cash', $registerId, [], [
            'expected'   => round($expected, 2),
            'real'       => round($realAmount, 2),
            'difference' => $difference,
        ]);

        $db->transComplete();

        if ($db->transStatus() === false) {
            return ['ok' => false, 'error' => 'No se pudo cerrar la caja.'];
        }

        return ['ok' => true, 'expected' => $expected, 'difference' => $difference];
    }
}