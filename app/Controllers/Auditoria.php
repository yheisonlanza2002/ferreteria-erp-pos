<?php

namespace App\Controllers;

use App\Models\AuditModel;

/**
 * Bitácora de auditoría automática (Fase 8). Registro central de las
 * operaciones create/update/delete del sistema, con filtros y paginación.
 */
class Auditoria extends BaseController
{
    public function index()
    {
        if ($denied = require_perm('audit.view')) {
            return $denied;
        }

        $model = new AuditModel();
        $model->pager = service('pager');

        $filters = [
            'module' => trim((string) $this->request->getGet('module')),
            'action' => trim((string) $this->request->getGet('action')),
            'user'   => (int) $this->request->getGet('user'),
            'from'   => $this->request->getGet('from'),
            'to'     => $this->request->getGet('to'),
        ];

        $q = $model->select('audit_logs.*, u.name AS usuario, u.username')
            ->join('users u', 'u.id = audit_logs.user_id', 'left')
            ->orderBy('audit_logs.id', 'DESC');

        if ($filters['module'] !== '') {
            $q->where('audit_logs.module', $filters['module']);
        }
        if ($filters['action'] !== '') {
            $q->where('audit_logs.action', $filters['action']);
        }
        if ($filters['user'] > 0) {
            $q->where('audit_logs.user_id', $filters['user']);
        }
        if (! empty($filters['from'])) {
            $q->where('DATE(audit_logs.created_at) >=', $filters['from']);
        }
        if (! empty($filters['to'])) {
            $q->where('DATE(audit_logs.created_at) <=', $filters['to']);
        }

        return $this->view('auditoria/index', [
            'title'    => 'Auditoría',
            'subtitle' => 'Bitácora de operaciones (create / update / delete) del sistema.',
            'logs'     => $q->paginate(25),
            'pager'    => $model->pager,
            'filters'  => $filters,
            'modulos'  => (new AuditModel())->select('module')->distinct()->orderBy('module', 'ASC')->findAll(),
            'usuarios' => (new \App\Models\UserModel())->findAll(),
        ]);
    }
}