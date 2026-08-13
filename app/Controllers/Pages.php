<?php

namespace App\Controllers;

use App\Controllers\BaseController;

class Pages extends BaseController
{
    public function auditoria()
    {
        return view('layouts/en_construccion', ['title' => 'Auditoría', 'seccion' => 'auditoria']);
    }
}
