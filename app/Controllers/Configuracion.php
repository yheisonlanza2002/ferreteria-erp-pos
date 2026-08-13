<?php

namespace App\Controllers;

use App\Models\AuditModel;
use App\Models\DocumentSeriesModel;
use App\Models\EnterpriseModel;
use App\Models\SettingModel;
use App\Services\AuditService;

class Configuracion extends BaseController
{
    public function index()
    {
        if ($denied = require_perm('settings.view')) {
            return $denied;
        }

        return $this->view('configuracion/index', [
            'title'  => 'Configuración',
            'series' => (new DocumentSeriesModel())->findAll(),
        ]);
    }

    public function store()
    {
        if ($denied = require_perm('settings.edit')) {
            return $denied;
        }

        $enterpriseModel = new EnterpriseModel();
        $empresa = $this->empresa;

        $data = [
            'name'            => $this->request->getPost('name'),
            'document_type'   => $this->request->getPost('document_type'),
            'document_number' => $this->request->getPost('document_number'),
            'address'         => $this->request->getPost('address'),
            'phone'           => $this->request->getPost('phone'),
            'email'           => $this->request->getPost('email'),
            'city'            => $this->request->getPost('city'),
            'country'         => $this->request->getPost('country'),
            'currency'        => $this->request->getPost('currency'),
            'tax_regime'      => $this->request->getPost('tax_regime'),
            'resolution'      => $this->request->getPost('resolution'),
        ];

        $logo = $this->handleLogoUpload();
        if ($logo !== null) {
            $data['logo'] = $logo;
        }

        if ($empresa) {
            $enterpriseModel->update($empresa['id'], $data);
            $empresaId = (int) $empresa['id'];
        } else {
            $data['is_active'] = 1;
            $empresaId = (int) $enterpriseModel->insert($data);
        }

        $settingModel = new SettingModel();
        $settingModel->setValue('low_stock_alert', $this->request->getPost('low_stock_alert') ? '1' : '0');
        $settingModel->setValue('low_stock_threshold', (string) max(0, (int) ($this->request->getPost('low_stock_threshold') ?? 15)));
        $settingModel->setValue('enable_credit_sales', $this->request->getPost('enable_credit_sales') ? '1' : '0');
        $settingModel->setValue('require_customer', $this->request->getPost('require_customer') ? '1' : '0');

        $series = (array) $this->request->getPost('series');
        $seriesModel = new DocumentSeriesModel();
        foreach ($series as $seriesId => $prefix) {
            if ((int) $seriesId > 0 && is_string($prefix)) {
                $seriesModel->update((int) $seriesId, ['prefix' => $prefix]);
            }
        }

        (new AuditService())->recordAction('update', 'settings', 'enterprises', $empresaId);

        return redirect()->to('/configuracion')->with('flash-success', 'Configuración guardada correctamente.');
    }

    /**
     * Guarda el logo de la empresa (si se envió) y devuelve su ruta pública.
     */
    private function handleLogoUpload(): ?string
    {
        $file = $this->request->getFile('logo');
        if ($file === null || ! $file->isValid()) {
            return null;
        }

        $info = @getimagesize($file->getTempName());
        if ($info === false) {
            return null;
        }

        $dir = ROOTPATH . 'public/uploads/empresa';
        if (! is_dir($dir)) {
            mkdir($dir, 0777, true);
        }

        $name = $file->getRandomName();
        if (! $file->move($dir, $name)) {
            return null;
        }

        return 'uploads/empresa/' . $name;
    }
}