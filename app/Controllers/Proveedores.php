<?php

namespace App\Controllers;

use App\Services\AuditService;
use App\Models\PurchaseModel;
use App\Models\PurchaseOrderModel;
use App\Models\SupplierAccountModel;
use App\Models\SupplierModel;
use App\Models\SupplierPaymentModel;

class Proveedores extends BaseController
{
    protected SupplierModel $model;

    public function __construct()
    {
        $this->model = new SupplierModel();
    }

    public function index()
    {
        if ($denied = require_perm('suppliers.view')) {
            return $denied;
        }

        $this->model->pager = service('pager');
        $q = trim((string) $this->request->getGet('q'));

        if ($q !== '') {
            $this->model->groupStart()
                ->like('company_name', $q)
                ->orLike('contact_name', $q)
                ->orLike('document_number', $q)
                ->groupEnd();
        }

        $proveedores = $this->model->orderBy('company_name', 'ASC')->paginate(15);

        return $this->view('proveedores/index', [
            'title'       => 'Proveedores',
            'subtitle'    => 'Directorio de proveedores y cuentas por pagar.',
            'proveedores' => $proveedores,
            'pager'       => $this->model->pager,
            'q'           => $q,
        ]);
    }

    public function create()
    {
        if ($denied = require_perm('suppliers.create')) {
            return $denied;
        }

        return $this->view('proveedores/form', ['title' => 'Nuevo proveedor', 'proveedor' => []]);
    }

    public function store()
    {
        if ($denied = require_perm('suppliers.create')) {
            return $denied;
        }

        if (! $this->validate([
            'company_name'    => 'required|max_length[200]',
            'document_type'   => 'required',
            'document_number' => 'permit_empty|max_length[30]',
        ])) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $id = (int) $this->model->insert([
            'document_type'   => $this->request->getPost('document_type'),
            'document_number' => $this->request->getPost('document_number') ?: null,
            'company_name'    => $this->request->getPost('company_name'),
            'contact_name'    => $this->request->getPost('contact_name') ?: null,
            'phone'           => $this->request->getPost('phone') ?: null,
            'email'           => $this->request->getPost('email') ?: null,
            'address'         => $this->request->getPost('address') ?: null,
            'city'            => $this->request->getPost('city') ?: null,
            'balance'         => 0,
            'notes'           => $this->request->getPost('notes') ?: null,
            'is_active'       => 1,
        ]);

        (new SupplierAccountModel())->accountFor($id);
        (new AuditService())->recordAction('create', 'suppliers', 'suppliers', $id);

        return redirect()->to('/proveedores')->with('flash-success', 'Proveedor creado.');
    }

    public function edit(int $id)
    {
        if ($denied = require_perm('suppliers.edit')) {
            return $denied;
        }

        $proveedor = $this->model->find($id);
        if ($proveedor === null) {
            return redirect()->to('/proveedores')->with('flash-error', 'Proveedor no encontrado.');
        }

        return $this->view('proveedores/form', ['title' => 'Editar proveedor', 'proveedor' => $proveedor]);
    }

    public function update(int $id)
    {
        if ($denied = require_perm('suppliers.edit')) {
            return $denied;
        }

        if (! $this->model->find($id)) {
            return redirect()->to('/proveedores')->with('flash-error', 'Proveedor no encontrado.');
        }

        if (! $this->validate([
            'company_name'    => 'required|max_length[200]',
            'document_type'   => 'required',
            'document_number' => 'permit_empty|max_length[30]',
        ])) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $this->model->update($id, [
            'document_type'   => $this->request->getPost('document_type'),
            'document_number' => $this->request->getPost('document_number') ?: null,
            'company_name'    => $this->request->getPost('company_name'),
            'contact_name'    => $this->request->getPost('contact_name') ?: null,
            'phone'           => $this->request->getPost('phone') ?: null,
            'email'           => $this->request->getPost('email') ?: null,
            'address'         => $this->request->getPost('address') ?: null,
            'city'            => $this->request->getPost('city') ?: null,
            'notes'           => $this->request->getPost('notes') ?: null,
        ]);

        (new AuditService())->recordAction('update', 'suppliers', 'suppliers', $id);

        return redirect()->to('/proveedores')->with('flash-success', 'Proveedor actualizado.');
    }

    public function delete(int $id)
    {
        if ($denied = require_perm('suppliers.delete')) {
            return $denied;
        }

        $used = (new PurchaseModel())->where('supplier_id', $id)->countAllResults()
            + (new PurchaseOrderModel())->where('supplier_id', $id)->countAllResults();
        if ($used > 0) {
            return redirect()->back()->with('flash-error', 'No se puede eliminar: el proveedor tiene compras u órdenes asociadas.');
        }

        $this->model->delete($id);
        (new AuditService())->recordAction('delete', 'suppliers', 'suppliers', $id);

        return redirect()->to('/proveedores')->with('flash-success', 'Proveedor eliminado.');
    }

    public function detalle(int $id)
    {
        if ($denied = require_perm('suppliers.view')) {
            return $denied;
        }

        $proveedor = $this->model->withAccount($id);
        if ($proveedor === null) {
            return redirect()->to('/proveedores')->with('flash-error', 'Proveedor no encontrado.');
        }

        $this->model->pager = service('pager');

        return $this->view('proveedores/detalle', [
            'title'      => $proveedor['company_name'],
            'subtitle'   => 'Cuenta del proveedor y movimientos.',
            'proveedor'  => $proveedor,
            'purchases'  => (new PurchaseModel())
                ->select('purchases.*, u.name AS usuario')
                ->join('users u', 'u.id = purchases.user_id', 'left')
                ->where('purchases.supplier_id', $id)
                ->orderBy('purchases.id', 'DESC')
                ->paginate(10),
            'orders' => (new PurchaseOrderModel())
                ->where('supplier_id', $id)
                ->orderBy('id', 'DESC')
                ->findAll(10),
            'payments' => (new SupplierPaymentModel())->forSupplier($id),
            'pager'    => $this->model->pager,
        ]);
    }

    /**
     * Abono genérico a la cuenta por pagar del proveedor (suppliers.pay).
     */
    public function pagar()
    {
        if ($denied = require_perm('suppliers.pay')) {
            return $denied;
        }

        $user = (int) (current_user()['id'] ?? 0);

        $result = (new \App\Services\FinanzaService())->abonoProveedor(
            $user,
            (int) $this->request->getPost('supplier_id'),
            (int) $this->request->getPost('payment_method_id'),
            (float) $this->request->getPost('amount'),
            $this->request->getPost('reference') ?: null,
            $this->request->getPost('note') ?: null
        );

        return $result['ok'] === true
            ? redirect()->back()->with('flash-success', 'Pago registrado.')
            : redirect()->back()->with('flash-error', $result['error']);
    }
}