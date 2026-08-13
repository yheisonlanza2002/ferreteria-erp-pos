<?php

namespace App\Models;

use CodeIgniter\Model;

/**
 * Modelo base del sistema. Todos los models heredan de aquí.
 *
 * Auditoría automática: registra en `audit_logs` cada create/update/delete
 * que pase por el ORM ($insert/$update/$delete o $save). Las tablas técnicas
 * de alto volumen (product_stock, document_series, migrations) se excluyen
 * porque sus operaciones ya quedan representadas por inventory_movements
 * y por la propia secuencia.
 */
class BaseModel extends Model
{
    /** Tablas que NO se auditan de forma automática (alto volumen/técnicas). */
    protected const AUDIT_EXCLUDE = ['audit_logs', 'product_stock', 'document_series', 'migrations'];

    protected $returnType     = 'array';
    protected $useSoftDeletes = false;
    protected $useTimestamps  = true;
    protected $createdField   = 'created_at';
    protected $updatedField   = 'updated_at';
    protected $dateFormat     = 'datetime';

    protected $afterInsert  = ['autoAuditInsert'];
    protected $afterUpdate  = ['autoAuditUpdate'];
    protected $beforeDelete = ['autoAuditBeforeDelete'];
    protected $afterDelete  = ['autoAuditDelete'];

    /** Estado previo capturado para update/delete. */
    protected ?array $auditOld = null;

    public function idExists(int $id): bool
    {
        return $this->where('id', $id)->countAllResults() > 0;
    }

    public function update($id = null, $data = null): bool
    {
        // Captura el estado previo para poder guardar el diff en la auditoría.
        $this->auditOld = null;
        if ($data !== null && is_array($data) && ! empty($data) && is_scalar($id)) {
            $row = $this->find($id);
            if ($row !== null) {
                $this->auditOld = $row;
            }
        }

        return parent::update($id, $data);
    }

    public function autoAuditInsert(array $data): array
    {
        $this->writeAudit('create', $data['id'] ?? null, [], $data['data'] ?? []);

        return $data;
    }

    public function autoAuditUpdate(array $data): array
    {
        $this->writeAudit('update', $data['id'] ?? null, $this->auditOld ?? [], $data['data'] ?? []);

        return $data;
    }

    public function autoAuditBeforeDelete(array $data): array
    {
        $this->auditOld = null;
        $id             = $data['id'] ?? null;
        if (is_array($id)) {
            $id = $id[0] ?? null;
        }
        if (is_scalar($id)) {
            $row = $this->find($id);
            if ($row !== null) {
                $this->auditOld = $row;
            }
        }

        return $data;
    }

    public function autoAuditDelete(array $data): array
    {
        $this->writeAudit('delete', $data['id'] ?? null, $this->auditOld ?? [], []);

        return $data;
    }

    protected function writeAudit(string $action, $entityId, array $old, array $new): void
    {
        if (in_array($this->table, self::AUDIT_EXCLUDE, true)) {
            return;
        }
        if (empty($old) && empty($new)) {
            return;
        }

        $id = $entityId;
        if (is_array($id)) {
            $id = $id[0] ?? null;
        }

        try {
            (new AuditModel())->record(
                $action,
                $this->table,
                $this->table,
                $id !== null ? (int) $id : null,
                $old,
                $new
            );
        } catch (\Throwable $e) {
            // La auditoría nunca debe romper la operación de negocio.
            log_message('error', '[audit] ' . $this->table . ' ' . $action . ': ' . $e->getMessage());
        }
    }
}