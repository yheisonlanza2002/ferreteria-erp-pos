<?php

namespace App\Controllers;

use App\Models\SaleItemModel;
use App\Models\SaleModel;
use App\Services\VentaService;

class Ventas extends BaseController
{
    protected SaleModel $sales;

    public function __construct()
    {
        $this->sales = new SaleModel();
    }

    public function index()
    {
        if ($denied = require_perm('sales.view')) {
            return $denied;
        }

        $this->sales->pager = service('pager');

        $filters = [
            'q'              => trim((string) $this->request->getGet('q')),
            'status'         => $this->request->getGet('status'),
            'payment_status' => $this->request->getGet('payment_status'),
            'from'           => $this->request->getGet('from'),
            'to'             => $this->request->getGet('to'),
        ];

        return $this->view('ventas/index', [
            'title'    => 'Ventas / Facturas',
            'subtitle' => 'Historial de ventas registradas.',
            'ventas'   => $this->sales->paginateWithRelations(15, $filters),
            'pager'    => $this->sales->pager,
            'filters'  => $filters,
        ]);
    }

    public function detalle(int $id)
    {
        if ($denied = require_perm('sales.view')) {
            return $denied;
        }

        $venta = $this->sales->withData($id);
        if ($venta === null) {
            return redirect()->to('/ventas')->with('flash-error', 'Venta no encontrada.');
        }

        return $this->view('ventas/detalle', [
            'title'    => 'Venta ' . $venta['invoice_number'],
            'subtitle' => 'Detalle de la factura.',
            'venta'    => $venta,
        ]);
    }

    /**
     * Genera el PDF de la factura de venta (formato A4).
     */
    public function imprimir(int $id)
    {
        if ($denied = require_perm('sales.view')) {
            return $denied;
        }

        $venta = $this->sales->withData($id);
        if ($venta === null) {
            return redirect()->to('/ventas')->with('flash-error', 'Venta no encontrada.');
        }

        return (new \App\Services\PdfService())->stream('ventas/print', [
            'venta' => $venta,
        ], 'factura-' . $venta['invoice_number'] . '.pdf');
    }

    /**
     * Muestra el boucher (ticket) de la venta en formato 80 mm.
     * Es una vista HTML que se abre en una pestaña y solicita imprimir automáticamente.
     */
    public function boucher(int $id)
    {
        if ($denied = require_perm('sales.view')) {
            return $denied;
        }

        $venta = $this->sales->withData($id);
        if ($venta === null) {
            return redirect()->to('/ventas')->with('flash-error', 'Venta no encontrada.');
        }

        return $this->view('ventas/boucher', [
            'venta'    => $venta,
            'logo_b64' => $this->logoBase64(),
        ]);
    }

    /**
     * Devuelve el logo de la empresa como data URI (base64) o cadena vacía.
     */
    private function logoBase64(): string
    {
        $logo = $this->empresa['logo'] ?? null;
        if (empty($logo)) {
            return '';
        }

        $file = FCPATH . ltrim($logo, '/');
        if (! is_file($file)) {
            return '';
        }

        $mime = mime_content_type($file) ?: 'image/png';
        return 'data:' . $mime . ';base64,' . base64_encode((string) file_get_contents($file));
    }

    /**
     * Anula la venta y devuelve el stock.
     */
    public function anular(int $id)
    {
        if ($denied = require_perm('sales.annul')) {
            return $denied;
        }

        $result = (new VentaService())->anular($id, trim((string) $this->request->getPost('motivo')) ?: null);

        if ($result['ok'] === false) {
            return redirect()->back()->with('flash-error', $result['error']);
        }

        return redirect()->to('/ventas')->with('flash-success', 'Venta anulada y stock restaurado.');
    }
}