<?php

namespace App\Controllers;

use App\Models\PaymentMethodModel;
use App\Models\PurchaseModel;
use App\Models\SupplierModel;
use App\Models\SupplierPaymentModel;
use App\Services\FinanzaService;

class CuentasPagar extends BaseController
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

        $this->model->where('balance >', 0);

        if ($q !== '') {
            $this->model->groupStart()
                ->like('company_name', $q)
                ->orLike('document_number', $q)
                ->groupEnd();
        }

        $acreedores = $this->model->orderBy('balance', 'DESC')->orderBy('company_name', 'ASC')->paginate(15);

        $total = (float) (new SupplierModel())
            ->select('COALESCE(SUM(balance),0) AS total')
            ->where('balance >', 0)
            ->first()['total'];

        return $this->view('cuentas-pagar/index', [
            'title'      => 'Cuentas por pagar',
            'subtitle'   => 'Deudas con proveedores y registro de pagos.',
            'acreedores' => $acreedores,
            'pager'      => $this->model->pager,
            'q'          => $q,
            'total'      => $total,
            'count'      => (new SupplierModel())->where('balance >', 0)->countAllResults(),
        ]);
    }

    public function detalle(int $id)
    {
        if ($denied = require_perm('suppliers.view')) {
            return $denied;
        }

        $proveedor = $this->model->withAccount($id);
        if ($proveedor === null) {
            return redirect()->to('/cuentas-pagar')->with('flash-error', 'Proveedor no encontrado.');
        }

        return $this->view('cuentas-pagar/detalle', [
            'title'     => $proveedor['company_name'],
            'subtitle'  => 'Cuenta por pagar del proveedor.',
            'proveedor' => $proveedor,
            'payments'  => (new SupplierPaymentModel())->forSupplier($id),
            'purchases' => (new PurchaseModel())
                ->select('purchases.*, u.name AS usuario')
                ->join('users u', 'u.id = purchases.user_id', 'left')
                ->where('purchases.supplier_id', $id)
                ->where('purchases.status !=', 'cancelled')
                ->orderBy('purchases.id', 'DESC')
                ->findAll(20),
            'methods'   => (new PaymentMethodModel())->activeList(),
        ]);
    }

    public function abonar()
    {
        if ($denied = require_perm('suppliers.pay')) {
            return $denied;
        }

        $user = (int) (current_user()['id'] ?? 0);

        $result = (new FinanzaService())->abonoProveedor(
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