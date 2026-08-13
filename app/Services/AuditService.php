<?php

namespace App\Services;

use App\Models\AuditModel;

class AuditService
{
    protected AuditModel $model;

    public function __construct()
    {
        $this->model = new AuditModel();
    }

    public function recordAction(string $action, string $module, ?string $entity = null, ?int $entityId = null, array $old = [], array $new = []): void
    {
        $this->model->recordAction($action, $module, $entity, $entityId, $old, $new);
    }

    public function record(string $action, string $module, ?string $entity = null, ?int $entityId = null, array $old = [], array $new = []): void
    {
        $this->model->record($action, $module, $entity, $entityId, $old, $new);
    }
}
