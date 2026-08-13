<?php

namespace App\Controllers;

use App\Models\CustomerAccountModel;
use App\Models\CustomerModel;
use App\Models\CustomerPaymentModel;
use App\Models\SaleItemModel;
use Config\Database;

/**
 * Portal público de clientes: consulta deudas y facturas pendientes.
 * Se autentica con documento + teléfono (sin requerir correo).
 */
class Portal extends BaseController
{
    private function clientId(): int
    {
        return (int) session()->get('portal_client_id');
    }

    public function login()
    {
        if ($this->clientId() > 0) {
            return redirect()->to('/portal/mi-cuenta');
        }

        return $this->view('portal/login', [
            'title'    => 'Portal de clientes',
            'pageClass' => 'ui-auth-page',
        ]);
    }

    public function authenticate()
    {
        $validation = service('validation');
        $validation->setRules([
            'document_number' => [
                'label' => 'Documento (cédula/NIT)',
                'rules' => 'required|max_length[30]',
            ],
        ]);

        if (! $validation->withRequest($this->request)->run()) {
            return redirect()->back()
                ->withInput()
                ->with('errors', $validation->getErrors());
        }

        $document = trim((string) $this->request->getPost('document_number'));

        $cliente = (new CustomerModel())->findForPortal($document);

        if ($cliente === null) {
            return redirect()->back()
                ->withInput()
                ->with('flash-error', 'No encontramos un cliente con ese documento. Verifica el número.');
        }

        session()->set([
            'portal_client_id'   => (int) $cliente['id'],
            'portal_client_name' => $cliente['name'],
        ]);

        return redirect()->to('/portal/mi-cuenta')
            ->with('flash-success', '¡Hola, ' . $cliente['name'] . '! Este es el estado de tu cuenta.');
    }

    public function dashboard()
    {
        $clienteId = $this->clientId();

        if ($clienteId === 0) {
            return redirect()->to('/portal')->with('flash-error', 'Debes iniciar sesión para ver tu cuenta.');
        }

        $cliente = (new CustomerModel())->find($clienteId);
        if ($cliente === null) {
            session()->remove(['portal_client_id', 'portal_client_name']);

            return redirect()->to('/portal')->with('flash-error', 'No encontramos tu cuenta.');
        }

        $account = (new CustomerAccountModel())->accountFor($clienteId);

        $db = Database::connect();
        $sales = $db->table('sales s')
            ->select('s.*, COALESCE(SUM(sp.amount), 0) AS pagado')
            ->join('sale_payments sp', 'sp.sale_id = s.id', 'left')
            ->where('s.customer_id', $clienteId)
            ->where('s.status', 'completed')
            ->groupBy('s.id')
            ->orderBy('s.id', 'DESC')
            ->get()
            ->getResultArray();

        foreach ($sales as &$row) {
            $row['pagado']    = (float) $row['pagado'];
            $row['pendiente'] = max(0, (float) $row['total'] - $row['pagado']);
            $row['items']     = $row['pendiente'] > 0
                ? (new SaleItemModel())->forSale((int) $row['id'])
                : [];
        }
        unset($row);

        $pending = array_values(array_filter($sales, static fn ($s) => $s['pendiente'] > 0));
        $payments = (new CustomerPaymentModel())->forCustomer($clienteId);

        return $this->view('portal/dashboard', [
            'title'     => 'Mi cuenta | Portal de clientes',
            'pageClass' => 'ui-portal',
            'cliente'   => $cliente,
            'account'   => $account,
            'sales'     => $sales,
            'pending'   => $pending,
            'payments'  => $payments,
        ]);
    }

    public function logout()
    {
        session()->remove(['portal_client_id', 'portal_client_name']);

        return redirect()->to('/portal');
    }
}