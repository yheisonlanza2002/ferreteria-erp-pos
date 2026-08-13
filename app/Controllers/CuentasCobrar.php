<?php

namespace App\Controllers;

use App\Models\CustomerPaymentModel;
use App\Models\CustomerModel;
use App\Models\PaymentMethodModel;
use App\Models\SaleModel;
use App\Services\FinanzaService;

class CuentasCobrar extends BaseController
{
    protected CustomerModel $model;

    public function __construct()
    {
        $this->model = new CustomerModel();
    }

    public function index()
    {
        if ($denied = require_perm('customers.view')) {
            return $denied;
        }

        $this->model->pager = service('pager');
        $q = trim((string) $this->request->getGet('q'));

        $this->model->where('balance >', 0);

        if ($q !== '') {
            $this->model->groupStart()
                ->like('name', $q)
                ->orLike('document_number', $q)
                ->groupEnd();
        }

        $deudores = $this->model->orderBy('balance', 'DESC')->orderBy('name', 'ASC')->paginate(15);

        $total = (float) (new CustomerModel())
            ->select('COALESCE(SUM(balance),0) AS total')
            ->where('balance >', 0)
            ->first()['total'];

        return $this->view('cuentas-cobrar/index', [
            'title'    => 'Cuentas por cobrar',
            'subtitle' => 'Deudas de clientes y registro de abonos.',
            'deudores' => $deudores,
            'pager'    => $this->model->pager,
            'q'        => $q,
            'total'    => $total,
            'count'    => (new CustomerModel())->where('balance >', 0)->countAllResults(),
        ]);
    }

    public function detalle(int $id)
    {
        if ($denied = require_perm('customers.view')) {
            return $denied;
        }

        $cliente = $this->model->find($id);
        if ($cliente === null) {
            return redirect()->to('/cuentas-cobrar')->with('flash-error', 'Cliente no encontrado.');
        }

        return $this->view('cuentas-cobrar/detalle', [
            'title'    => $cliente['name'],
            'subtitle' => 'Cuenta por cobrar del cliente.',
            'cliente'  => $cliente,
            'payments' => (new CustomerPaymentModel())->forCustomer($id),
            'sales'    => (new SaleModel())
                ->select('sales.*, u.name AS usuario')
                ->join('users u', 'u.id = sales.user_id', 'left')
                ->where('sales.customer_id', $id)
                ->where('sales.status !=', 'cancelled')
                ->orderBy('sales.id', 'DESC')
                ->findAll(20),
            'methods'  => (new PaymentMethodModel())->activeList(),
        ]);
    }

    public function abonar()
    {
        if ($denied = require_perm('customers.pay')) {
            return $denied;
        }

        $user = (int) (current_user()['id'] ?? 0);

        $result = (new FinanzaService())->abonoCliente(
            $user,
            (int) $this->request->getPost('customer_id'),
            (int) $this->request->getPost('payment_method_id'),
            (float) $this->request->getPost('amount'),
            $this->request->getPost('reference') ?: null,
            $this->request->getPost('note') ?: null
        );

        return $result['ok'] === true
            ? redirect()->back()->with('flash-success', 'Abono registrado.')
            : redirect()->back()->with('flash-error', $result['error']);
    }
}