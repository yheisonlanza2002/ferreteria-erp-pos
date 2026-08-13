<?php

namespace App\Models;

class AuditModel extends BaseModel
{
    protected $table         = 'audit_logs';
    protected $primaryKey    = 'id';
    protected $useTimestamps = true;
    protected $createdField  = 'created_at';
    protected $updatedField  = '';
    protected $allowedFields  = [
        'user_id', 'action', 'module', 'entity', 'entity_id',
        'old_data', 'new_data', 'ip_address', 'user_agent',
    ];

    public function recent(int $limit = 50): array
    {
        return $this->orderBy('id', 'DESC')->limit($limit)->findAll();
    }

    public function recordAction(string $action, string $module, ?string $entity = null, ?int $entityId = null, array $old = [], array $new = []): void
    {
        $this->record($action, $module, $entity, $entityId, $old, $new);
    }

    public function record(string $action, string $module, ?string $entity = null, ?int $entityId = null, array $old = [], array $new = []): void
    {
        $request = service('request');
        $isCli   = isset($_SERVER['argv']);

        $this->insert([
            'user_id'     => session()->get('user_id') ? (int) session()->get('user_id') : null,
            'action'      => $action,
            'module'      => $module,
            'entity'      => $entity,
            'entity_id'   => $entityId,
            'old_data'    => $old ? json_encode($old) : null,
            'new_data'    => $new ? json_encode($new) : null,
            'ip_address'  => $isCli || ! method_exists($request, 'getIPAddress') ? null : $request->getIPAddress(),
            'user_agent'  => $isCli || ! method_exists($request, 'getUserAgent') ? null : mb_substr((string) $request->getUserAgent()->getAgentString(), 0, 255),
        ]);
    }
}