<?php

namespace App\Controllers;

use App\Services\AuditService;
use App\Models\BrandModel;
use App\Models\CategoryModel;
use App\Models\InventoryMovementModel;
use App\Models\ProductModel;
use App\Models\ProductStockModel;
use App\Models\ProductUnitModel;
use App\Models\TaxModel;
use App\Models\UnitModel;
use App\Models\WarehouseModel;

class Productos extends BaseController
{
    protected $model;
    protected $unitModel;
    protected $productUnitModel;
    protected $stockModel;
    protected $movementModel;

    public function __construct()
    {
        $this->model           = new ProductModel();
        $this->unitModel       = new UnitModel();
        $this->productUnitModel = new ProductUnitModel();
        $this->stockModel      = new ProductStockModel();
        $this->movementModel   = new InventoryMovementModel();
    }

    public function index()
    {
        if ($denied = require_perm('products.view')) {
            return $denied;
        }

        $search  = ['q' => trim((string) $this->request->getGet('q'))];
        $perPage = max(1, (int) $this->request->getGet('per_page') ?: 15);

        $this->model->pager = service('pager');
        $productos = $this->model->paginateWithRelations($perPage, $search);

        $list = [];
        foreach ($productos as $p) {
            $p['stock'] = $this->model->stock((int) $p['id']);
            $list[]     = $p;
        }

        return $this->view('productos/index', [
            'title'     => 'Productos',
            'subtitle'  => 'Catálogo, precios y presentaciones.',
            'productos' => $list,
            'pager'     => $this->model->pager,
            'q'         => $search['q'],
        ]);
    }

    public function create()
    {
        if ($denied = require_perm('products.create')) {
            return $denied;
        }

        return $this->view('productos/form', [
            'title'      => 'Nuevo producto',
            'producto'   => [],
            'isEdit'     => false,
            'categorias' => (new CategoryModel())->activeList(),
            'marcas'     => (new BrandModel())->activeList(),
            'unidades'   => $this->unitModel->activeList(),
            'impuestos'  => (new TaxModel())->activeList(),
            'unidadesP'  => [],
        ]);
    }

    public function store()
    {
        if ($denied = require_perm('products.create')) {
            return $denied;
        }

        $data = $this->request->getPost();
        $data['image'] = $this->handleImageUpload();

        if (! $this->validateProduct(['code' => 'required|is_unique[products.code]'])) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $unitRows = $this->collectUnitRows();

        $db = db_connect();
        $db->transStart();

        $productId = (int) $this->model->insert($this->productPayload($data));

        $this->ensureBaseUnitRow($productId, (int) $data['base_unit_id'], $unitRows);
        $this->productUnitModel->replaceForProduct($productId, $unitRows);

        // Stock inicial en la bodega principal
        $tipo  = $data['type'] ?? 'product';
        $stock = (float) ($data['stock_inicial'] ?? 0);
        if ($tipo === 'product' && $stock > 0) {
            $warehouse = (new WarehouseModel())->main();
            if ($warehouse) {
                $this->stockModel->getOrCreate($productId, (int) $warehouse['id']);
                $this->stockModel->moveStock($productId, (int) $warehouse['id'], $stock);
                $this->movementModel->add([
                    'product_id'     => $productId,
                    'warehouse_id'   => (int) $warehouse['id'],
                    'user_id'        => current_user()['id'] ?? null,
                    'movement_type'  => 'ajuste_inicial',
                    'quantity'       => $stock,
                    'unit_cost'      => (float) ($data['purchase_price'] ?? 0),
                    'reference_type' => 'products',
                    'reference_id'   => $productId,
                    'note'           => 'Stock inicial al crear producto',
                ]);
            }
        }

        $db->transComplete();

        if ($db->transStatus() === false) {
            return redirect()->back()->withInput()->with('flash-error', 'No se pudo guardar el producto.');
        }

        (new AuditService())->recordAction('create', 'products', 'products', $productId);

        return redirect()->to('/productos')->with('flash-success', 'Producto creado correctamente.');
    }

    public function edit(int $id)
    {
        if ($denied = require_perm('products.edit')) {
            return $denied;
        }

        $producto = $this->model->findWithRelations($id);
        if ($producto === null) {
            return redirect()->to('/productos')->with('flash-error', 'Producto no encontrado.');
        }

        return $this->view('productos/form', [
            'title'      => 'Editar producto',
            'producto'   => $producto,
            'isEdit'     => true,
            'stock'      => $this->model->stock($id),
            'categorias' => (new CategoryModel())->activeList(),
            'marcas'     => (new BrandModel())->activeList(),
            'unidades'   => $this->unitModel->activeList(),
            'impuestos'  => (new TaxModel())->activeList(),
            'unidadesP'  => $this->productUnitModel->forProduct($id),
        ]);
    }

    public function update(int $id)
    {
        if ($denied = require_perm('products.edit')) {
            return $denied;
        }

        if (! $this->model->find($id)) {
            return redirect()->to('/productos')->with('flash-error', 'Producto no encontrado.');
        }

        $data = $this->request->getPost();
        $img = $this->handleImageUpload();
        if ($img !== null) {
            $data['image'] = $img;
        }

        if (! $this->validateProduct(['code' => 'required|is_unique[products.code,id,' . $id . ']'])) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $unitRows = $this->collectUnitRows();

        $db = db_connect();
        $db->transStart();

        $this->model->update($id, $this->productPayload($data));
        $this->ensureBaseUnitRow($id, (int) $data['base_unit_id'], $unitRows);
        $this->productUnitModel->replaceForProduct($id, $unitRows);

        $db->transComplete();

        if ($db->transStatus() === false) {
            return redirect()->back()->withInput()->with('flash-error', 'No se pudo actualizar el producto.');
        }

        (new AuditService())->recordAction('update', 'products', 'products', $id);

        return redirect()->to('/productos')->with('flash-success', 'Producto actualizado.');
    }

    public function delete(int $id)
    {
        if ($denied = require_perm('products.delete')) {
            return $denied;
        }

        $this->model->delete($id);
        (new AuditService())->recordAction('delete', 'products', 'products', $id);

        return redirect()->to('/productos')->with('flash-success', 'Producto eliminado.');
    }

    // ---------- Helpers ----------

    private function validateProduct(array $additional): bool
    {
        $rules = array_merge([
            'name'         => 'required|max_length[200]',
            'base_unit_id' => 'required|numeric',
            'category_id'  => 'permit_empty|numeric',
            'brand_id'     => 'permit_empty|numeric',
            'tax_id'       => 'permit_empty|numeric',
            'purchase_price' => 'permit_empty|decimal',
            'sale_price'     => 'required|decimal',
            'min_stock'      => 'permit_empty|decimal',
            'max_stock'      => 'permit_empty|decimal',
            'type'           => 'required|in_list[product,service]',
        ], $additional);

        return $this->validate($rules);
    }

    private function productPayload(array $data): array
    {
        return [
            'code'           => $data['code'],
            'barcode'        => ($data['barcode'] ?? '') ?: null,
            'name'           => $data['name'],
            'description'    => ($data['description'] ?? '') ?: null,
            'category_id'    => ($data['category_id'] ?? '') ?: null,
            'brand_id'       => ($data['brand_id'] ?? '') ?: null,
            'base_unit_id'   => (int) $data['base_unit_id'],
            'tax_id'         => ($data['tax_id'] ?? '') ?: null,
            'purchase_price' => (float) ($data['purchase_price'] ?? 0),
            'sale_price'     => (float) ($data['sale_price'] ?? 0),
            'min_stock'      => (float) ($data['min_stock'] ?? 0),
            'max_stock'      => (float) ($data['max_stock'] ?? 0),
            'type'           => $data['type'],
            'image'          => ($data['image'] ?? null) ?: null,
            'is_active'      => ! empty($data['is_active']) ? 1 : 0,
        ];
    }

    /**
     * Guarda la imagen del producto (si se envió) y devuelve su ruta pública.
     * Retorna null si no se subió archivo o falló la validación.
     */
    private function handleImageUpload(): ?string
    {
        $file = $this->request->getFile('image');
        if ($file === null || ! $file->isValid()) {
            return null;
        }

        $info = @getimagesize($file->getTempName());
        if ($info === false) {
            return null;
        }

        $dir = ROOTPATH . 'public/uploads/productos';
        if (! is_dir($dir)) {
            mkdir($dir, 0777, true);
        }

        $name = $file->getRandomName();
        if (! $file->move($dir, $name)) {
            return null;
        }

        return 'uploads/productos/' . $name;
    }

    private function collectUnitRows(): array
    {
        $units     = (array) $this->request->getPost('pu_unit');
        $factors   = (array) $this->request->getPost('pu_factor');
        $sales     = (array) $this->request->getPost('pu_sale');
        $purchases = (array) $this->request->getPost('pu_purchase');
        $barcodes  = (array) $this->request->getPost('pu_barcode');
        $defaults  = (array) $this->request->getPost('pu_default');

        $rows = [];
        foreach ($units as $i => $unitId) {
            if (empty($unitId)) {
                continue;
            }
            $rows[] = [
                'unit_id'        => (int) $unitId,
                'factor'         => (float) ($factors[$i] ?? 1),
                'sale_price'     => (float) ($sales[$i] ?? 0),
                'purchase_price' => (float) ($purchases[$i] ?? 0),
                'barcode'        => $barcodes[$i] ?? null,
                'is_default'     => in_array((string) $i, $defaults, true) ? 1 : 0,
            ];
        }

        return $rows;
    }

    private function ensureBaseUnitRow(int $productId, int $baseUnitId, array &$rows): void
    {
        $found = false;
        foreach ($rows as $row) {
            if ((int) $row['unit_id'] === $baseUnitId) {
                $found = true;
                break;
            }
        }

        if (! $found) {
            array_unshift($rows, [
                'unit_id'        => $baseUnitId,
                'factor'         => 1,
                'sale_price'     => (float) ($this->request->getPost('sale_price') ?? 0),
                'purchase_price' => (float) ($this->request->getPost('purchase_price') ?? 0),
                'barcode'        => $this->request->getPost('barcode') ?: null,
                'is_default'     => 1,
            ]);
        }

        // La unidad base siempre es la predeterminada
        foreach ($rows as &$row) {
            $row['is_default'] = (int) $row['unit_id'] === $baseUnitId ? 1 : 0;
        }
        unset($row);
    }
}