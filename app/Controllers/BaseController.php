<?php

namespace App\Controllers;

use App\Models\EnterpriseModel;
use App\Models\SettingModel;
use CodeIgniter\Controller;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Psr\Log\LoggerInterface;

/**
 * BaseController proporciona utilidades comunes a todos los controladores:
 * usuario de sesión, empresa y configuración.
 */
abstract class BaseController extends Controller
{
    protected $session;
    protected $empresa;
    protected $settings;

    /**
     * @return void
     */
    public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger)
    {
        // helper de autenticación (funciones current_user, user_can, ...)
        $this->helpers = ['auth', 'url', 'form', 'html', 'text', 'number'];

        parent::initController($request, $response, $logger);

        $this->session  = service('session');
        $this->empresa  = (new EnterpriseModel())->firstCompany();
        $this->settings = (new SettingModel())->allAsKeyValue();
    }

    protected function view(string $name, array $data = []): string
    {
        return view($name, array_merge([
            'empresa'  => $this->empresa,
            'settings' => $this->settings,
            'user'     => current_user(),
        ], $data));
    }
}