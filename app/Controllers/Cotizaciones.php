<?php

namespace App\Controllers;

use App\Models\CustomerModel;
use App\Models\PaymentMethodModel;
use App\Models\ProductModel;
use App\Models\ProductUnitModel;
use App\Models\QuoteModel;
use App\Models\WarehouseModel;
use App\Services\PdfService;
use App\Services\QuoteService;

class Cotizaciones extends BaseController
{
    protected QuoteModel $quotes;

    public function __construct()
    {
        $this->quotes = new QuoteModel();
    }

    public function index()
    {
        if ($denied = require_perm('quotes.view')) {
            return $denied;
        }

        $this->quotes->pager = service('pager');

        $filters = [
            'q'      => trim((string) $this->request->getGet('q')),
            'status' => $this->request->getGet('status'),
            'from'   => $this->request->getGet('from'),
            'to'     => $this->request->getGet('to'),
        ];

        return $this->view('cotizaciones/index', [
            'title'    => 'Cotizaciones',
            'subtitle' => 'Presupuestos de venta con vigencia, sin afectar stock.',
            'cotizaciones' => $this->quotes->paginateWithRelations(15, $filters),
            'pager'    => $this->quotes->pager,
            'filters'  => $filters,
        ]);
    }

    public function nueva()
    {
        if ($denied = require_perm('quotes.create')) {
            return $denied;
        }

        return $this->view('cotizaciones/form', [
            'title'    => 'Nueva cotización',
            'subtitle' => 'Elabora un presupuesto sin mover stock.',
            'catalogo' => $this->catalogo(),
            'customers'   => (new CustomerModel())->activeList(300),
            'warehouses'  => (new WarehouseModel())->activeList(),
        ]);
    }

    public function guardar()
    {
        if ($denied = require_perm('quotes.create')) {
            return $denied;
        }

        $user  = (int) (current_user()['id'] ?? 0);
        $lines = $this->linesFromPost();

        $result = (new QuoteService())->crear($user, $lines, [
            'customer_id'      => (int) $this->request->getPost('customer_id'),
            'warehouse_id'     => (int) $this->request->getPost('warehouse_id'),
            'discount_percent' => (float) $this->request->getPost('discount_percent'),
            'valid_until'      => $this->request->getPost('valid_until') ?: date('Y-m-d', strtotime('+30 days')),
            'notes'            => $this->request->getPost('notes'),
        ]);

        if ($result['ok'] === false) {
            return redirect()->back()->withInput()->with('flash-error', $result['error']);
        }

        return redirect()->to('/cotizaciones/' . $result['quote_id'])
            ->with('flash-success', 'Cotización ' . $result['code'] . ' creada.');
    }

    public function detalle(int $id)
    {
        if ($denied = require_perm('quotes.view')) {
            return $denied;
        }

        $cotizacion = $this->quotes->withData($id);
        if ($cotizacion === null) {
            return redirect()->to('/cotizaciones')->with('flash-error', 'Cotización no encontrada.');
        }

        return $this->view('cotizaciones/detalle', [
            'title'      => 'Cotización ' . $cotizacion['code'],
            'subtitle'   => 'Detalle del presupuesto.',
            'cotizacion' => $cotizacion,
            'methods'    => (new PaymentMethodModel())->activeList(),
        ]);
    }

    /**
     * PDF imprimible de la cotización (A4).
     */
    public function imprimir(int $id)
    {
        if ($denied = require_perm('quotes.view')) {
            return $denied;
        }

        $cotizacion = $this->quotes->withData($id);
        if ($cotizacion === null) {
            return redirect()->to('/cotizaciones')->with('flash-error', 'Cotización no encontrada.');
        }

        return (new PdfService())->stream('cotizaciones/print', [
            'cotizacion' => $cotizacion,
        ], 'cotizacion-' . $cotizacion['code'] . '.pdf');
    }

    /**
     * Aprueba la cotización y genera la venta completa.
     */
    public function aprobar(int $id)
    {
        if ($denied = require_perm('quotes.approve')) {
            return $denied;
        }

        $user = (int) (current_user()['id'] ?? 0);

        $result = (new QuoteService())->aprobar($id, $user, [
            'payment_method_id' => (int) $this->request->getPost('payment_method_id'),
            'amount'            => (float) $this->request->getPost('amount'),
            'reference'         => $this->request->getPost('reference'),
            'notes'             => $this->request->getPost('notes'),
            'register_id'       => (int) $this->request->getPost('register_id'),
        ]);

        if ($result['ok'] === false) {
            return redirect()->back()->with('flash-error', $result['error']);
        }

        return redirect()->to('/ventas/' . $result['sale_id'])
            ->with('flash-success', 'Cotización aprobada. Venta ' . $result['invoice'] . ' generada.');
    }

    /**
     * Rechaza la cotización.
     */
    public function rechazar(int $id)
    {
        if ($denied = require_perm('quotes.approve')) {
            return $denied;
        }

        $user = (int) (current_user()['id'] ?? 0);

        $result = (new QuoteService())->rechazar($id, $user, trim((string) $this->request->getPost('motivo')));

        if ($result['ok'] === false) {
            return redirect()->back()->with('flash-error', $result['error']);
        }

        return redirect()->back()->with('flash-success', 'Cotización marcada como rechazada.');
    }

    protected function linesFromPost(): array
    {
        $lines = [];
        $productIds = $this->request->getPost('product_id');
        $unitIds    = $this->request->getPost('unit_id');
        $quantities = $this->request->getPost('quantity');

        if (! is_array($productIds)) {
            return $lines;
        }

        foreach ($productIds as $i => $pid) {
            if ((int) $pid <= 0) {
                continue;
            }

            $lines[] = [
                'product_id' => (int) $pid,
                'unit_id'    => (int) ($unitIds[$i] ?? 0),
                'quantity'   => (float) ($quantities[$i] ?? 0),
            ];
        }

        return $lines;
    }

    protected function catalogo(): array
    {
        $out = [];
        $products = (new ProductModel())
            ->where('is_active', 1)
            ->where('type', 'product')
            ->orderBy('name', 'ASC')
            ->findAll();

        foreach ($products as $p) {
            $units = [];
            foreach ((new ProductUnitModel())->forProduct((int) $p['id']) as $u) {
                $units[] = [
                    'unit_id'    => (int) $u['unit_id'],
                    'abbr'       => $u['unit_abbr'],
                    'factor'     => (float) $u['factor'],
                    'sale_price' => (float) ($u['sale_price'] > 0 ? $u['sale_price'] : $p['sale_price']),
                ];
            }

            $out[(int) $p['id']] = [
                'id'          => (int) $p['id'],
                'code'        => $p['code'],
                'name'        => $p['name'],
                'tax_rate'    => (float) ($p['impuesto_rate'] ?? 0),
                'sale_price'  => (float) $p['sale_price'],
                'units'       => $units,
            ];
        }

        return $out;
    }
}